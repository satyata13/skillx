<?php
require_once __DIR__ . '/includes/functions.php';
$me = require_student();
$uid = (int)$me['id'];

$board = $pdo->query("SELECT u.id, u.name, u.department, u.avatar, " . points_sql() . " AS points,
                        (SELECT ROUND(AVG(rating),1) FROM reviews WHERE reviewee_id = u.id) avg_rating,
                        (SELECT COUNT(*) FROM exchange_requests x WHERE (x.sender_id = u.id OR x.receiver_id = u.id) AND x.status = 'completed') swaps
                      FROM users u WHERE u.role = 'student' AND u.status = 'active'
                      ORDER BY points DESC, avg_rating DESC, u.name LIMIT 20")->fetchAll();

// Skills with the biggest gap between learners and teachers
$wanted = $pdo->query("SELECT s.id, s.name, SUM(us.type='want') learners, SUM(us.type='offer') teachers
                       FROM skills s JOIN user_skills us ON us.skill_id = s.id
                       GROUP BY s.id HAVING SUM(us.type='want') > 0
                       ORDER BY SUM(us.type='want') - SUM(us.type='offer') DESC, SUM(us.type='want') DESC LIMIT 6")->fetchAll();
$st = $pdo->prepare("SELECT skill_id FROM user_skills WHERE user_id = ? AND type = 'offer'");
$st->execute([$uid]);
$iTeach = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));

$myRank = null;
foreach ($board as $i => $b) if ((int)$b['id'] === $uid) $myRank = $i + 1;

$pageTitle = 'Leaderboard';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div><h1>Leaderboard</h1><p class="muted">Points come from finished swaps (50), completed sessions (20) and every review star you receive (10).</p></div>
    <?php if ($myRank): ?><span class="level-pill big"><?= icon('trophy', 17) ?>You are #<?= $myRank ?></span><?php endif; ?>
</div>

<div class="board-layout">
    <section class="panel">
        <h2>Top students</h2>
        <ol class="board">
            <?php foreach ($board as $i => $b): $lv = level_info((int)$b['points']); ?>
                <li class="<?= (int)$b['id'] === $uid ? 'me' : '' ?> <?= $i < 3 ? 'top top-' . ($i + 1) : '' ?>">
                    <span class="rank"><?= $i + 1 ?></span>
                    <?= avatar($b['name'], 'sm', $b['avatar']) ?>
                    <div class="grow">
                        <a href="<?= base_url('profile.php?id=' . $b['id']) ?>"><strong><?= e($b['name']) ?></strong></a>
                        <small class="muted"><?= e($lv['name']) ?>, <?= (int)$b['swaps'] ?> swap<?= $b['swaps'] == 1 ? '' : 's' ?><?= $b['avg_rating'] ? ', rated ' . $b['avg_rating'] : '' ?></small>
                    </div>
                    <span class="pts"><?= (int)$b['points'] ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>

    <section class="panel">
        <h2>Most wanted skills</h2>
        <p class="small muted">More students want to learn these than there are people teaching them.</p>
        <ul class="wanted">
            <?php foreach ($wanted as $w): $max = max(1, (int)$w['learners'], (int)$w['teachers']); ?>
                <li>
                    <div class="wanted-top"><strong><?= e($w['name']) ?></strong>
                        <?php if (in_array((int)$w['id'], $iTeach, true)): ?><a class="small" href="<?= base_url('matches.php') ?>">You teach this</a><?php endif; ?></div>
                    <div class="duo">
                        <span class="duo-learn" style="width:<?= $w['learners'] / $max * 100 ?>%"><?= (int)$w['learners'] ?> want it</span>
                        <span class="duo-teach" style="width:<?= max(8, $w['teachers'] / $max * 100) ?>%"><?= (int)$w['teachers'] ?> teach</span>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
