<?php
/**
 * Help board: students post a skill they want to learn (and what they can give back).
 * Everyone who teaches that skill is notified and can offer a swap.
 */
require_once __DIR__ . '/includes/functions.php';
$me = require_student();
$uid = (int)$me['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'post') {
        $skill = (int)($_POST['skill_id'] ?? 0);
        $offer = (int)($_POST['offer_skill_id'] ?? 0) ?: null;
        $by    = $_POST['needed_by'] ?? '';
        $by    = preg_match('/^\d{4}-\d{2}-\d{2}$/', $by) && strtotime($by) >= strtotime('today') ? $by : null;
        $chk = $pdo->prepare('SELECT name FROM skills WHERE id = ?');
        $chk->execute([$skill]);
        $skillName = $chk->fetchColumn();
        $open = $pdo->prepare("SELECT COUNT(*) FROM skill_requests WHERE user_id = ? AND status = 'open'");
        $open->execute([$uid]);
        if (!$skillName) {
            flash('error', 'Choose the skill you want to learn.');
        } elseif ($open->fetchColumn() >= 3) {
            flash('error', 'You can have 3 open posts at a time. Close one first.');
        } else {
            $pdo->prepare('INSERT INTO skill_requests (user_id, skill_id, offer_skill_id, details, needed_by) VALUES (?,?,?,?,?)')
                ->execute([$uid, $skill, $offer, mb_substr(trim($_POST['details'] ?? ''), 0, 300), $by]);
            // Tell everyone who teaches it
            $t = $pdo->prepare("SELECT us.user_id FROM user_skills us JOIN users u ON u.id = us.user_id
                                WHERE us.skill_id = ? AND us.type = 'offer' AND us.user_id <> ? AND u.status = 'active' LIMIT 50");
            $t->execute([$skill, $uid]);
            $teachers = $t->fetchAll(PDO::FETCH_COLUMN);
            foreach ($teachers as $tid) notify((int)$tid, 'request', $me['name'] . ' is looking for someone to teach ' . $skillName . '. You teach it.', 'board.php?for=me');
            flash('success', 'Posted. ' . count($teachers) . ' student' . (count($teachers) === 1 ? ' who teaches' : 's who teach') . ' ' . $skillName . ' ' . (count($teachers) === 1 ? 'was' : 'were') . ' notified.');
        }
    } elseif ($action === 'close') {
        $pdo->prepare("UPDATE skill_requests SET status = 'closed' WHERE id = ? AND user_id = ?")->execute([(int)$_POST['id'], $uid]);
        flash('success', 'Post closed.');
    }
    redirect('board.php');
}

$forMe = ($_GET['for'] ?? '') === 'me';
$sql = "SELECT sr.*, u.name, u.avatar, u.department, s.name skill, o.name offer_skill,
               EXISTS(SELECT 1 FROM user_skills t WHERE t.user_id = :me AND t.skill_id = sr.skill_id AND t.type = 'offer') i_teach,
               EXISTS(SELECT 1 FROM user_skills t WHERE t.user_id = sr.user_id AND t.skill_id = sr.offer_skill_id AND t.type = 'offer') they_offer
        FROM skill_requests sr JOIN users u ON u.id = sr.user_id JOIN skills s ON s.id = sr.skill_id
        LEFT JOIN skills o ON o.id = sr.offer_skill_id
        WHERE sr.status = 'open' AND u.status = 'active'";
if ($forMe) $sql .= " AND sr.user_id <> :me2 AND EXISTS(SELECT 1 FROM user_skills t WHERE t.user_id = :me3 AND t.skill_id = sr.skill_id AND t.type = 'offer')";
$st = $pdo->prepare($sql . ' ORDER BY sr.created_at DESC');
$st->execute($forMe ? [':me' => $uid, ':me2' => $uid, ':me3' => $uid] : [':me' => $uid]);
$posts = $st->fetchAll();

