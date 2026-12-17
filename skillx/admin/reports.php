<?php
require_once __DIR__ . '/../includes/functions.php';
$me = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $st = $pdo->prepare('SELECT * FROM reports WHERE id = ?');
    $st->execute([$id]);
    if ($rep = $st->fetch()) {
        switch ($_POST['action'] ?? '') {
            case 'resolve':
                $pdo->prepare("UPDATE reports SET status='resolved' WHERE id=?")->execute([$id]);
                notify((int)$rep['reporter_id'], 'system', 'Thanks for your report. An admin has dealt with it.', 'dashboard.php');
                flash('success', 'Report marked as resolved.'); break;
            case 'block':
                $pdo->prepare("UPDATE users SET status='blocked' WHERE id=? AND role='student'")->execute([$rep['reported_id']]);
                $pdo->prepare("UPDATE reports SET status='resolved' WHERE id=?")->execute([$id]);
                notify((int)$rep['reporter_id'], 'system', 'Thanks for your report. The account has been blocked.', 'dashboard.php');
                flash('success', 'Student blocked and report resolved.'); break;
            case 'dismiss':
                $pdo->prepare("UPDATE reports SET status='dismissed' WHERE id=?")->execute([$id]);
                flash('success', 'Report dismissed.'); break;
        }
    }
    redirect('admin/reports.php');
}

$show = ($_GET['show'] ?? 'open') === 'all' ? 'all' : 'open';
$rows = $pdo->query("SELECT rp.*, a.name reporter, b.name reported, b.status reported_status, b.avatar reported_avatar,
                       (SELECT COUNT(*) FROM reports x WHERE x.reported_id = rp.reported_id) times
                     FROM reports rp JOIN users a ON a.id = rp.reporter_id JOIN users b ON b.id = rp.reported_id
                     " . ($show === 'open' ? "WHERE rp.status = 'open'" : '') . " ORDER BY rp.created_at DESC")->fetchAll();

$pageTitle = 'Reports';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Reports</h1><p class="muted">Students flag no-shows and misuse here. Reporters stay anonymous to the student they report.</p></div></div>
<nav class="tabs" aria-label="Reports"><a href="?show=open" <?= $show === 'open' ? 'aria-current="page"' : '' ?>>Open</a><a href="?show=all" <?= $show === 'all' ? 'aria-current="page"' : '' ?>>All</a></nav>

<?php if (!$rows): ?><div class="panel empty-state"><?= icon('shield', 28) ?><h2>No open reports</h2><p>Nothing needs your attention.</p></div><?php endif; ?>
<div class="request-list">
<?php foreach ($rows as $r): ?>
    <article class="request">
        <header class="request-head">
            <?= avatar($r['reported'], '', $r['reported_avatar']) ?>
            <div class="grow">
                <strong><?= e($r['reported']) ?></strong> <?= $r['reported_status'] === 'blocked' ? status_badge('blocked') : '' ?>
                <small class="muted">Reported by <?= e($r['reporter']) ?> <?= time_ago($r['created_at']) ?>. Reported <?= $r['times'] ?> time<?= $r['times'] > 1 ? 's' : '' ?> in total.</small>
            </div>
            <span class="badge badge-pending"><?= e($r['reason']) ?></span>
        </header>
        <?php if ($r['details']): ?><blockquote><?= nl2br(e($r['details'])) ?></blockquote><?php endif; ?>
        <div class="request-actions">
            <?php if ($r['status'] === 'open'): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
                <button name="action" value="block" class="btn btn-danger btn-sm" data-confirm-btn="Block <?= e($r['reported']) ?>?"><?= icon('ban', 15) ?>Block student</button>
                <button name="action" value="resolve" class="btn btn-ghost btn-sm"><?= icon('check', 15) ?>Mark resolved</button>
                <button name="action" value="dismiss" class="btn btn-ghost btn-sm">Dismiss</button>
            </form>
            <?php else: ?><?= status_badge($r['status']) ?><?php endif; ?>
        </div>
    </article>
<?php endforeach; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
