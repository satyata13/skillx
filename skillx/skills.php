<?php
require_once __DIR__ . '/includes/functions.php';
$me = require_student();
$uid = (int)$me['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $skillId = $_POST['skill_id'] ?? '';
        $type    = ($_POST['type'] ?? '') === 'want' ? 'want' : 'offer';
        $level   = in_array($_POST['level'] ?? '', LEVELS) ? $_POST['level'] : 'Beginner';
        $newName = trim($_POST['new_skill'] ?? '');

        // A skill that is not in the catalog yet gets added to it
        if ($skillId === 'new' && $newName !== '') {
            $st = $pdo->prepare('SELECT id FROM skills WHERE name = ?');
            $st->execute([$newName]);
            $skillId = (int)$st->fetchColumn();
            if (!$skillId) {
                $pdo->prepare('INSERT INTO skills (name, category_id) VALUES (?, ?)')->execute([mb_substr($newName, 0, 100), (int)($_POST['category_id'] ?? 0)]);
                $skillId = (int)$pdo->lastInsertId();
            }
        }
        $skillId = (int)$skillId;

        if ($skillId) {
            $opp = $type === 'offer' ? 'want' : 'offer';
            $st = $pdo->prepare('SELECT 1 FROM user_skills WHERE user_id=? AND skill_id=? AND type=?');
            $st->execute([$uid, $skillId, $opp]);
            if ($st->fetch()) {
                flash('error', 'You already listed that skill as one you ' . ($opp === 'offer' ? 'teach' : 'want to learn') . '. Remove it there first.');
            } else {
                $st = $pdo->prepare('INSERT IGNORE INTO user_skills (user_id, skill_id, type, level) VALUES (?,?,?,?)');
                $st->execute([$uid, $skillId, $type, $level]);
                flash($st->rowCount() ? 'success' : 'info', $st->rowCount() ? 'Skill added.' : 'That skill is already on your list.');
            }
        } else {
            flash('error', 'Choose a skill from the list, or type a new one.');
        }
    } elseif ($action === 'remove') {
        $pdo->prepare('DELETE FROM user_skills WHERE id = ? AND user_id = ?')->execute([(int)$_POST['id'], $uid]);
        flash('success', 'Skill removed.');
    } elseif ($action === 'level') {
        $level = in_array($_POST['level'] ?? '', LEVELS) ? $_POST['level'] : 'Beginner';
        $pdo->prepare('UPDATE user_skills SET level = ? WHERE id = ? AND user_id = ?')->execute([$level, (int)$_POST['id'], $uid]);
        flash('success', 'Level updated.');
    }
    redirect('skills.php');
}

$st = $pdo->prepare("SELECT us.*, s.name, c.name category,
                       (SELECT COUNT(*) FROM user_skills o WHERE o.skill_id = us.skill_id AND o.user_id <> us.user_id
                          AND o.type = IF(us.type = 'offer', 'want', 'offer')) AS demand
                     FROM user_skills us
                     JOIN skills s ON s.id = us.skill_id JOIN categories c ON c.id = s.category_id
                     WHERE us.user_id = ? ORDER BY s.name");
$st->execute([$uid]);
$mine = $st->fetchAll();
$skills = all_skills();
$cats = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();

$pageTitle = 'My skills';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div><h1>My skills</h1><p class="muted">What you teach and what you want to learn decide who you get matched with.</p></div>
</div>

<section class="panel">
    <h2>Add a skill</h2>
    <form method="post" class="add-skill" data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <fieldset class="segmented" aria-label="Skill type">
            <label><input type="radio" name="type" value="offer" checked><span class="seg-teach">I can teach</span></label>
            <label><input type="radio" name="type" value="want"><span class="seg-learn">I want to learn</span></label>
        </fieldset>
        <label>Skill
            <select name="skill_id" data-skill-select required>
                <option value="">Choose a skill</option>
                <?php $lastCat = null; foreach ($skills as $s):
                    if ($s['category'] !== $lastCat) { if ($lastCat !== null) echo '</optgroup>'; echo '<optgroup label="' . e($s['category']) . '">'; $lastCat = $s['category']; } ?>
                    <option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option>
                <?php endforeach; if ($lastCat !== null) echo '</optgroup>'; ?>
                <option value="new">My skill is not listed</option>
            </select>
        </label>
        <div class="new-skill" data-new-skill hidden>
            <label>Skill name<input type="text" name="new_skill" maxlength="100"></label>
            <label>Category
                <select name="category_id">
                    <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
                </select>
            </label>
        </div>
        <label>Your level
            <select name="level"><?php foreach (LEVELS as $l) echo "<option>$l</option>"; ?></select>
        </label>
        <button class="btn btn-primary"><?= icon('plus', 18) ?>Add skill</button>
    </form>
</section>

<div class="grid-2 gap">
    <?php foreach (['offer' => ['I can teach', 'teach', 'students want this'], 'want' => ['I want to learn', 'learn', 'students teach this']] as $type => [$title, $tone, $demandLabel]): ?>
    <section class="panel">
        <h2 class="tone-<?= $tone ?>"><?= $title ?></h2>
        <?php $rows = array_filter($mine, fn($m) => $m['type'] === $type); ?>
        <?php if (!$rows): ?>
            <div class="empty-box"><?= icon('graduation-cap', 22) ?><p><?= $type === 'offer' ? 'Add something you are good at. Even one skill gets you matched.' : 'Add something you are curious about.' ?></p></div>
        <?php else: ?>
        <ul class="skill-rows">
            <?php foreach ($rows as $m): ?>
            <li>
                <div class="grow">
                    <strong><?= e($m['name']) ?></strong>
                    <small><?= e($m['category']) ?>, <?= (int)$m['demand'] ?> <?= (int)$m['demand'] === 1 ? str_replace(['students want', 'students teach'], ['student wants', 'student teaches'], $demandLabel) : $demandLabel ?></small>
                </div>
                <form method="post">
                    <?= csrf_field() ?><input type="hidden" name="action" value="level"><input type="hidden" name="id" value="<?= $m['id'] ?>">
                    <select name="level" class="select-sm" data-autosubmit aria-label="Level for <?= e($m['name']) ?>">
                        <?php foreach (LEVELS as $l): ?><option <?= $m['level'] === $l ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
                    </select>
                </form>
                <form method="post" data-confirm="Remove <?= e($m['name']) ?> from your skills?">
                    <?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?= $m['id'] ?>">
                    <button class="icon-btn danger" aria-label="Remove <?= e($m['name']) ?>"><?= icon('trash-2', 17) ?></button>
                </form>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>
    <?php endforeach; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
