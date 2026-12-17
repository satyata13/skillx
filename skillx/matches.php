<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/matching.php';
$me = require_student();
$uid = (int)$me['id'];

$filter  = ($_GET['show'] ?? '') === 'two-way' ? 'two-way' : 'all';
$matches = find_matches($uid, $me['availability_days']);
$twoWay  = count(array_filter($matches, fn($m) => $m['two_way']));
if ($filter === 'two-way') $matches = array_filter($matches, fn($m) => $m['two_way']);

$st = $pdo->prepare('SELECT COUNT(*) FROM user_skills WHERE user_id = ?');
$st->execute([$uid]);
$hasSkills = (int)$st->fetchColumn();

$pageTitle = 'Matches';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div><h1>Your matches</h1><p class="muted">Two-way matches can teach you something and also want to learn something you teach. They are listed first.</p></div>
</div>

<?php if (!$hasSkills): ?>
    <div class="panel empty-state"><?= icon('sparkles', 28) ?><h2>Add skills to get matched</h2><p>Tell SkillX what you can teach and what you want to learn.</p><a class="btn btn-primary" href="<?= base_url('skills.php') ?>">Add skills</a></div>
<?php elseif (!$matches && $filter === 'all'): ?>
    <div class="panel empty-state"><?= icon('search', 28) ?><h2>No matches yet</h2><p>Add a few more skills, or browse everyone who is teaching.</p><a class="btn btn-primary" href="<?= base_url('browse.php') ?>">Browse students</a></div>
<?php else: ?>
<nav class="tabs" aria-label="Filter matches">
    <a href="?show=all" <?= $filter === 'all' ? 'aria-current="page"' : '' ?>>All</a>
    <a href="?show=two-way" <?= $filter === 'two-way' ? 'aria-current="page"' : '' ?>>Two-way <span><?= $twoWay ?></span></a>
</nav>
<div class="match-list">
    <?php foreach ($matches as $m): $u = $m['user']; $r = user_rating((int)$u['id']); ?>
    <article class="match <?= $m['two_way'] ? 'is-two-way' : '' ?>">
        <header class="match-head">
            <?= avatar($u['name'], 'lg', $u['avatar']) ?>
            <div class="grow">
                <h2><a href="<?= base_url('profile.php?id=' . $u['id']) ?>"><?= e($u['name']) ?></a></h2>
                <?php $rel = reliability((int)$u['id']); ?>
                <p class="small muted"><?= e($u['department']) ?>, year <?= (int)$u['year'] ?><?= $r['cnt'] ? ', rated ' . $r['avg'] : '' ?><?= $rel !== null ? ', ' . $rel . '% reliable' : '' ?></p>
            </div>
            <span class="match-tag"><?= $m['two_way'] ? icon('sparkles', 15) . 'Two-way' : 'One-way' ?></span>
        </header>
        <div class="ticket">
            <div class="ticket-half teach">
                <small>You could teach</small>
                <?php if ($m['learn']): foreach ($m['learn'] as $s) echo '<strong>' . e($s) . '</strong>'; else: ?><span class="muted small">Nothing they listed</span><?php endif; ?>
            </div>
            <div class="ticket-cut" aria-hidden="true"><?= icon('arrow-left-right', 16) ?></div>
            <div class="ticket-half learn">
                <small>You could learn</small>
                <?php if ($m['teach']): foreach ($m['teach'] as $s) echo '<strong>' . e($s) . '</strong>'; else: ?><span class="muted small">Nothing you listed</span><?php endif; ?>
            </div>
        </div>
        <footer class="match-foot">
            <div class="free">
                <?= day_chips($u['availability_days'], $m['shared']) ?>
                <span class="small muted"><?= $m['shared'] ? 'Both free on ' . implode(', ', $m['shared']) : 'No shared free days yet' ?></span>
            </div>
            <div class="actions">
                <a class="btn btn-ghost btn-sm" href="<?= base_url('messages.php?with=' . $u['id']) ?>"><?= icon('message-circle', 16) ?>Message</a>
                <a class="btn btn-primary btn-sm" href="<?= base_url('request.php?to=' . $u['id']
                    . ($m['learn'] ? '&offer=' . array_key_first($m['learn']) : '')
                    . ($m['teach'] ? '&want=' . array_key_first($m['teach']) : '')) ?>">Request swap</a>
            </div>
        </footer>
    </article>
    <?php endforeach; ?>
    <?php if (!$matches): ?><div class="panel empty-state"><p>No two-way matches yet. Check the All tab.</p></div><?php endif; ?>
</div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
