<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/matching.php';
$me = require_student();
$uid = (int)$me['id'];

$count = function (string $sql) use ($pdo, $uid): int {
    $s = $pdo->prepare($sql);
    $s->execute(array_fill(0, substr_count($sql, '?'), $uid));
    return (int)$s->fetchColumn();
};
$active    = $count("SELECT COUNT(*) FROM exchange_requests WHERE (sender_id=? OR receiver_id=?) AND status='accepted'");
$completed = $count("SELECT COUNT(*) FROM exchange_requests WHERE (sender_id=? OR receiver_id=?) AND status='completed'");
$teaching  = $count("SELECT COUNT(*) FROM user_skills WHERE user_id=? AND type='offer'");
$rating    = user_rating($uid);
$points    = user_points($uid);
$level     = level_info($points);
$profile   = profile_completeness($me);

// Next sessions
$st = $pdo->prepare("SELECT se.*, IF(r.sender_id = ?, ru.name, su.name) partner, IF(r.sender_id = ?, ru.avatar, su.avatar) partner_avatar,
                            IF(r.sender_id = ?, COALESCE(so.name, 'Credits'), sw.name) i_teach, IF(r.sender_id = ?, sw.name, COALESCE(so.name, 'Credits')) i_learn
                     FROM sessions se
                     JOIN exchange_requests r ON r.id = se.request_id
                     JOIN users su ON su.id = r.sender_id JOIN users ru ON ru.id = r.receiver_id
                     LEFT JOIN skills so ON so.id = r.offer_skill_id JOIN skills sw ON sw.id = r.want_skill_id
                     WHERE (r.sender_id = ? OR r.receiver_id = ?) AND se.status = 'scheduled' AND se.scheduled_at >= NOW()
                     ORDER BY se.scheduled_at LIMIT 3");
$st->execute(array_fill(0, 6, $uid));
$upcoming = $st->fetchAll();

// Incoming requests
$st = $pdo->prepare("SELECT r.*, u.name sender_name, u.avatar, COALESCE(so.name, 'Credits') offer_skill, sw.name want_skill
                     FROM exchange_requests r
                     JOIN users u ON u.id = r.sender_id
                     LEFT JOIN skills so ON so.id = r.offer_skill_id JOIN skills sw ON sw.id = r.want_skill_id
                     WHERE r.receiver_id = ? AND r.status = 'pending' ORDER BY r.created_at DESC LIMIT 3");
$st->execute([$uid]);
$incoming = $st->fetchAll();

$suggested = array_slice(find_matches($uid, $me['availability_days']), 0, 3, true);

$st = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5');
$st->execute([$uid]);
$activity = $st->fetchAll();

$h = (int)date('G');
$greet = $h < 12 ? 'Good morning' : ($h < 17 ? 'Good afternoon' : 'Good evening');
$pageTitle = 'Home';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1><?= $greet ?>, <?= e(first_name($me['name'])) ?></h1>
        <p class="muted"><?= $incoming ? count($incoming) . ' swap request' . (count($incoming) > 1 ? 's are' : ' is') . ' waiting for your answer.' : ($upcoming ? 'Your next session is ' . date('l \a\t g:i A', strtotime($upcoming[0]['scheduled_at'])) . '.' : 'Find someone to swap with today.') ?></p>
    </div>
    <a class="btn btn-primary" href="<?= base_url('matches.php') ?>"><?= icon('sparkles', 18) ?>See matches</a>
</div>

<div class="dash-top">
    <section class="panel level-panel">
        <div class="level-row">
            <div>
                <p class="label">Your level</p>
                <p class="level-name"><?= e($level['name']) ?></p>
            </div>
            <div class="points"><strong><?= $points ?></strong><span>points</span></div>
        </div>
        <div class="bar" role="progressbar" aria-label="Progress to the next level" aria-valuenow="<?= $level['progress'] ?>" aria-valuemin="0" aria-valuemax="100"><span style="width:<?= $level['progress'] ?>%"></span></div>
        <p class="small muted"><?= $level['next'] ? $level['need'] . ' points to ' . e($level['next']) . '. Finished swaps, sessions and good reviews all count.' : 'Top level reached.' ?></p>
        <dl class="mini-stats">
            <div><dt>Credits</dt><dd><a href="<?= base_url('credits.php') ?>"><?= credit_balance($uid) ?></a></dd></div>
            <div><dt>Active swaps</dt><dd><?= $active ?></dd></div>
            <div><dt>Completed</dt><dd><?= $completed ?></dd></div>
            <div><dt>Rating</dt><dd><?= $rating['cnt'] ? $rating['avg'] . ' / 5' : 'None yet' ?></dd></div>
        </dl>
    </section>

    <section class="panel profile-panel">
        <div class="ring" style="--p:<?= $profile['pct'] ?>"><span><?= $profile['pct'] ?>%</span></div>
        <div>
            <h2>Profile strength</h2>
            <?php if ($profile['missing']): ?>
                <p class="small muted">Complete profiles get more swap requests.</p>
                <ul class="todo">
                    <?php foreach (array_slice($profile['missing'], 0, 3) as $m): ?>
                        <li><a href="<?= base_url($m[2]) ?>"><?= icon('plus', 15) ?><?= e($m[0]) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="small muted">Your profile is complete.</p>
            <?php endif; ?>
        </div>
    </section>
</div>

<div class="dash-grid">
    <section class="panel">
        <div class="panel-head"><h2>Coming up</h2><a href="<?= base_url('sessions.php') ?>">All sessions</a></div>
        <?php if (!$upcoming): ?>
            <div class="empty-box"><?= icon('calendar', 22) ?><p>No sessions booked. Once a swap is accepted, book your first session from the Sessions page.</p></div>
        <?php else: foreach ($upcoming as $s): $t = strtotime($s['scheduled_at']); ?>
            <div class="row-item">
                <div class="date-tile"><b><?= date('j', $t) ?></b><?= date('M', $t) ?></div>
                <div class="grow">
                    <strong><?= e($s['i_teach']) ?> for <?= e($s['i_learn']) ?></strong>
                    <small>With <?= e($s['partner']) ?>, <?= date('D g:i A', $t) ?>, <?= $s['mode'] === 'Online' ? 'online' : e($s['location']) ?></small>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </section>

    <section class="panel">
        <div class="panel-head"><h2>Waiting for you</h2><a href="<?= base_url('requests.php') ?>">All swaps</a></div>
        <?php if (!$incoming): ?>
            <div class="empty-box"><?= icon('inbox', 22) ?><p>No requests waiting. Students who match you can send one any time.</p></div>
        <?php else: foreach ($incoming as $r): ?>
            <div class="row-item">
                <?= avatar($r['sender_name'], '', $r['avatar']) ?>
                <div class="grow">
                    <strong><?= e($r['sender_name']) ?></strong>
                    <small>Teaches you <?= e($r['offer_skill']) ?>, wants <?= e($r['want_skill']) ?></small>
                </div>
                <a class="btn btn-sm btn-ghost" href="<?= base_url('requests.php') ?>">Reply</a>
            </div>
        <?php endforeach; endif; ?>
    </section>

    <section class="panel span-2">
        <div class="panel-head"><h2>Suggested swaps</h2><a href="<?= base_url('matches.php') ?>">All matches</a></div>
        <?php if (!$suggested): ?>
            <div class="empty-box"><?= icon('sparkles', 22) ?><p>Add skills you teach and want to learn, and suggestions will appear here. <a href="<?= base_url('skills.php') ?>">Add skills</a></p></div>
        <?php else: ?>
        <div class="suggest-grid">
            <?php foreach ($suggested as $m): $u = $m['user']; ?>
                <a class="suggest" href="<?= base_url('profile.php?id=' . $u['id']) ?>">
                    <div class="suggest-who"><?= avatar($u['name'], '', $u['avatar']) ?><div><strong><?= e($u['name']) ?></strong><small><?= $m['two_way'] ? 'Two-way match' : 'One-way match' ?></small></div></div>
                    <?= ticket(reset($m['learn']) ?: 'Anything', reset($m['teach']) ?: 'Ask them', 'You teach', 'You learn', 'ticket-sm') ?>
                </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>

    <section class="panel span-2">
        <div class="panel-head"><h2>Recent activity</h2><a href="<?= base_url('notifications.php') ?>">All notifications</a></div>
        <?php if (!$activity): ?><p class="empty">Nothing yet.</p><?php endif; ?>
        <ul class="activity">
            <?php foreach ($activity as $n): ?>
                <li class="<?= $n['is_read'] ? '' : 'unread' ?>">
                    <span class="act-icon t-<?= e($n['type']) ?>"><?= icon(notif_icon($n['type']), 16) ?></span>
                    <a href="<?= base_url($n['link'] ?: 'notifications.php') ?>"><?= e($n['message']) ?></a>
                    <time><?= time_ago($n['created_at']) ?></time>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
