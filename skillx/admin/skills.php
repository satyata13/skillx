<?php
require_once __DIR__ . '/../includes/functions.php';
$me = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        switch ($_POST['action'] ?? '') {
            case 'add_category':
                $n = trim($_POST['name'] ?? '');
                if ($n !== '') { $pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$n]); flash('success', 'Category added.'); }
                break;
            case 'delete_category':
                $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([(int)$_POST['id']]);
                flash('success', 'Category and its skills deleted.'); break;
            case 'add_skill':
                $n = trim($_POST['name'] ?? '');
                if ($n !== '') { $pdo->prepare('INSERT INTO skills (name, category_id) VALUES (?, ?)')->execute([$n, (int)$_POST['category_id']]); flash('success', 'Skill added.'); }
                break;
            case 'rename_skill':
                $pdo->prepare('UPDATE skills SET name = ?, category_id = ? WHERE id = ?')->execute([trim($_POST['name']), (int)$_POST['category_id'], (int)$_POST['id']]);
                flash('success', 'Skill saved.'); break;
            case 'delete_skill':
                $pdo->prepare('DELETE FROM skills WHERE id = ?')->execute([(int)$_POST['id']]);
                flash('success', 'Skill deleted.'); break;
        }
    } catch (PDOException $e) {
        flash('error', $e->getCode() == 23000 ? 'That name is already in the catalog.' : 'The change could not be saved.');
    }
    redirect('admin/skills.php');
}

$cats = $pdo->query('SELECT c.*, COUNT(s.id) n FROM categories c LEFT JOIN skills s ON s.category_id = c.id GROUP BY c.id ORDER BY c.name')->fetchAll();
$skills = $pdo->query("SELECT s.*, c.name category,
                         (SELECT COUNT(*) FROM user_skills WHERE skill_id = s.id AND type='offer') teachers,
                         (SELECT COUNT(*) FROM user_skills WHERE skill_id = s.id AND type='want') learners
                       FROM skills s JOIN categories c ON c.id = s.category_id ORDER BY c.name, s.name")->fetchAll();

$pageTitle = 'Skill catalog';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Skill catalog</h1><p class="muted"><?= count($skills) ?> skills in <?= count($cats) ?> categories</p></div></div>

<div class="sessions-layout">
    <div class="stack">
        <section class="panel">
            <h2>Add a skill</h2>
            <form method="post" data-validate><?= csrf_field() ?><input type="hidden" name="action" value="add_skill">
                <label>Skill name<input type="text" name="name" required maxlength="100"></label>
                <label>Category<select name="category_id"><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
                <button class="btn btn-primary btn-block"><?= icon('plus', 17) ?>Add skill</button>
            </form>
        </section>
        <section class="panel">
            <h2>Categories</h2>
            <form method="post" class="search-inline" data-validate><?= csrf_field() ?><input type="hidden" name="action" value="add_category">
                <input type="text" name="name" placeholder="New category" required maxlength="80" aria-label="New category"><button class="btn btn-ghost">Add</button>
            </form>
            <ul class="skill-rows">
                <?php foreach ($cats as $c): ?>
                    <li><div class="grow"><strong><?= e($c['name']) ?></strong><small><?= $c['n'] ?> skills</small></div>
                        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete_category"><input type="hidden" name="id" value="<?= $c['id'] ?>">
                            <button class="icon-btn danger" data-confirm-btn="Delete '<?= e($c['name']) ?>' and every skill in it?" aria-label="Delete <?= e($c['name']) ?>"><?= icon('trash-2', 16) ?></button></form></li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>

    <section class="panel table-wrap">
        <h2>All skills</h2>
        <table class="table">
            <thead><tr><th>Skill and category</th><th>Teach</th><th>Learn</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
            <?php foreach ($skills as $s): ?>
                <tr>
                    <td>
                        <form method="post" class="inline-edit"><?= csrf_field() ?><input type="hidden" name="action" value="rename_skill"><input type="hidden" name="id" value="<?= $s['id'] ?>">
                            <input type="text" name="name" value="<?= e($s['name']) ?>" required aria-label="Skill name">
                            <select name="category_id" aria-label="Category"><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $c['id'] == $s['category_id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
                            <button class="btn btn-ghost btn-sm">Save</button>
                        </form>
                    </td>
                    <td><?= $s['teachers'] ?></td>
                    <td><?= $s['learners'] ?></td>
                    <td class="right"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete_skill"><input type="hidden" name="id" value="<?= $s['id'] ?>">
                        <button class="icon-btn danger" data-confirm-btn="Delete '<?= e($s['name']) ?>'? Students will lose it from their profiles." aria-label="Delete <?= e($s['name']) ?>"><?= icon('trash-2', 16) ?></button></form></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
