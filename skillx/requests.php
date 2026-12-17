<?php
/**
 * Exchange request lifecycle (state machine):
 *   pending  --accept (receiver)-->  accepted  --complete (either)-->  completed --> review
 *   pending  --decline (receiver)--> rejected
 *   pending  --cancel (sender)----> cancelled
 */
require_once __DIR__ . '/includes/functions.php';
$me = require_student();
$uid = (int)$me['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $st = $pdo->prepare('SELECT r.*, COALESCE(so.name, "Credits") offer_name, sw.name want_name FROM exchange_requests r
                         LEFT JOIN skills so ON so.id = r.offer_skill_id JOIN skills sw ON sw.id = r.want_skill_id
                         WHERE r.id = ? AND (r.sender_id = ? OR r.receiver_id = ?)');
    $st->execute([$id, $uid, $uid]);
    $req = $st->fetch();

    if (!$req) {
        flash('error', 'That swap could not be found.');
    } else {
        $isReceiver = (int)$req['receiver_id'] === $uid;
        $isSender   = (int)$req['sender_id'] === $uid;
        $other      = $isSender ? (int)$req['receiver_id'] : (int)$req['sender_id'];
        $set = fn($s) => $pdo->prepare('UPDATE exchange_requests SET status = ? WHERE id = ?')->execute([$s, $id]);
        $isCredit = $req['kind'] === 'credit';
        $swapName = $isCredit ? $req['want_name'] . ' lesson' : $req['offer_name'] . ' and ' . $req['want_name'];

        switch ($action) {
            case 'accept':
                if ($isReceiver && $req['status'] === 'pending') {
                    $set('accepted');
                    notify($other, 'accepted', $me['name'] . ' accepted your swap: ' . $swapName, 'requests.php?tab=active');
                    flash('success', 'Swap accepted. Book your first session next.');
                    redirect('sessions.php?request=' . $id);
                }
                break;
            case 'reject':
                if ($isReceiver && $req['status'] === 'pending') {
                    $set('rejected');
                    notify($other, 'declined', $me['name'] . ' declined your swap request: ' . $swapName, 'requests.php?tab=history');
                    flash('success', 'Request declined.');
                }
                break;
            case 'cancel':
                if ($isSender && $req['status'] === 'pending') { $set('cancelled'); flash('success', 'Request cancelled.'); }
                break;
            case 'complete':
                if ($req['status'] === 'accepted') {
                    $set('completed');
                    if ($isCredit) {
                        // Lessons still booked: past ones are paid if the learner closes the swap, otherwise refunded
                        $open = $pdo->prepare("SELECT id, scheduled_at FROM sessions WHERE request_id = ? AND status = 'scheduled'");
                        $open->execute([$id]);
                        foreach ($open->fetchAll() as $o) {
                            $pay = $isSender && strtotime($o['scheduled_at']) < time();
                            $pdo->prepare('UPDATE sessions SET status = ? WHERE id = ?')->execute([$pay ? 'completed' : 'cancelled', $o['id']]);
                            $pay ? release_lesson_credits((int)$o['id']) : refund_lesson_credits((int)$o['id']);
                        }
                    } else {
                        $pdo->prepare("UPDATE sessions SET status='completed' WHERE request_id=? AND status='scheduled' AND scheduled_at < NOW()")->execute([$id]);
                    }
                    notify($other, 'completed', $me['name'] . ' marked your ' . $swapName . ' swap as complete. Leave a review.', 'requests.php?tab=history');
                    flash('success', 'Swap completed. Leave a review below.');
                    redirect('requests.php?tab=history');
                }
                break;
            case 'review':
                $rating = max(1, min(5, (int)($_POST['rating'] ?? 0)));
                if ($req['status'] === 'completed') {
                    $st = $pdo->prepare('INSERT IGNORE INTO reviews (request_id, reviewer_id, reviewee_id, rating, comment) VALUES (?,?,?,?,?)');
                    $st->execute([$id, $uid, $other, $rating, mb_substr(trim($_POST['comment'] ?? ''), 0, 300)]);
                    if ($st->rowCount()) {
                        if (!empty($_POST['endorse']) && (!$isCredit || $isSender)) {
                            // Endorse the skill the partner taught me
                            $taughtMe = $isSender ? (int)$req['want_skill_id'] : (int)$req['offer_skill_id'];
                            $pdo->prepare('INSERT IGNORE INTO endorsements (request_id, endorser_id, user_id, skill_id) VALUES (?,?,?,?)')
                                ->execute([$id, $uid, $other, $taughtMe]);
                            notify($other, 'review', $me['name'] . ' endorsed your ' . ($isSender ? $req['want_name'] : $req['offer_name']) . ' skill', 'profile.php');
                        }
                        notify($other, 'review', $me['name'] . ' gave you ' . $rating . ' star' . ($rating > 1 ? 's' : '') . ' for your ' . $swapName . ' swap', 'profile.php');
                        flash('success', 'Review posted.');
                    } else {
                        flash('info', 'You have already reviewed this swap.');
                    }
                }
                break;
        }
    }
    redirect('requests.php?tab=' . urlencode($_POST['tab'] ?? 'incoming'));
}

