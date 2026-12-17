<?php
require_once __DIR__ . '/includes/functions.php';
$me = require_student();
$uid = (int)$me['id'];
$withId = (int)($_GET['with'] ?? $_POST['with'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $body = trim($_POST['body'] ?? '');
    $chk = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role='student' AND status='active'");
    $chk->execute([$withId]);
    if ($body !== '' && $withId !== $uid && $chk->fetch()) {
        $pdo->prepare('INSERT INTO messages (sender_id, receiver_id, body) VALUES (?,?,?)')->execute([$uid, $withId, mb_substr($body, 0, 2000)]);
    }
    if (is_ajax()) json_out(['ok' => true]);
    redirect('messages.php?with=' . $withId);
}

// Conversation list: latest message per partner
$st = $pdo->prepare("SELECT u.id, u.name, u.avatar, m.body, m.created_at, m.sender_id,
                            (SELECT COUNT(*) FROM messages x WHERE x.sender_id = u.id AND x.receiver_id = ? AND x.is_read = 0) unread
                     FROM users u
                     JOIN messages m ON m.id = (
                         SELECT MAX(id) FROM messages
                         WHERE (sender_id = u.id AND receiver_id = ?) OR (sender_id = ? AND receiver_id = u.id))
                     ORDER BY m.id DESC");
$st->execute([$uid, $uid, $uid]);
$convos = $st->fetchAll();

$partner = null; $thread = [];
if ($withId && $withId !== $uid) {
    $st = $pdo->prepare("SELECT id, name, department, avatar FROM users WHERE id = ? AND role='student'");
    $st->execute([$withId]);
    $partner = $st->fetch();
    if ($partner) {
        $pdo->prepare('UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?')->execute([$withId, $uid]);
        $st = $pdo->prepare('SELECT * FROM messages WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?) ORDER BY created_at, id');
        $st->execute([$uid, $withId, $withId, $uid]);
        $thread = $st->fetchAll();
    }
}

// Polling endpoint used by the chat window
if (isset($_GET['poll']) && $partner) {
    json_out(array_map(fn($m) => [
        'id' => (int)$m['id'], 'mine' => (int)$m['sender_id'] === $uid, 'body' => $m['body'],
        'time' => date('g:i A', strtotime($m['created_at'])), 'day' => date('j M Y', strtotime($m['created_at'])),
    ], $thread));
}

$pageTitle = 'Messages';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div><h1>Messages</h1></div></div>

<div class="chat <?= $partner ? 'has-thread' : '' ?>">
    <aside class="chat-list" aria-label="Conversations">
        <?php if (!$convos && !$partner): ?><div class="empty-box"><?= icon('message-circle', 22) ?><p>No conversations yet. Message someone from their profile or your matches.</p></div><?php endif; ?>
        <?php if ($partner && !in_array($partner['id'], array_column($convos, 'id'))): ?>
            <a class="chat-item active" href="?with=<?= $partner['id'] ?>"><?= avatar($partner['name'], 'sm', $partner['avatar']) ?><div class="grow"><strong><?= e($partner['name']) ?></strong><small>New conversation</small></div></a>
        <?php endif; ?>
        <?php foreach ($convos as $c): ?>
            <a class="chat-item <?= $withId === (int)$c['id'] ? 'active' : '' ?>" href="?with=<?= $c['id'] ?>">
                <?= avatar($c['name'], 'sm', $c['avatar']) ?>
                <div class="grow"><strong><?= e($c['name']) ?></strong><small><?= (int)$c['sender_id'] === $uid ? 'You: ' : '' ?><?= e(mb_strimwidth($c['body'], 0, 42, '...')) ?></small></div>
                <span class="chat-meta"><time><?= time_ago($c['created_at']) ?></time><?php if ($c['unread'] && $withId !== (int)$c['id']): ?><span class="count"><?= $c['unread'] ?></span><?php endif; ?></span>
            </a>
        <?php endforeach; ?>
    </aside>

    <section class="chat-thread">
        <?php if (!$partner): ?>
            <div class="chat-empty"><?= icon('message-circle', 32) ?><p>Choose a conversation</p></div>
        <?php else: ?>
            <header class="chat-head">
                <a href="<?= base_url('messages.php') ?>" class="icon-btn chat-back" aria-label="Back to conversations"><?= icon('chevron-left', 20) ?></a>
                <?= avatar($partner['name'], 'sm', $partner['avatar']) ?>
                <div class="grow"><strong><a href="<?= base_url('profile.php?id=' . $partner['id']) ?>"><?= e($partner['name']) ?></a></strong><small class="muted"><?= e($partner['department']) ?></small></div>
                <a class="btn btn-ghost btn-sm" href="<?= base_url('request.php?to=' . $partner['id']) ?>">Request swap</a>
            </header>
            <div class="chat-body" data-chat-body data-poll="<?= base_url('messages.php?with=' . $partner['id'] . '&poll=1') ?>">
                <?php if (!$thread): ?><p class="empty center">Say hello and suggest a time to meet.</p><?php endif; ?>
                <?php $lastDay = ''; foreach ($thread as $m): $day = date('j M Y', strtotime($m['created_at'])); ?>
                    <?php if ($day !== $lastDay): $lastDay = $day; ?><div class="chat-day" data-day="<?= $day ?>"><?= $day === date('j M Y') ? 'Today' : $day ?></div><?php endif; ?>
                    <div class="bubble <?= (int)$m['sender_id'] === $uid ? 'mine' : '' ?>" data-id="<?= $m['id'] ?>"><?= nl2br(e($m['body'])) ?><time><?= date('g:i A', strtotime($m['created_at'])) ?></time></div>
                <?php endforeach; ?>
            </div>
            <form class="chat-form" method="post" data-chat-form>
                <?= csrf_field() ?><input type="hidden" name="with" value="<?= $partner['id'] ?>">
                <textarea name="body" rows="1" placeholder="Write a message" required maxlength="2000" aria-label="Message"></textarea>
                <button class="btn btn-primary" aria-label="Send"><?= icon('send', 18) ?></button>
            </form>
        <?php endif; ?>
    </section>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
