<?php
/**
 * Admin: credit economy overview, reward redemptions to approve, and manual adjustments.
 */
require_once __DIR__ . '/../includes/functions.php';
$me = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if (in_array($action, ['approve', 'reject'], true)) {
        $ok = decide_redemption((int)($_POST['id'] ?? 0), $action === 'approve', trim($_POST['note'] ?? ''));
        flash($ok ? 'success' : 'error', $ok ? ($action === 'approve' ? 'Reward approved.' : 'Reward rejected and credits returned.') : 'That request was already handled.');
    } elseif ($action === 'adjust') {
        $uid = (int)($_POST['user_id'] ?? 0);
        $amount = (int)($_POST['amount'] ?? 0);
        $reason = trim($_POST['reason'] ?? '');
        $isStudent = $pdo->prepare("SELECT name FROM users WHERE id = ? AND role = 'student'");
        $isStudent->execute([$uid]);
        $name = $isStudent->fetchColumn();
        if (!$name || $amount === 0 || abs($amount) > 500 || $reason === '') {
            flash('error', 'Choose a student, an amount between -500 and 500 (not 0), and a reason.');
        } elseif (!credit_tx(fn() => credit_move($uid, $amount, 'admin', 'Admin: ' . $reason))) {
            flash('error', "$name does not have enough credits to remove $amount.");
        } else {
            notify($uid, 'credits', ($amount > 0 ? "You received $amount credits" : abs($amount) . ' credits were removed') . ": $reason", 'credits.php');
            flash('success', ($amount > 0 ? "Gave $amount credits to " : 'Removed ' . abs($amount) . ' credits from ') . $name . '.');
        }
    }
    redirect('admin/credits.php');
}

$kpi = $pdo->query("SELECT
    (SELECT COALESCE(SUM(credits),0) FROM users WHERE role='student') balance,
    (SELECT COALESCE(SUM(credits),0) FROM sessions WHERE credit_status='held') held,
    (SELECT COALESCE(SUM(amount),0) FROM credit_transactions WHERE type='earn') earned,
    (SELECT COUNT(*) FROM exchange_requests WHERE kind='credit') lessons,
    (SELECT COUNT(*) FROM redemptions WHERE status='pending') pending")->fetch();
$pending = $pdo->query("SELECT rd.*, u.name, u.credits FROM redemptions rd JOIN users u ON u.id = rd.user_id WHERE rd.status = 'pending' ORDER BY rd.created_at")->fetchAll();
$recent = $pdo->query("SELECT t.*, u.name FROM credit_transactions t JOIN users u ON u.id = t.user_id ORDER BY t.created_at DESC, t.id DESC LIMIT 25")->fetchAll();
$top = $pdo->query("SELECT u.name, SUM(t.amount) earned FROM credit_transactions t JOIN users u ON u.id = t.user_id WHERE t.type = 'earn' GROUP BY u.id ORDER BY earned DESC LIMIT 5")->fetchAll();
$students = $pdo->query("SELECT id, name, credits FROM users WHERE role = 'student' ORDER BY name")->fetchAll();

$pageTitle = 'Credits';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Credits</h1><p class="muted">Credit lessons, reward requests and manual adjustments. <?= CREDIT_RATE_PER_HOUR ?> credits per hour, <?= CREDIT_WELCOME ?> on sign-up.</p></div></div>

<div class="kpis">
    <div class="kpi"><span class="kpi-icon"><?= icon('wallet', 18) ?></span><div><p>Credits with students</p><strong><?= (int)$kpi['balance'] ?></strong></div></div>
    <div class="kpi"><span class="kpi-icon"><?= icon('clock', 18) ?></span><div><p>Held for lessons</p><strong><?= (int)$kpi['held'] ?></strong></div></div>
    <div class="kpi"><span class="kpi-icon"><?= icon('hand-coins', 18) ?></span><div><p>Earned by tutors</p><strong><?= (int)$kpi['earned'] ?></strong></div></div>
    <div class="kpi"><span class="kpi-icon"><?= icon('coins', 18) ?></span><div><p>Credit lessons</p><strong><?= (int)$kpi['lessons'] ?></strong></div></div>
    <div class="kpi"><span class="kpi-icon"><?= icon('gift', 18) ?></span><div><p>Rewards to review</p><strong><?= (int)$kpi['pending'] ?></strong></div></div>
</div>

<section class="panel table-wrap">
    <h2>Reward requests</h2>
    <?php if (!$pending): ?><p class="empty">No rewards waiting for approval.</p><?php else: ?>
    <table class="table">
        <thead><tr><th>Student</th><th>Reward</th><th class="right">Cost</th><th>Requested</th><th><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
        <?php foreach ($pending as $r): ?>
            <tr>
                <td><?= e($r['name']) ?></td>
                <td><?= e(CREDIT_REWARDS[$r['reward']][0] ?? $r['reward']) ?></td>
                <td class="right"><?= (int)$r['cost'] ?></td>
                <td class="muted nowrap"><?= time_ago($r['created_at']) ?></td>
                <td class="right"><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
                    <input type="text" name="note" placeholder="Note to student (optional)" maxlength="255" aria-label="Note to <?= e($r['name']) ?>">
                    <button name="action" value="approve" class="btn btn-primary btn-sm">Approve</button>
                    <button name="action" value="reject" class="btn btn-ghost btn-sm">Reject and refund</button></form></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>

<div class="grid-2 gap">
    <section class="panel">
        <h2>Give or remove credits</h2>
        <form method="post" data-validate><?= csrf_field() ?><input type="hidden" name="action" value="adjust">
            <label>Student<select name="user_id" required><option value="">Choose a student</option>
                <?php foreach ($students as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?> (<?= (int)$s['credits'] ?> credits)</option><?php endforeach; ?></select></label>
            <label>Amount <span class="muted small">use a minus sign to remove</span><input type="number" name="amount" min="-500" max="500" step="1" required placeholder="e.g. 20 or -10"></label>
            <label>Reason<input type="text" name="reason" maxlength="200" required placeholder="e.g. Hackathon volunteer bonus"></label>
            <button class="btn btn-primary"><?= icon('coins', 17) ?>Apply</button>
        </form>
    </section>
    <section class="panel">
        <h2>Top tutors by credits earned</h2>
        <?php if (!$top): ?><p class="empty">No credits earned yet.</p><?php endif; ?>
        <ol class="plain-list">
            <?php foreach ($top as $t): ?><li><strong><?= e($t['name']) ?></strong> · <?= (int)$t['earned'] ?> credits</li><?php endforeach; ?>
        </ol>
    </section>
</div>

<section class="panel table-wrap">
    <h2>Recent credit activity</h2>
    <table class="table" id="credit-table">
        <thead><tr><th>When</th><th>Student</th><th>Type</th><th>Details</th><th class="right">Credits</th></tr></thead>
        <tbody>
        <?php foreach ($recent as $t): ?>
            <tr>
                <td class="nowrap muted"><?= date('j M, g:i A', strtotime($t['created_at'])) ?></td>
                <td><?= e($t['name']) ?></td>
                <td><span class="tx tx-<?= e($t['type']) ?>"><?= e($t['type']) ?></span></td>
                <td><?= e($t['note']) ?></td>
                <td class="right <?= $t['amount'] >= 0 ? 'plus' : 'minus' ?>"><?= $t['amount'] > 0 ? '+' : '' ?><?= (int)$t['amount'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
