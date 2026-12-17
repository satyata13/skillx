<?php
/**
 * AI Session Planner: a session-by-session teaching plan for an active swap.
 * Built-in planner by default; uses Gemini when an API key is configured.
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/ai.php';
$me = require_student();
$uid = (int)$me['id'];
$reqId = (int)($_GET['request'] ?? $_POST['request'] ?? 0);

$st = $pdo->prepare("SELECT r.*, su.name sender_name, ru.name receiver_name, COALESCE(so.name, 'Credits') offer_name, sw.name want_name
                     FROM exchange_requests r
                     JOIN users su ON su.id = r.sender_id JOIN users ru ON ru.id = r.receiver_id
                     LEFT JOIN skills so ON so.id = r.offer_skill_id JOIN skills sw ON sw.id = r.want_skill_id
                     WHERE r.id = ? AND (r.sender_id = ? OR r.receiver_id = ?) AND r.status IN ('accepted','completed')");
$st->execute([$reqId, $uid, $uid]);
$req = $st->fetch();
if (!$req) { flash('error', 'Plans are available for accepted swaps only.'); redirect('requests.php?tab=active'); }

$iAmSender = (int)$req['sender_id'] === $uid;
$partnerId = $iAmSender ? (int)$req['receiver_id'] : (int)$req['sender_id'];
$partner   = $iAmSender ? $req['receiver_name'] : $req['sender_name'];
// Two directions: what I teach my partner, and what my partner teaches me
$sides = [
    'teach' => ['skill_id' => (int)($iAmSender ? $req['offer_skill_id'] : $req['want_skill_id']), 'skill' => $iAmSender ? $req['offer_name'] : $req['want_name'], 'learner' => $partnerId, 'label' => 'You teach ' . first_name($partner)],
    'learn' => ['skill_id' => (int)($iAmSender ? $req['want_skill_id'] : $req['offer_skill_id']), 'skill' => $iAmSender ? $req['want_name'] : $req['offer_name'], 'learner' => $uid, 'label' => first_name($partner) . ' teaches you'],
];
// A credit lesson goes one way only: drop the side with no skill
$sides = array_filter($sides, fn($side) => $side['skill_id'] > 0);
$firstSide = (string)array_key_first($sides);

/** Learner's level comes from their "want" entry for that skill; default Beginner */
$levelFor = function (int $learner, int $skillId) use ($pdo): string {
    $s = $pdo->prepare("SELECT level FROM user_skills WHERE user_id = ? AND skill_id = ? AND type = 'want'");
    $s->execute([$learner, $skillId]);
    return $s->fetchColumn() ?: 'Beginner';
};

$build = function (array $side) use ($pdo, $reqId, $levelFor): void {
    $level = $levelFor($side['learner'], $side['skill_id']);
    $plan = generate_plan_ai($side['skill'], $level);
    $source = $plan ? 'gemini' : 'builtin';
    $plan = $plan ?: generate_plan($side['skill'], $level);
    $pdo->prepare('REPLACE INTO session_plans (request_id, skill_id, level, source, plan_json) VALUES (?,?,?,?,?)')
        ->execute([$reqId, $side['skill_id'], $level, $source, json_encode($plan)]);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $which = isset($sides[$_POST['side'] ?? '']) ? $_POST['side'] : $firstSide;
    $build($sides[$which]);
    flash('success', 'Plan regenerated.');
    redirect('planner.php?request=' . $reqId . '&side=' . $which);
}

$plans = [];
foreach ($sides as $k => $side) {
    $s = $pdo->prepare('SELECT * FROM session_plans WHERE request_id = ? AND skill_id = ?');
    $s->execute([$reqId, $side['skill_id']]);
    if (!($row = $s->fetch())) { $build($side); $s->execute([$reqId, $side['skill_id']]); $row = $s->fetch(); }
    $plans[$k] = $row + ['items' => json_decode($row['plan_json'], true) ?: []];
}
$tab = isset($sides[$_GET['side'] ?? '']) ? $_GET['side'] : $firstSide;
$cur = $plans[$tab];

$pageTitle = 'Session planner';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div><h1>Session planner</h1><p class="muted">A ready-to-use plan for your swap with <?= e($partner) ?>, matched to the learner's level.</p></div>
    <div class="head-actions">
        <button class="btn btn-ghost btn-sm" onclick="window.print()"><?= icon('printer', 16) ?>Print</button>
        <a class="btn btn-primary btn-sm" href="<?= base_url('sessions.php?request=' . $reqId) ?>"><?= icon('calendar-plus', 16) ?>Book a session</a>
    </div>
</div>

<nav class="tabs" aria-label="Plan direction">
    <?php foreach ($sides as $k => $side): ?>
        <a href="?request=<?= $reqId ?>&side=<?= $k ?>" <?= $tab === $k ? 'aria-current="page"' : '' ?>><?= e($side['label']) ?>: <?= e($side['skill']) ?></a>
    <?php endforeach; ?>
</nav>

<section class="panel plan-head">
    <?= ticket($sides[$tab]['skill'], count($cur['items']) . ' sessions', $tab === 'teach' ? 'Teaching' : 'Learning', 'Plan length', 'ticket-sm') ?>
    <dl class="plan-meta">
        <div><dt>Learner level</dt><dd><?= e($cur['level']) ?></dd></div>
        <div><dt>Made by</dt><dd><?= $cur['source'] === 'gemini' ? 'Gemini AI' : 'SkillX built-in planner' ?></dd></div>
        <div><dt>Updated</dt><dd><?= time_ago($cur['created_at']) ?></dd></div>
    </dl>
    <form method="post" class="no-print">
        <?= csrf_field() ?><input type="hidden" name="request" value="<?= $reqId ?>"><input type="hidden" name="side" value="<?= $tab ?>">
        <button class="btn btn-ghost btn-sm"><?= icon('refresh-cw', 16) ?>Regenerate</button>
    </form>
</section>

<ol class="plan">
    <?php foreach ($cur['items'] as $p): ?>
    <li class="plan-item">
        <div class="plan-num"><?= (int)$p['session'] ?></div>
        <div class="plan-body">
            <h2><?= e($p['title']) ?></h2>
            <div class="plan-grid">
                <div><h3>Topics</h3><ul><?php foreach ((array)$p['topics'] as $t) echo '<li>' . e($t) . '</li>'; ?></ul></div>
                <div><h3>By the end, the learner</h3><ul><?php foreach ((array)$p['goals'] as $g) echo '<li>' . e($g) . '</li>'; ?></ul></div>
                <div><h3>In the session</h3><p><?= e($p['activity']) ?></p></div>
                <div><h3>Before next time</h3><p><?= e($p['homework']) ?></p></div>
            </div>
        </div>
    </li>
    <?php endforeach; ?>
</ol>
<?php include __DIR__ . '/includes/footer.php'; ?>
