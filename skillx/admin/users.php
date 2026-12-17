<?php
require_once __DIR__ . '/../includes/functions.php';
$me = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    switch ($_POST['action'] ?? '') {
        case 'block':
            $pdo->prepare("UPDATE users SET status='blocked' WHERE id=? AND role='student'")->execute([$id]);
            flash('success', 'Student blocked. They are signed out on their next request.'); break;
        case 'unblock':
            $pdo->prepare("UPDATE users SET status='active' WHERE id=? AND role='student'")->execute([$id]);
            notify($id, 'system', 'Your SkillX account has been restored.', 'dashboard.php');
            flash('success', 'Student unblocked.'); break;
        case 'delete':
            $st = $pdo->prepare("SELECT avatar FROM users WHERE id=? AND role='student'");
            $st->execute([$id]);
            if ($a = $st->fetchColumn()) @unlink(__DIR__ . '/../uploads/avatars/' . basename($a));
            $pdo->prepare("DELETE FROM users WHERE id=? AND role='student'")->execute([$id]);
            flash('success', 'Student and all their data deleted.'); break;
    }
    redirect('admin/users.php' . (!empty($_POST['q']) ? '?q=' . urlencode($_POST['q']) : ''));
}

$q = trim($_GET['q'] ?? '');
$status = in_array($_GET['status'] ?? '', ['active', 'blocked']) ? $_GET['status'] : '';
$sql = "SELECT u.*,
          (SELECT COUNT(*) FROM user_skills WHERE user_id = u.id) skill_count,
          (SELECT COUNT(*) FROM exchange_requests WHERE sender_id = u.id OR receiver_id = u.id) swap_count,
          (SELECT COUNT(*) FROM reports WHERE reported_id = u.id) report_count,
          (SELECT ROUND(AVG(rating),1) FROM reviews WHERE reviewee_id = u.id) avg_rating
        FROM users u WHERE u.role = 'student'";
$params = [];
if ($q !== '') { $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR u.department LIKE ?)"; array_push($params, "%$q%", "%$q%", "%$q%"); }
if ($status)  { $sql .= " AND u.status = ?"; $params[] = $status; }
$st = $pdo->prepare($sql . ' ORDER BY u.created_at DESC, u.id DESC');
$st->execute($params);
$users = $st->fetchAll();

$pageTitle = 'Students';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h1>Students</h1><p class="muted"><?= count($users) ?> shown</p></div>
    <form method="get" class="search-inline">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Name, email or department" aria-label="Search students">
        <select name="status" aria-label="Status"><option value="">Any status</option><option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option><option value="blocked" <?= $status === 'blocked' ? 'selected' : '' ?>>Blocked</option></select>
        <button class="btn btn-ghost">Search</button>
    </form>
</div>
<section class="panel table-wrap">
    <table class="table">
        <thead><tr><th>Student</th><th>Department</th><th>Skills</th><th>Swaps</th><th>Rating</th><th>Reports</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><div class="cell-user"><?= avatar($u['name'], 'sm', $u['avatar']) ?><div><strong><?= e($u['name']) ?></strong><small class="muted"><?= e($u['email']) ?></small></div></div></td>
                <td><?= e($u['department']) ?><?= $u['year'] ? ', yr ' . (int)$u['year'] : '' ?></td>
                <td><?= $u['skill_count'] ?></td>
                <td><?= $u['swap_count'] ?></td>
                <td><?= $u['avg_rating'] ?: '<span class="muted">None</span>' ?></td>
                <td><?= $u['report_count'] ? '<span class="badge badge-rejected">' . $u['report_count'] . '</span>' : '0' ?></td>
                <td><?= status_badge($u['status']) ?></td>
                <td class="right nowrap">
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>"><input type="hidden" name="q" value="<?= e($q) ?>">
                        <?php if ($u['status'] === 'active'): ?>
                            <button name="action" value="block" class="btn btn-ghost btn-sm" data-confirm-btn="Block <?= e($u['name']) ?>? They will be signed out."><?= icon('ban', 15) ?>Block</button>
                        <?php else: ?>
                            <button name="action" value="unblock" class="btn btn-ghost btn-sm">Unblock</button>
                        <?php endif; ?>
                        <button name="action" value="delete" class="btn btn-danger btn-sm" data-confirm-btn="Delete <?= e($u['name']) ?> and everything they posted? This cannot be undone."><?= icon('trash-2', 15) ?>Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$users): ?><tr><td colspan="8" class="empty">No students match that search.</td></tr><?php endif; ?>
        </tbody>
    </table>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
