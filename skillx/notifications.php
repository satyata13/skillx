<?php
require_once __DIR__ . '/includes/functions.php';
$me = require_student();
$uid = (int)$me['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (($_POST['action'] ?? '') === 'read_all') {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$uid]);
        flash('success', 'All notifications marked as read.');
    } elseif (($_POST['action'] ?? '') === 'clear') {
        $pdo->prepare('DELETE FROM notifications WHERE user_id = ? AND is_read = 1')->execute([$uid]);
        flash('success', 'Read notifications cleared.');
    }
    redirect('notifications.php');
}

$st = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 100');
$st->execute([$uid]);
$rows = $st->fetchAll();
$unread = count(array_filter($rows, fn($n) => !$n['is_read']));

$pageTitle = 'Notifications';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div><h1>Notifications</h1><p class="muted"><?= $unread ? $unread . ' unread' : 'You are all caught up.' ?></p></div>
    <form method="post" class="head-actions"><?= csrf_field() ?>
        <?php if ($unread): ?><button name="action" value="read_all" class="btn btn-ghost btn-sm"><?= icon('check', 16) ?>Mark all as read</button><?php endif; ?>
        <?php if (count($rows) > $unread): ?><button name="action" value="clear" class="btn btn-ghost btn-sm"><?= icon('trash-2', 16) ?>Clear read</button><?php endif; ?>
    </form>
</div>
<section class="panel">
    <?php if (!$rows): ?><div class="empty-box"><?= icon('bell', 22) ?><p>No notifications. You will hear about requests, sessions and reviews here.</p></div><?php endif; ?>
    <ul class="activity big">
        <?php foreach ($rows as $n): ?>
            <li class="<?= $n['is_read'] ? '' : 'unread' ?>">
                <span class="act-icon t-<?= e($n['type']) ?>"><?= icon(notif_icon($n['type']), 16) ?></span>
                <a href="<?= base_url($n['link'] ?: 'notifications.php') ?>"><?= e($n['message']) ?></a>
                <time><?= time_ago($n['created_at']) ?></time>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php
// Opening this page counts as reading them
$pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$uid]);
include __DIR__ . '/includes/footer.php';