$tab = $_GET['tab'] ?? 'incoming';
$tabs = [
    'incoming' => ['Incoming', "r.receiver_id = :u AND r.status = 'pending'"],
    'sent'     => ['Sent',     "r.sender_id = :u AND r.status = 'pending'"],
    'active'   => ['Active',   "(r.sender_id = :u OR r.receiver_id = :u) AND r.status = 'accepted'"],
    'history'  => ['History',  "(r.sender_id = :u OR r.receiver_id = :u) AND r.status IN ('completed','rejected','cancelled')"],
];
if (!isset($tabs[$tab])) $tab = 'incoming';

$counts = [];
foreach ($tabs as $k => [$label, $where]) {
    $c = $pdo->prepare("SELECT COUNT(*) FROM exchange_requests r WHERE $where");
    $c->execute([':u' => $uid]);
    $counts[$k] = (int)$c->fetchColumn();
}

$st = $pdo->prepare("SELECT r.*, su.name sender_name, ru.name receiver_name, su.avatar sender_avatar, ru.avatar receiver_avatar,
                            COALESCE(so.name, 'Credits') offer_skill, sw.name want_skill,
                            (SELECT COUNT(*) FROM reviews rv WHERE rv.request_id = r.id AND rv.reviewer_id = :u) reviewed,
                            (SELECT COUNT(*) FROM sessions se WHERE se.request_id = r.id AND se.status <> 'cancelled') session_count
                     FROM exchange_requests r
                     JOIN users su ON su.id = r.sender_id JOIN users ru ON ru.id = r.receiver_id
                     LEFT JOIN skills so ON so.id = r.offer_skill_id JOIN skills sw ON sw.id = r.want_skill_id
                     WHERE {$tabs[$tab][1]} ORDER BY r.updated_at DESC");
$st->execute([':u' => $uid]);
$rows = $st->fetchAll();

$empty = [
    'incoming' => 'No requests waiting for you. When someone wants to swap, it shows up here.',
    'sent'     => 'You have no requests waiting on a reply.',
    'active'   => 'No active swaps. Accept a request, or send one from your matches.',
    'history'  => 'Finished, declined and cancelled swaps will show up here.',
];
$pageTitle = 'Swaps';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div><h1>Swaps</h1><p class="muted">Requests you have sent and received, and swaps in progress.</p></div></div>

<nav class="tabs" aria-label="Swap status">
    <?php foreach ($tabs as $k => [$label]): ?>
        <a href="?tab=<?= $k ?>" <?= $tab === $k ? 'aria-current="page"' : '' ?>><?= $label ?> <span><?= $counts[$k] ?></span></a>
    <?php endforeach; ?>
</nav>

<?php if (!$rows): ?>
    <div class="panel empty-state"><?= icon('arrow-left-right', 28) ?><p><?= $empty[$tab] ?></p><a class="btn btn-ghost" href="<?= base_url('matches.php') ?>">See your matches</a></div>
<?php endif; ?>

<div class="request-list">
<?php foreach ($rows as $r):
    $iAmSender = (int)$r['sender_id'] === $uid;
    $partner   = $iAmSender ? $r['receiver_name'] : $r['sender_name'];
    $pAvatar   = $iAmSender ? $r['receiver_avatar'] : $r['sender_avatar'];
    $partnerId = $iAmSender ? $r['receiver_id'] : $r['sender_id'];
    $iTeach    = $iAmSender ? $r['offer_skill'] : $r['want_skill'];
    $iLearn    = $iAmSender ? $r['want_skill'] : $r['offer_skill'];
    $isCredit  = $r['kind'] === 'credit';
    $rate      = CREDIT_RATE_PER_HOUR . ' credits / hour';
?>
    <article class="request">
        <header class="request-head">
            <?= avatar($partner, '', $pAvatar) ?>
            <div class="grow">
                <strong><a href="<?= base_url('profile.php?id=' . $partnerId) ?>"><?= e($partner) ?></a></strong>
                <small class="muted"><?= $iAmSender ? 'You sent this' : 'Sent to you' ?> <?= time_ago($r['created_at']) ?></small>
            </div>
            <?php if ($isCredit): ?><span class="badge badge-credit"><?= icon('coins', 13) ?>Credit lesson</span><?php endif; ?>
            <?= status_badge($r['status']) ?>
        </header>
        <?= !$isCredit ? ticket($iTeach, $iLearn)
            : ($iAmSender ? ticket($rate, $r['want_skill'], 'You pay', 'You learn', 'ticket-credit') : ticket($r['want_skill'], $rate, 'You teach', 'You earn', 'ticket-credit')) ?>
        <?php if ($r['message']): ?><blockquote><?= nl2br(e($r['message'])) ?></blockquote><?php endif; ?>

        <div class="request-actions">
            <?php if ($r['status'] === 'pending' && !$iAmSender): ?>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="tab" value="<?= $tab ?>"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                    <button name="action" value="accept" class="btn btn-primary btn-sm"><?= icon('check', 16) ?>Accept</button>
                    <button name="action" value="reject" class="btn btn-ghost btn-sm">Decline</button>
                </form>
                <a class="btn btn-ghost btn-sm" href="<?= base_url('messages.php?with=' . $partnerId) ?>">Ask a question</a>
            <?php elseif ($r['status'] === 'pending'): ?>
                <form method="post" data-confirm="Cancel this request?"><?= csrf_field() ?><input type="hidden" name="tab" value="<?= $tab ?>"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                    <button name="action" value="cancel" class="btn btn-ghost btn-sm">Cancel request</button>
                </form>
            <?php elseif ($r['status'] === 'accepted'): ?>
                <a class="btn btn-primary btn-sm" href="<?= base_url('sessions.php?request=' . $r['id']) ?>"><?= icon('calendar-plus', 16) ?>Book session</a>
                <a class="btn btn-ghost btn-sm" href="<?= base_url('planner.php?request=' . $r['id']) ?>"><?= icon('notebook-pen', 16) ?>Plan sessions</a>
                <span class="small muted"><?= (int)$r['session_count'] ?> session<?= $r['session_count'] == 1 ? '' : 's' ?> booked</span>
                <a class="btn btn-ghost btn-sm" href="<?= base_url('messages.php?with=' . $partnerId) ?>">Message</a>
                <form method="post" data-confirm="<?= $isCredit ? 'Finish these lessons? Lessons still booked are cancelled and their credits returned' . ($iAmSender ? ', except past ones, which are paid.' : '.') : 'Mark this swap as complete? You can then review each other.' ?>"><?= csrf_field() ?><input type="hidden" name="tab" value="<?= $tab ?>"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                    <button name="action" value="complete" class="btn btn-ghost btn-sm">Mark complete</button>
                </form>
            <?php elseif ($r['status'] === 'completed' && !$r['reviewed']): ?>
                <form method="post" class="review-form" data-validate><?= csrf_field() ?><input type="hidden" name="tab" value="<?= $tab ?>"><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="action" value="review">
                    <fieldset class="star-input" aria-label="Rating">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" id="s<?= $r['id'] . '_' . $i ?>" name="rating" value="<?= $i ?>" required><label for="s<?= $r['id'] . '_' . $i ?>" title="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>"><?= icon('star', 24) ?></label>
                        <?php endfor; ?>
                    </fieldset>
                    <input type="text" name="comment" placeholder="<?= $isCredit && !$iAmSender ? 'How was teaching ' . e(first_name($partner)) . '?' : 'How was learning with ' . e(first_name($partner)) . '?' ?>" maxlength="300">
                    <?php if (!$isCredit || $iAmSender): ?>
                    <label class="check"><input type="checkbox" name="endorse" value="1" checked><span><?= icon('badge-check', 15) ?>Endorse <?= e(first_name($partner)) ?>'s <?= e($iLearn) ?> skill</span></label>
                    <?php endif; ?>
                    <button class="btn btn-primary btn-sm">Post review</button>
                </form>
            <?php elseif ($r['status'] === 'completed'): ?>
                <span class="small muted"><?= icon('circle-check', 15) ?> You reviewed this swap</span>
            <?php endif; ?>
        </div>
    </article>
<?php endforeach; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
