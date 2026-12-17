<?php
require_once __DIR__ . '/../includes/functions.php';
$me = require_admin();

$count = fn($sql) => (int)$pdo->query($sql)->fetchColumn();
$stats = [
    ['Students',         $count("SELECT COUNT(*) FROM users WHERE role='student'"), 'users'],
    ['Skills in catalog',$count("SELECT COUNT(*) FROM skills"), 'book-open'],
    ['Pending requests', $count("SELECT COUNT(*) FROM exchange_requests WHERE status='pending'"), 'inbox'],
    ['Sessions held',    $count("SELECT COUNT(*) FROM sessions WHERE status='completed'"), 'calendar'],
    ['Open reports',     $count("SELECT COUNT(*) FROM reports WHERE status='open'"), 'flag'],
    ['Assistant questions', $count("SELECT COUNT(*) FROM assistant_logs"), 'bot'],
];
$intents = $pdo->query("SELECT intent, COUNT(*) c FROM assistant_logs GROUP BY intent ORDER BY c DESC LIMIT 6")->fetchAll();
$unanswered = $pdo->query("SELECT l.question, l.created_at, u.name FROM assistant_logs l JOIN users u ON u.id = l.user_id
                           WHERE l.intent = 'unknown' ORDER BY l.created_at DESC LIMIT 5")->fetchAll();

$demand = $pdo->query("SELECT s.name, SUM(us.type='offer') teachers, SUM(us.type='want') learners
                       FROM skills s JOIN user_skills us ON us.skill_id = s.id
                       GROUP BY s.id ORDER BY learners DESC, teachers DESC LIMIT 8")->fetchAll();
$maxVal = 1;
foreach ($demand as $d) $maxVal = max($maxVal, (int)$d['teachers'], (int)$d['learners']);

$byStatus = $pdo->query("SELECT status, COUNT(*) c FROM exchange_requests GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$statusOrder = ['completed' => 'var(--success)', 'accepted' => 'var(--teach)', 'pending' => 'var(--learn)', 'rejected' => 'var(--danger)', 'cancelled' => 'var(--muted)'];
$totalEx = max(1, array_sum($byStatus));
$stops = []; $acc = 0;
foreach ($statusOrder as $s => $col) {
    $v = (int)($byStatus[$s] ?? 0);
    if (!$v) continue;
    $from = $acc; $acc += $v / $totalEx * 100;
    $stops[] = "$col {$from}% {$acc}%";
}

$recent = $pdo->query("SELECT name, email, department, avatar, created_at FROM users WHERE role='student' ORDER BY created_at DESC, id DESC LIMIT 5")->fetchAll();

$pageTitle = 'Admin overview';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Platform overview</h1><p class="muted">How SkillX is being used right now.</p></div></div>

<div class="kpis">
    <?php foreach ($stats as [$label, $val, $ic]): ?>
        <div class="kpi"><span class="kpi-icon"><?= icon($ic, 18) ?></span><div><p><?= $label ?></p><strong><?= $val ?></strong></div></div>
    <?php endforeach; ?>
</div>

<div class="admin-grid">
    <section class="panel">
        <h2>Skill demand and supply</h2>
        <p class="small muted">Students who want each skill against students who teach it.</p>
        <div class="bars">
            <?php foreach ($demand as $d): ?>
                <div class="bar-row">
                    <span class="bar-label"><?= e($d['name']) ?></span>
                    <div class="bar-track">
                        <span class="b b-learn" style="width:<?= $d['learners'] / $maxVal * 100 ?>%"><?= (int)$d['learners'] ?></span>
                        <span class="b b-teach" style="width:<?= $d['teachers'] / $maxVal * 100 ?>%"><?= (int)$d['teachers'] ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="legend"><span class="lg-learn">Want to learn</span><span class="lg-teach">Teach</span></div>
    </section>

    <section class="panel">
        <h2>Exchanges by status</h2>
        <div class="donut-wrap">
            <div class="donut" style="background: conic-gradient(<?= implode(', ', $stops) ?: 'var(--line) 0 100%' ?>)"><span><strong><?= array_sum($byStatus) ?></strong>total</span></div>
            <ul class="donut-legend">
                <?php foreach ($statusOrder as $s => $col): ?>
                    <li><i style="background:<?= $col ?>"></i><?= ucfirst($s) ?><b><?= (int)($byStatus[$s] ?? 0) ?></b></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>

    <section class="panel">
        <h2>Assistant: what students ask</h2>
        <?php if (!$intents): ?><p class="empty">No questions yet.</p><?php else: ?>
        <ul class="donut-legend mt-sm">
            <?php foreach ($intents as $i): ?><li><i style="background:var(--teach)"></i><?= e(ucfirst(str_replace(['faq_', '_'], ['How-to: ', ' '], $i['intent']))) ?><b><?= $i['c'] ?></b></li><?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>
    <section class="panel">
        <h2>Questions the assistant could not answer</h2>
        <p class="small muted">Use these to add new answers to includes/knowledge.php.</p>
        <?php if (!$unanswered): ?><p class="empty">None so far.</p><?php endif; ?>
        <ul class="activity">
            <?php foreach ($unanswered as $q): ?><li><span class="act-icon"><?= icon('bot', 16) ?></span><span class="grow">"<?= e($q['question']) ?>" <small class="muted">from <?= e($q['name']) ?></small></span><time><?= time_ago($q['created_at']) ?></time></li><?php endforeach; ?>
        </ul>
    </section>

    <section class="panel span-2">
        <div class="panel-head"><h2>Newest students</h2><a href="<?= base_url('admin/users.php') ?>">All students</a></div>
        <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Student</th><th>Department</th><th class="right">Joined</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $r): ?>
                <tr><td><div class="cell-user"><?= avatar($r['name'], 'sm', $r['avatar']) ?><div><strong><?= e($r['name']) ?></strong><small class="muted"><?= e($r['email']) ?></small></div></div></td>
                    <td><?= e($r['department']) ?></td><td class="right muted"><?= time_ago($r['created_at']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
