<?php
require_once __DIR__ . '/includes/functions.php';
$me = require_student();
$uid = (int)$me['id'];

$st = $pdo->prepare("SELECT u.id, u.name, u.department, u.year, u.avatar, u.availability_days, b.created_at saved_at,
                            (SELECT GROUP_CONCAT(s.name ORDER BY s.name SEPARATOR ';;') FROM user_skills us JOIN skills s ON s.id = us.skill_id
                             WHERE us.user_id = u.id AND us.type = 'offer') offers
                     FROM bookmarks b JOIN users u ON u.id = b.target_id
                     WHERE b.user_id = ? AND u.status = 'active' ORDER BY b.created_at DESC");
$st->execute([$uid]);
$rows = $st->fetchAll();

$pageTitle = 'Saved';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div><h1>Saved students</h1><p class="muted">People you want to swap with later. Save anyone with the bookmark button.</p></div></div>

<?php if (!$rows): ?>
    <div class="panel empty-state"><?= icon('bookmark', 28) ?><h2>Nobody saved yet</h2><p>Use the bookmark on a student's card or profile to keep them here.</p><a class="btn btn-primary" href="<?= base_url('browse.php') ?>">Browse students</a></div>
<?php else: ?>
<div class="people-grid">
<?php foreach ($rows as $p): ?>
    <article class="person" data-saved-card>
        <div class="person-head">
            <?= avatar($p['name'], 'lg', $p['avatar']) ?>
            <div class="grow">
                <h2><a href="<?= base_url('profile.php?id=' . $p['id']) ?>"><?= e($p['name']) ?></a></h2>
                <p class="small muted"><?= e($p['department']) ?>, saved <?= time_ago($p['saved_at']) ?></p>
            </div>
            <button class="icon-btn save-btn saved" data-bookmark="<?= $p['id'] ?>" aria-pressed="true" aria-label="Remove <?= e($p['name']) ?> from saved"><?= icon('bookmark', 19) ?></button>
        </div>
        <div class="chips">
            <?php foreach (array_filter(explode(';;', (string)$p['offers'])) as $o): ?><span class="chip chip-teach"><?= e($o) ?></span><?php endforeach; ?>
        </div>
        <div class="person-foot">
            <?= day_chips($p['availability_days'], days_of($me['availability_days'])) ?>
            <a class="btn btn-primary btn-sm" href="<?= base_url('request.php?to=' . $p['id']) ?>">Request swap</a>
        </div>
    </article>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
