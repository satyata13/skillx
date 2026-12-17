<?php
require_once __DIR__ . '/includes/functions.php';
$me = require_student();
$uid = (int)$me['id'];

// Accepted swaps I am part of
$st = $pdo->prepare("SELECT r.id, r.sender_id, r.receiver_id, r.kind, sw.name want_name, IF(r.sender_id = ?, ru.name, su.name) partner,
                            IF(r.sender_id = ?, COALESCE(so.name, 'Credits'), sw.name) i_teach, IF(r.sender_id = ?, sw.name, COALESCE(so.name, 'Credits')) i_learn
                     FROM exchange_requests r
                     JOIN users su ON su.id = r.sender_id JOIN users ru ON ru.id = r.receiver_id
                     LEFT JOIN skills so ON so.id = r.offer_skill_id JOIN skills sw ON sw.id = r.want_skill_id
                     WHERE (r.sender_id = ? OR r.receiver_id = ?) AND r.status = 'accepted' ORDER BY partner");
$st->execute(array_fill(0, 5, $uid));
$active = $st->fetchAll();
$activeById = array_column($active, null, 'id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $reqId = (int)($_POST['request_id'] ?? 0);
        $ts    = strtotime($_POST['scheduled_at'] ?? '');
        $dur   = max(15, min(240, (int)($_POST['duration_min'] ?? 60)));
        $mode  = ($_POST['mode'] ?? '') === 'Offline' ? 'Offline' : 'Online';
        $loc   = mb_substr(trim($_POST['location'] ?? ''), 0, 255);
        $notes = mb_substr(trim($_POST['notes'] ?? ''), 0, 500);

        if (!isset($activeById[$reqId])) {
            flash('error', 'Choose one of your active swaps.');
        } elseif (!$ts || $ts < time()) {
            flash('error', 'Pick a date and time in the future.');
        } elseif ($mode === 'Online' && $loc !== '' && !preg_match('#^https?://#i', $loc)) {
            flash('error', 'Online sessions need a full meeting link starting with https://');
        } else {
            $r = $activeById[$reqId];
            $start = date('Y-m-d H:i:s', $ts);
            $end   = date('Y-m-d H:i:s', $ts + $dur * 60);
            // Clash detection across both students' scheduled sessions
            $clash = $pdo->prepare("SELECT COUNT(*) FROM sessions se JOIN exchange_requests x ON x.id = se.request_id
                                    WHERE se.status = 'scheduled'
                                      AND (x.sender_id IN (?, ?) OR x.receiver_id IN (?, ?))
                                      AND se.scheduled_at < ? AND DATE_ADD(se.scheduled_at, INTERVAL se.duration_min MINUTE) > ?");
            $clash->execute([$r['sender_id'], $r['receiver_id'], $r['sender_id'], $r['receiver_id'], $end, $start]);
            $isCredit = $r['kind'] === 'credit';
            $cost = $isCredit ? lesson_cost($dur) : 0;
            $learnerBal = $isCredit ? credit_balance((int)$r['sender_id']) : 0;
            if ($clash->fetchColumn() > 0) {
                flash('error', 'That time clashes with a session you or ' . first_name($r['partner']) . ' already have. Pick another slot.');
            } elseif ($isCredit && $learnerBal < $cost) {
                // The learner must already have the full cost before a lesson can be booked
                flash('error', (int)$r['sender_id'] === $uid
                    ? "This lesson costs $cost credits and you have $learnerBal. Book a shorter lesson, or teach someone to earn more."
                    : first_name($r['partner']) . " does not have enough credits for this lesson ($cost needed). Try a shorter lesson.");
            } else {
                try {
                    // Insert the session and hold the credits together: both happen or neither does
                    credit_tx(function () use ($pdo, $reqId, $start, $dur, $mode, $loc, $notes, $uid, $isCredit) {
                        $pdo->prepare('INSERT INTO sessions (request_id, scheduled_at, duration_min, mode, location, notes, checkin_code, created_by) VALUES (?,?,?,?,?,?,?,?)')
                            ->execute([$reqId, $start, $dur, $mode, $loc, $notes, new_checkin_code(), $uid]);
                        if ($isCredit && !hold_lesson_credits((int)$pdo->lastInsertId())) throw new RuntimeException('credits');
                    });
                } catch (RuntimeException $e) {
                    flash('error', 'Not enough credits for this lesson any more. Nothing was booked.');
                    redirect('sessions.php?request=' . $reqId);
                }
                $other = (int)$r['sender_id'] === $uid ? (int)$r['receiver_id'] : (int)$r['sender_id'];
                notify($other, 'session', $me['name'] . ' booked a session for ' . date('D j M, g:i A', $ts) . ($isCredit ? " ($cost credits)" : ''), 'sessions.php');
                flash('success', 'Session booked for ' . date('D j M, g:i A', $ts) . '.' . ($isCredit ? ((int)$r['sender_id'] === $uid ? " $cost credits are held until you check in." : " You get $cost credits after check-in.") : ''));
                redirect('sessions.php?m=' . date('Y-m', $ts));
            }
        }
    } elseif ($action === 'checkin') {
        // The partner (not the booker) types the 4-digit code shown to the booker
        $sid = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare("SELECT se.*, r.sender_id, r.receiver_id FROM sessions se JOIN exchange_requests r ON r.id = se.request_id
                             WHERE se.id = ? AND (r.sender_id = ? OR r.receiver_id = ?) AND se.status = 'scheduled'");
        $st->execute([$sid, $uid, $uid]);
        $s = $st->fetch();
        $tries = $_SESSION['checkin_tries'][$sid] ?? 0;
        if (!$s) {
            flash('error', 'That session could not be found, or it is already finished or cancelled.');
        } elseif ((int)$s['created_by'] === $uid) {
            flash('error', 'Only your partner can check in to a session you booked.');
        } elseif (strtotime($s['scheduled_at']) - time() > 30 * 60) {
            flash('error', 'Check-in opens 30 minutes before the session starts.');
        } elseif ($tries >= 5) {
            flash('error', 'Too many wrong codes for this session. Ask your partner to read the code out again later.');
        } elseif (!hash_equals($s['checkin_code'], preg_replace('/\D/', '', $_POST['code'] ?? ''))) {
            $_SESSION['checkin_tries'][$sid] = $tries + 1;
            flash('error', 'That code is not right. Ask your partner for the 4-digit code on their Sessions page.');
        } else {
            $pdo->prepare("UPDATE sessions SET status = 'completed', checked_in_at = NOW() WHERE id = ?")->execute([$sid]);
            $paid = $s['credit_status'] === 'held' && release_lesson_credits($sid);
            notify((int)$s['created_by'], 'completed', $me['name'] . ' checked in to your session. It is marked as complete.', 'sessions.php');
            flash('success', 'Checked in. The session is marked as complete.' . ($paid ? ' ' . $s['credits'] . ' credits went to the tutor.' : ''));
        }
    } elseif (in_array($action, ['cancel', 'complete'])) {
        $sid = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare("SELECT se.*, r.sender_id, r.receiver_id FROM sessions se JOIN exchange_requests r ON r.id = se.request_id
                             WHERE se.id = ? AND (r.sender_id = ? OR r.receiver_id = ?) AND se.status = 'scheduled'");
        $st->execute([$sid, $uid, $uid]);
        $s = $st->fetch();
        if ($s && $action === 'complete' && $s['credit_status'] === 'held' && (int)$s['sender_id'] !== $uid) {
            // Only the learner can confirm a paid lesson without the check-in code
            flash('error', 'For a credit lesson, the learner confirms it: ask them to check in with the code or mark it done.');
        } elseif ($s) {
            $pdo->prepare('UPDATE sessions SET status = ? WHERE id = ?')->execute([$action === 'cancel' ? 'cancelled' : 'completed', $sid]);
            if ($s['credit_status'] === 'held') {
                $action === 'cancel' ? refund_lesson_credits($sid) : release_lesson_credits($sid);
            }
            if ($action === 'cancel') {
                $other = (int)$s['sender_id'] === $uid ? (int)$s['receiver_id'] : (int)$s['sender_id'];
                notify($other, 'session', $me['name'] . ' cancelled the session on ' . date('D j M, g:i A', strtotime($s['scheduled_at'])), 'sessions.php');
            }
            $cr = $s['credit_status'] === 'held' ? ($action === 'cancel' ? ' ' . $s['credits'] . ' credits went back to the learner.' : ' ' . $s['credits'] . ' credits went to the tutor.') : '';
            flash('success', ($action === 'cancel' ? 'Session cancelled.' : 'Session marked as done.') . $cr);
        }
    }
    redirect('sessions.php');
}

$st = $pdo->prepare("SELECT se.*, r.kind, r.sender_id learner_id, sw.name want_name, IF(r.sender_id = ?, ru.name, su.name) partner,
                            IF(r.sender_id = ?, COALESCE(so.name, 'Credits'), sw.name) i_teach, IF(r.sender_id = ?, sw.name, COALESCE(so.name, 'Credits')) i_learn
                     FROM sessions se
                     JOIN exchange_requests r ON r.id = se.request_id
                     JOIN users su ON su.id = r.sender_id JOIN users ru ON ru.id = r.receiver_id
                     LEFT JOIN skills so ON so.id = r.offer_skill_id JOIN skills sw ON sw.id = r.want_skill_id
                     WHERE r.sender_id = ? OR r.receiver_id = ?
                     ORDER BY se.scheduled_at");
$st->execute(array_fill(0, 5, $uid));
$all = $st->fetchAll();
/** "Java for Guitar" for a swap; "Guitar lesson" plus who pays for a credit lesson */
$what = function (array $s) use ($uid): string {
    if (($s['kind'] ?? 'swap') !== 'credit') return $s['i_teach'] . ' for ' . $s['i_learn'];
    return (int)$s['learner_id'] === $uid ? $s['want_name'] . ' lesson' : 'Teaching ' . $s['want_name'];
};
$creditNote = function (array $s) use ($uid): string {
    if ($s['credit_status'] === 'none') return '';
    $mine = (int)$s['learner_id'] === $uid;
    return match ($s['credit_status']) {
        'held'     => $mine ? $s['credits'] . ' credits held' : 'You earn ' . $s['credits'] . ' credits at check-in',
        'paid'     => $mine ? 'Paid ' . $s['credits'] . ' credits' : 'Earned ' . $s['credits'] . ' credits',
        'refunded' => $s['credits'] . ' credits refunded',
        default    => '',
    };
};
$isUpcoming = fn($s) => $s['status'] === 'scheduled' && strtotime($s['scheduled_at']) >= time();
$upcoming = array_values(array_filter($all, $isUpcoming));
$past     = array_reverse(array_values(array_filter($all, fn($s) => !$isUpcoming($s))));

// ---- Month calendar ----
$month = preg_match('/^\d{4}-\d{2}$/', $_GET['m'] ?? '') ? $_GET['m'] : date('Y-m');
$first = strtotime($month . '-01');
$byDay = [];
foreach ($all as $s) {
    if ($s['status'] !== 'cancelled' && date('Y-m', strtotime($s['scheduled_at'])) === $month) {
        $byDay[(int)date('j', strtotime($s['scheduled_at']))][] = $s;
    }
}
$lead = (int)date('N', $first) - 1;           // Monday-first grid
$daysInMonth = (int)date('t', $first);

$pre = (int)($_GET['request'] ?? 0);
$pageTitle = 'Sessions';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div><h1>Sessions</h1><p class="muted">Book time for your active swaps. SkillX checks both calendars for clashes. At the session, your partner enters your check-in code to confirm you both attended.</p></div>
    <?php $rel = reliability($uid); if ($rel !== null): ?><span class="level-pill big"><?= icon('badge-check', 17) ?>Reliability <?= $rel ?>%</span><?php endif; ?></div>

<div class="sessions-layout">
    <section class="panel">
        <h2>Book a session</h2>
        <?php if (!$active): ?>
            <div class="empty-box"><?= icon('calendar-plus', 22) ?><p>You need an accepted swap first. <a href="<?= base_url('requests.php') ?>">Check your swaps</a></p></div>
        <?php else: ?>
        <form method="post" data-validate>
            <?= csrf_field() ?><input type="hidden" name="action" value="create">
            <label>Swap
                <select name="request_id" required data-session-swap>
                    <?php foreach ($active as $a): ?>
                        <option value="<?= $a['id'] ?>" <?= $pre === (int)$a['id'] ? 'selected' : '' ?> data-credit="<?= $a['kind'] === 'credit' ? ((int)$a['sender_id'] === $uid ? 'learner' : 'tutor') : '' ?>"><?= e($a['partner']) ?>: <?= $a['kind'] === 'credit' ? e($a['want_name']) . ((int)$a['sender_id'] === $uid ? ' lesson (credits)' : ' (you teach, for credits)') : e($a['i_teach']) . ' for ' . e($a['i_learn']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="grid-2">
                <label>Date and time<input type="datetime-local" name="scheduled_at" required min="<?= date('Y-m-d\TH:i') ?>"></label>
                <label>Length
                    <select name="duration_min"><option value="30">30 min</option><option value="45">45 min</option><option value="60" selected>1 hour</option><option value="90">1.5 hours</option><option value="120">2 hours</option></select>
                </label>
            </div>
            <fieldset class="segmented" aria-label="Where">
                <label><input type="radio" name="mode" value="Online" checked data-mode><span><?= icon('video', 16) ?>Online</span></label>
                <label><input type="radio" name="mode" value="Offline" data-mode><span><?= icon('map-pin', 16) ?>On campus</span></label>
            </fieldset>
            <label><span data-loc-label>Meeting link</span><input type="text" name="location" placeholder="https://meet.google.com/..." data-loc-input></label>
            <p class="credit-cost" data-credit-cost data-rate="<?= CREDIT_RATE_PER_HOUR ?>" data-balance="<?= credit_balance($uid) ?>" hidden></p>
            <label>Plan for the session<textarea name="notes" rows="2" maxlength="500" placeholder="What will you cover?"></textarea></label>
            <button class="btn btn-primary btn-block"><?= icon('calendar-plus', 17) ?>Book session</button>
        </form>
        <?php endif; ?>
    </section>

    <div class="stack">
        <section class="panel">
            <div class="cal-head">
                <h2><?= date('F Y', $first) ?></h2>
                <div>
                    <a class="icon-btn" href="?m=<?= date('Y-m', strtotime('-1 month', $first)) ?>" aria-label="Previous month"><?= icon('chevron-left', 18) ?></a>
                    <a class="btn btn-ghost btn-sm" href="?m=<?= date('Y-m') ?>">Today</a>
                    <a class="icon-btn" href="?m=<?= date('Y-m', strtotime('+1 month', $first)) ?>" aria-label="Next month"><?= icon('chevron-right', 18) ?></a>
                </div>
            </div>
            <div class="cal" aria-label="Sessions in <?= date('F Y', $first) ?>">
                <?php foreach (DAYS as $d): ?><div class="cal-dow"><?= $d ?></div><?php endforeach; ?>
                <?php for ($i = 0; $i < $lead; $i++): ?><div class="cal-cell blank"></div><?php endfor; ?>
                <?php for ($d = 1; $d <= $daysInMonth; $d++):
                    $isToday = $month === date('Y-m') && $d === (int)date('j'); ?>
                    <div class="cal-cell <?= $isToday ? 'today' : '' ?> <?= isset($byDay[$d]) ? 'has' : '' ?>">
                        <span class="cal-d"><?= $d ?></span>
                        <?php foreach ($byDay[$d] ?? [] as $s): ?>
                            <span class="cal-ev <?= $s['status'] ?>" title="<?= e($what($s) . ' with ' . $s['partner']) ?>"><?= date('g:i', strtotime($s['scheduled_at'])) ?> <?= e(first_name($s['partner'])) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endfor; ?>
            </div>
        </section>

        <section class="panel">
            <h2>Upcoming</h2>
            <?php if (!$upcoming): ?><p class="empty">No sessions coming up.</p><?php endif; ?>
            <?php foreach ($upcoming as $s): $t = strtotime($s['scheduled_at']); ?>
                <div class="session">
                    <div class="date-tile"><b><?= date('j', $t) ?></b><?= date('M', $t) ?></div>
                    <div class="grow">
                        <strong><?= e($what($s)) ?></strong>
                        <?php if ($n = $creditNote($s)): ?><span class="credit-chip"><?= icon('coins', 13) ?><?= e($n) ?></span><?php endif; ?>
                        <small>With <?= e($s['partner']) ?>, <?= date('l g:i A', $t) ?>, <?= (int)$s['duration_min'] ?> min</small>
                        <small class="where"><?= icon($s['mode'] === 'Online' ? 'video' : 'map-pin', 14) ?>
                            <?php if ($s['mode'] === 'Online' && preg_match('#^https?://#', (string)$s['location'])): ?>
                                <a href="<?= e($s['location']) ?>" target="_blank" rel="noopener noreferrer">Join meeting</a>
                            <?php else: ?><?= e($s['location'] ?: ($s['mode'] === 'Online' ? 'Online, link to follow' : 'On campus')) ?><?php endif; ?>
                        </small>
                        <?php if ($s['notes']): ?><small class="muted"><?= e($s['notes']) ?></small><?php endif; ?>
                    </div>
                    <div class="session-actions">
                        <?php if ((int)$s['created_by'] === $uid): ?>
                            <span class="code-chip" title="Read this out to <?= e(first_name($s['partner'])) ?> during the session"><?= icon('key-round', 15) ?>Check-in code <b><?= e($s['checkin_code']) ?></b></span>
                        <?php else: ?>
                            <form method="post" class="checkin-form"><?= csrf_field() ?><input type="hidden" name="action" value="checkin"><input type="hidden" name="id" value="<?= $s['id'] ?>">
                                <input type="text" name="code" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" placeholder="Code" aria-label="4-digit check-in code from <?= e(first_name($s['partner'])) ?>" required>
                                <button class="btn btn-primary btn-sm"><?= icon('key-round', 15) ?>Check in</button>
                            </form>
                        <?php endif; ?>
                        <a class="btn btn-ghost btn-sm" target="_blank" rel="noopener noreferrer" href="<?= e(gcal_link('SkillX: ' . $what($s) . ' with ' . $s['partner'], $s['scheduled_at'], (int)$s['duration_min'], (string)$s['location'], (string)$s['notes'])) ?>"><?= icon('calendar-plus', 15) ?>Google Calendar</a>
                        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>">
                            <button name="action" value="cancel" class="btn btn-ghost btn-sm" data-confirm-btn="Cancel this session? <?= e(first_name($s['partner'])) ?> will be notified.<?= $s['credit_status'] === 'held' ? ' The ' . (int)$s['credits'] . ' credits go back to the learner.' : '' ?>">Cancel</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>

        <section class="panel">
            <h2>Past and cancelled</h2>
            <?php if (!$past): ?><p class="empty">Nothing here yet.</p><?php else: ?>
            <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Date</th><th>Swap</th><th>With</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                <?php foreach ($past as $s): ?>
                    <tr>
                        <td class="nowrap"><?= date('j M Y, g:i A', strtotime($s['scheduled_at'])) ?></td>
                        <td><?= e($what($s)) ?><?php if ($n = $creditNote($s)): ?><br><small class="muted"><?= e($n) ?></small><?php endif; ?></td>
                        <td><?= e($s['partner']) ?></td>
                        <td><?= status_badge($s['status'] === 'scheduled' ? 'overdue' : $s['status']) ?></td>
                        <td class="right"><?php if ($s['status'] === 'scheduled' && ($s['credit_status'] !== 'held' || (int)$s['learner_id'] === $uid)): ?>
                            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><button name="action" value="complete" class="btn btn-ghost btn-sm">Mark done</button></form>
                        <?php endif; ?>
                        <?php if ($s['status'] === 'scheduled' && $s['credit_status'] === 'held'): ?>
                            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><button name="action" value="cancel" class="btn btn-ghost btn-sm" data-confirm-btn="Mark this lesson as not held? The <?= (int)$s['credits'] ?> credits go back to the learner.">Did not happen</button></form>
                        <?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
