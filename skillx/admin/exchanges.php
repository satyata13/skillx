<?php
require_once __DIR__ . '/../includes/functions.php';
$me = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare('DELETE FROM exchange_requests WHERE id = ?')->execute([(int)$_POST['id']]);
        flash('success', 'Exchange removed.');
    }
    redirect('admin/exchanges.php');
}

$status = in_array($_GET['status'] ?? '', ['pending', 'accepted', 'completed', 'rejected', 'cancelled']) ? $_GET['status'] : '';
$sql = "SELECT r.*, su.name sender, ru.name receiver, COALESCE(so.name, 'Credits') offer_skill, sw.name want_skill,
               (SELECT COUNT(*) FROM sessions WHERE request_id = r.id) sessions
        FROM exchange_requests r
        JOIN users su ON su.id = r.sender_id JOIN users ru ON ru.id = r.receiver_id
        LEFT JOIN skills so ON so.id = r.offer_skill_id JOIN skills sw ON sw.id = r.want_skill_id";
$params = [];
if ($status) { $sql .= ' WHERE r.status = ?'; $params[] = $status; }
$st = $pdo->prepare($sql . ' ORDER BY r.created_at DESC');
$st->execute($params);
$rows = $st->fetchAll();

$pageTitle = 'Exchanges';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Exchanges</h1><p class="muted">Every swap request on the platform.</p></div>
    <button class="btn btn-ghost" data-export-table="exchanges-table"><?= icon('download', 17) ?>Export CSV</button>
</div>
<nav class="tabs" aria-label="Status">
    <a href="?" <?= $status === '' ? 'aria-current="page"' : '' ?>>All</a>
    <?php foreach (['pending', 'accepted', 'completed', 'rejected', 'cancelled'] as $s): ?>
        <a href="?status=<?= $s ?>" <?= $status === $s ? 'aria-current="page"' : '' ?>><?= ucfirst($s) ?></a>
    <?php endforeach; ?>
</nav>
<section class="panel table-wrap">
    <table class="table" id="exchanges-table">
        <thead><tr><th>ID</th><th>Sender</th><th>Teaches</th><th>Receiver</th><th>Teaches</th><th>Sessions</th><th>Status</th><th>Created</th><th><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td class="muted"><?= $r['id'] ?></td>
                <td><?= e($r['sender']) ?></td>
                <td><span class="chip chip-teach"><?= e($r['offer_skill']) ?></span></td>
                <td><?= e($r['receiver']) ?></td>
                <td><span class="chip chip-learn"><?= e($r['want_skill']) ?></span></td>
                <td><?= $r['sessions'] ?></td>
                <td><?= status_badge($r['status']) ?></td>
                <td class="muted nowrap"><?= date('j M Y', strtotime($r['created_at'])) ?></td>
                <td class="right"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                    <button class="icon-btn danger" data-confirm-btn="Remove exchange <?= $r['id'] ?> and its sessions?" aria-label="Remove exchange <?= $r['id'] ?>"><?= icon('trash-2', 16) ?></button></form></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="9" class="empty">No exchanges with that status.</td></tr><?php endif; ?>
        </tbody>
    </table>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