$skills = all_skills();
$st = $pdo->prepare("SELECT s.id, s.name FROM user_skills us JOIN skills s ON s.id = us.skill_id WHERE us.user_id = ? AND us.type = 'offer' ORDER BY s.name");
$st->execute([$uid]);
$myOffers = $st->fetchAll();

$pageTitle = 'Help board';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div><h1>Help board</h1><p class="muted">Post what you want to learn. Everyone who teaches it hears about it straight away.</p></div>
</div>

<div class="sessions-layout">
    <section class="panel">
        <h2>Ask for help</h2>
        <form method="post" data-validate>
            <?= csrf_field() ?><input type="hidden" name="action" value="post">
            <label>I want to learn
                <select name="skill_id" required>
                    <option value="">Choose a skill</option>
                    <?php foreach ($skills as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>I can teach in return <span class="muted small">optional</span>
                <select name="offer_skill_id">
                    <option value="">Nothing specific</option>
                    <?php foreach ($myOffers as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Needed by <span class="muted small">optional</span><input type="date" name="needed_by" min="<?= date('Y-m-d') ?>"></label>
            <label>Details <small class="muted" data-counter-for="details">0/300</small><textarea id="details" name="details" rows="3" maxlength="300" placeholder="What exactly do you need, and why?"></textarea></label>
            <button class="btn btn-primary btn-block"><?= icon('megaphone', 17) ?>Post to the board</button>
        </form>
    </section>

    <div class="stack">
        <nav class="tabs" aria-label="Filter posts">
            <a href="?" <?= !$forMe ? 'aria-current="page"' : '' ?>>All open posts</a>
            <a href="?for=me" <?= $forMe ? 'aria-current="page"' : '' ?>>Posts I can help with</a>
        </nav>
        <?php if (!$posts): ?>
            <div class="panel empty-state"><?= icon('megaphone', 28) ?><h2><?= $forMe ? 'Nobody needs your skills right now' : 'The board is empty' ?></h2><p><?= $forMe ? 'You will get a notification when someone posts a skill you teach.' : 'Be the first to ask for help.' ?></p></div>
        <?php endif; ?>
        <?php foreach ($posts as $p): $mine = (int)$p['user_id'] === $uid; ?>
        <article class="request board-post">
            <header class="request-head">
                <?= avatar($p['name'], '', $p['avatar']) ?>
                <div class="grow">
                    <strong><?= $mine ? 'You' : '<a href="' . base_url('profile.php?id=' . $p['user_id']) . '">' . e($p['name']) . '</a>' ?></strong>
                    <small class="muted">Posted <?= time_ago($p['created_at']) ?><?= $p['needed_by'] ? ', needed by ' . date('j M', strtotime($p['needed_by'])) : '' ?></small>
                </div>
                <?php if ($p['i_teach'] && !$mine): ?><span class="badge badge-accepted">You teach this</span><?php endif; ?>
            </header>
            <?= ticket($p['offer_skill'] ?: 'Open to ideas', $p['skill'], 'Can give', 'Wants to learn') ?>
            <?php if ($p['details']): ?><blockquote><?= e($p['details']) ?></blockquote><?php endif; ?>
            <div class="request-actions">
                <?php if ($mine): ?>
                    <form method="post" data-confirm="Close this post?"><?= csrf_field() ?><input type="hidden" name="action" value="close"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-ghost btn-sm">Close post</button></form>
                <?php else: ?>
                    <?php if ($p['i_teach']): ?>
                        <a class="btn btn-primary btn-sm" href="<?= base_url('request.php?to=' . $p['user_id'] . '&offer=' . $p['skill_id'] . ($p['they_offer'] ? '&want=' . $p['offer_skill_id'] : '')) ?>"><?= icon('arrow-left-right', 16) ?>Offer a swap</a>
                    <?php endif; ?>
                    <a class="btn btn-ghost btn-sm" href="<?= base_url('messages.php?with=' . $p['user_id']) ?>"><?= icon('message-circle', 16) ?>Message</a>
                <?php endif; ?>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
