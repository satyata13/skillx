<?php
/**
 * Credits: balance, how credits work, rewards to redeem, and the full ledger.
 */
require_once __DIR__ . '/includes/functions.php';
$me = require_student();
$uid = (int)$me['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (($_POST['action'] ?? '') === 'redeem') {
        $reward = (string)($_POST['reward'] ?? '');
        $err = redeem_reward($uid, $reward);
        if ($err) flash('error', $err);
        else {
            flash('success', 'Reward requested: ' . CREDIT_REWARDS[$reward][0] . '. The admin will confirm it soon.');
            $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($admins as $a) notify((int)$a, 'credits', $me['name'] . ' redeemed ' . CREDIT_REWARDS[$reward][1] . ' credits for ' . CREDIT_REWARDS[$reward][0], 'admin/credits.php');
        }
    }
    redirect('credits.php');
}

$sum = credit_summary($uid);
$st = $pdo->prepare('SELECT * FROM credit_transactions WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 50');
$st->execute([$uid]);
$ledger = $st->fetchAll();
$st = $pdo->prepare('SELECT * FROM redemptions WHERE user_id = ? ORDER BY created_at DESC');
$st->execute([$uid]);
$mine = $st->fetchAll();

$typeLabel = ['welcome' => 'Welcome', 'hold' => 'Lesson booked', 'earn' => 'Taught', 'refund' => 'Refund',
              'redeem' => 'Redeemed', 'redeem_refund' => 'Returned', 'admin' => 'Admin'];
$pageTitle = 'Credits';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div><h1>Credits</h1><p class="muted">Learn without a swap by paying in credits. Teach to earn them back, then spend them or redeem them for rewards.</p></div>
    <a class="btn btn-primary" href="<?= base_url('browse.php') ?>"><?= icon('search', 17) ?>Find a tutor</a></div>

<div class="credit-stats">
    <div class="credit-stat main"><small>Available</small><b><?= $sum['balance'] ?></b><span>credits to spend</span></div>
    <div class="credit-stat"><small>Held</small><b><?= $sum['held'] ?></b><span>for lessons you booked</span></div>
    <div class="credit-stat"><small>Earned</small><b><?= $sum['earned'] ?></b><span>from teaching</span></div>
    <div class="credit-stat"><small>Redeemable</small><b><?= $sum['redeemable'] ?></b><span>earned credits you can redeem</span></div>
</div>

<section class="panel how-credits">
    <h2>How credits work</h2>
    <ol class="steps">
        <li><?= icon('gift', 18) ?><div><strong>Start with <?= CREDIT_WELCOME ?></strong><span>Every new student gets <?= CREDIT_WELCOME ?> welcome credits.</span></div></li>
        <li><?= icon('coins', 18) ?><div><strong>Pay <?= CREDIT_RATE_PER_HOUR ?> an hour</strong><span>Ask any tutor for a lesson with “Learn with credits”. No skill needed in return.</span></div></li>
        <li><?= icon('wallet', 18) ?><div><strong>Have it before you book</strong><span>A lesson can only be booked if the learner already has its full cost. It is held until the lesson.</span></div></li>
        <li><?= icon('hand-coins', 18) ?><div><strong>Tutor is paid at check-in</strong><span>When the lesson is confirmed with the check-in code, the tutor gets the credits. Cancelled lessons are refunded.</span></div></li>
    </ol>
</section>

<section class="panel">
    <div class="panel-head"><h2>Redeem rewards</h2><span class="small muted">Only credits earned by teaching can be redeemed. You have <?= $sum['redeemable'] ?>.</span></div>
    <div class="reward-grid">
        <?php foreach (CREDIT_REWARDS as $key => [$name, $cost, $desc]): $can = $sum['redeemable'] >= $cost; ?>
            <div class="reward <?= $can ? '' : 'locked' ?>">
                <div class="reward-cost"><?= icon('coins', 15) ?><?= $cost ?></div>
                <strong><?= e($name) ?></strong>
                <p class="small muted"><?= e($desc) ?></p>
                <form method="post" data-confirm="Redeem <?= $cost ?> credits for <?= e($name) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="redeem"><input type="hidden" name="reward" value="<?= e($key) ?>">
                    <button class="btn btn-sm <?= $can ? 'btn-primary' : 'btn-ghost' ?>" <?= $can ? '' : 'disabled' ?>><?= $can ? 'Redeem' : 'Need ' . ($cost - $sum['redeemable']) . ' more' ?></button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if ($mine): ?>
        <h3 class="sub">Your rewards</h3>
        <ul class="plain-list">
            <?php foreach ($mine as $r): ?>
                <li><strong><?= e(CREDIT_REWARDS[$r['reward']][0] ?? $r['reward']) ?></strong> · <?= (int)$r['cost'] ?> credits · <?= time_ago($r['created_at']) ?>
                    <?= status_badge($r['status'] === 'approved' ? 'completed' : ($r['status'] === 'rejected' ? 'rejected' : 'pending')) ?>
                    <?php if ($r['admin_note']): ?><br><small class="muted"><?= e($r['admin_note']) ?></small><?php endif; ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section class="panel table-wrap">
    <h2>History</h2>
    <?php if (!$ledger): ?><p class="empty">No credit activity yet.</p><?php else: ?>
    <table class="table">
        <thead><tr><th>When</th><th>What</th><th>Details</th><th class="right">Credits</th><th class="right">Balance</th></tr></thead>
        <tbody>
        <?php foreach ($ledger as $t): ?>
            <tr>
                <td class="nowrap muted"><?= date('j M Y, g:i A', strtotime($t['created_at'])) ?></td>
                <td><span class="tx tx-<?= e($t['type']) ?>"><?= e($typeLabel[$t['type']] ?? $t['type']) ?></span></td>
                <td><?= e($t['note']) ?></td>
                <td class="right nowrap <?= $t['amount'] >= 0 ? 'plus' : 'minus' ?>"><?= $t['amount'] > 0 ? '+' : '' ?><?= (int)$t['amount'] ?></td>
                <td class="right"><?= (int)$t['balance_after'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
