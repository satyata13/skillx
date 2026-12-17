<?php
require_once __DIR__ . '/includes/functions.php';
$me = require_student();
$uid = (int)$me['id'];

$search = trim($_GET['q'] ?? '');
$catId  = (int)($_GET['category'] ?? 0);
$level  = in_array($_GET['level'] ?? '', LEVELS) ? $_GET['level'] : '';
$day    = in_array($_GET['day'] ?? '', DAYS) ? $_GET['day'] : '';
$sort   = in_array($_GET['sort'] ?? '', ['rating', 'name', 'newest']) ? $_GET['sort'] : 'rating';
$page   = (int)($_GET['page'] ?? 1);

$where  = "u.role = 'student' AND u.status = 'active' AND u.id <> ?";
$params = [$uid];
if ($search !== '') { $where .= " AND (s.name LIKE ? OR u.name LIKE ? OR u.department LIKE ?)"; array_push($params, "%$search%", "%$search%", "%$search%"); }
if ($catId)         { $where .= " AND s.category_id = ?"; $params[] = $catId; }
if ($level)         { $where .= " AND us.level = ?"; $params[] = $level; }
if ($day)           { $where .= " AND FIND_IN_SET(?, u.availability_days)"; $params[] = $day; }

$from = "FROM users u JOIN user_skills us ON us.user_id = u.id AND us.type = 'offer' JOIN skills s ON s.id = us.skill_id WHERE $where";

$st = $pdo->prepare("SELECT COUNT(DISTINCT u.id) $from");
$st->execute($params);
$total = (int)$st->fetchColumn();
[$offset, $pager] = paginate($total, 9, $page, array_filter(['q' => $search, 'category' => $catId ?: null, 'level' => $level, 'day' => $day, 'sort' => $sort]));

$order = ['rating' => 'avg_rating DESC, reviews DESC, u.name', 'name' => 'u.name', 'newest' => 'u.created_at DESC'][$sort];
$st = $pdo->prepare("SELECT u.id, u.name, u.department, u.year, u.bio, u.avatar, u.availability_days,
                            GROUP_CONCAT(DISTINCT CONCAT(s.name, '|', us.level) ORDER BY s.name SEPARATOR ';;') offers,
                            (SELECT AVG(rating) FROM reviews WHERE reviewee_id = u.id) avg_rating,
                            (SELECT COUNT(*) FROM reviews WHERE reviewee_id = u.id) reviews,
                            EXISTS(SELECT 1 FROM bookmarks b WHERE b.user_id = ? AND b.target_id = u.id) saved
                     $from GROUP BY u.id ORDER BY $order LIMIT 9 OFFSET $offset");
$st->execute(array_merge([$uid], $params));
$people = $st->fetchAll();

$cats = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$pageTitle = 'Browse';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div><h1>Browse students</h1><p class="muted">Everyone who teaches something on SkillX. Filter by skill, level or the day you are free.</p></div>
</div>

<form class="filters" method="get">
    <label class="f-search"><?= icon('search', 18) ?><input type="search" name="q" placeholder="Skill, name or department" value="<?= e($search) ?>" aria-label="Search"></label>
    <select name="category" aria-label="Category">
        <option value="">All categories</option>
        <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $catId == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
    </select>
    <select name="level" aria-label="Level">
        <option value="">Any level</option>
        <?php foreach (LEVELS as $l): ?><option <?= $level === $l ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
    </select>
    <select name="day" aria-label="Free on">
        <option value="">Free any day</option>
        <?php foreach (DAYS as $d): ?><option value="<?= $d ?>" <?= $day === $d ? 'selected' : '' ?>>Free on <?= $d ?></option><?php endforeach; ?>
    </select>
    <select name="sort" aria-label="Sort" data-autosubmit>
        <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Top rated</option>
        <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name A to Z</option>
        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
    </select>
    <button class="btn btn-primary">Apply</button>
    <?php if ($search || $catId || $level || $day): ?><a class="btn btn-ghost" href="<?= base_url('browse.php') ?>">Clear</a><?php endif; ?>
</form>

<p class="result-count"><?= $total ?> student<?= $total === 1 ? '' : 's' ?><?= $search ? ' for "' . e($search) . '"' : '' ?></p>

<?php if (!$people): ?>
    <div class="panel empty-state"><?= icon('search', 28) ?><h2>No students match</h2><p>Try a different skill, or clear a filter.</p></div>
<?php endif; ?>

<div class="people-grid">
<?php foreach ($people as $p): ?>
    <article class="person">
        <div class="person-head">
            <?= avatar($p['name'], 'lg', $p['avatar']) ?>
            <div class="grow">
                <h2><a href="<?= base_url('profile.php?id=' . $p['id']) ?>"><?= e($p['name']) ?></a></h2>
                <p class="small muted"><?= e($p['department']) ?>, year <?= (int)$p['year'] ?></p>
                <p class="small"><?= $p['reviews'] ? stars((float)$p['avg_rating']) . ' <span class="muted">' . round($p['avg_rating'], 1) . ' (' . $p['reviews'] . ')</span>' : '<span class="muted">No reviews yet</span>' ?></p>
            </div>
            <button class="icon-btn save-btn <?= $p['saved'] ? 'saved' : '' ?>" data-bookmark="<?= $p['id'] ?>" aria-pressed="<?= $p['saved'] ? 'true' : 'false' ?>" aria-label="Save <?= e($p['name']) ?>"><?= icon('bookmark', 19) ?></button>
        </div>
        <?php if ($p['bio']): ?><p class="person-bio"><?= e($p['bio']) ?></p><?php endif; ?>
        <div class="chips">
            <?php foreach (explode(';;', $p['offers']) as $o): [$n, $l] = explode('|', $o); ?>
                <span class="chip chip-teach"><?= e($n) ?><small><?= e($l) ?></small></span>
            <?php endforeach; ?>
        </div>
        <div class="person-foot">
            <?= day_chips($p['availability_days'], days_of($me['availability_days'])) ?>
            <a class="btn btn-primary btn-sm" href="<?= base_url('request.php?to=' . $p['id']) ?>">Request swap</a>
        </div>
    </article>
<?php endforeach; ?>
</div>
<?= $pager ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
