<?php
require_once __DIR__ . '/includes/functions.php';
$me = require_student();
$uid = (int)$me['id'];

$viewId = (int)($_GET['id'] ?? $uid);
$isOwn  = $viewId === $uid;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($isOwn && $action === 'profile') {
        $name = trim($_POST['name'] ?? '');
        $days = array_values(array_intersect(DAYS, (array)($_POST['days'] ?? [])));
        $time = in_array($_POST['time'] ?? '', ['Morning', 'Afternoon', 'Evening', 'Flexible']) ? $_POST['time'] : 'Flexible';
        $link = function (string $key, string $host) {
            $v = trim($_POST[$key] ?? '');
            if ($v === '') return null;
            if (!preg_match('#^https?://#i', $v)) $v = 'https://' . $v;
            return (filter_var($v, FILTER_VALIDATE_URL) && stripos(parse_url($v, PHP_URL_HOST), $host) !== false) ? $v : false;
        };
        $li = $link('linkedin', 'linkedin.com');
        $gh = $link('github', 'github.com');

        if (mb_strlen($name) < 3) {
            flash('error', 'Enter your full name (at least 3 characters).');
        } elseif ($li === false || $gh === false) {
            flash('error', 'Check your links. LinkedIn links must be on linkedin.com and GitHub links on github.com.');
        } else {
            $pdo->prepare('UPDATE users SET name=?, department=?, year=?, bio=?, availability_days=?, availability_time=?, linkedin=?, github=? WHERE id=?')
                ->execute([$name, trim($_POST['department'] ?? ''), ((int)($_POST['year'] ?? 0)) ?: null, mb_substr(trim($_POST['bio'] ?? ''), 0, 500),
                           implode(',', $days) ?: null, $time, $li, $gh, $uid]);

            // ---- Optional photo upload ----
            if (!empty($_FILES['avatar']['name'])) {
                $f = $_FILES['avatar'];
                $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                $mime = $f['error'] === UPLOAD_ERR_OK ? (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) : '';
                if ($f['error'] !== UPLOAD_ERR_OK) {
                    flash('error', 'The photo did not upload. Try a file under 2 MB.');
                } elseif ($f['size'] > 2 * 1024 * 1024) {
                    flash('error', 'That photo is over 2 MB. Choose a smaller one.');
                } elseif (!isset($allowed[$mime]) || !getimagesize($f['tmp_name'])) {
                    flash('error', 'Use a JPG, PNG or WebP image for your photo.');
                } else {
                    $file = 'u' . $uid . '_' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
                    if (move_uploaded_file($f['tmp_name'], __DIR__ . '/uploads/avatars/' . $file)) {
                        if ($me['avatar']) @unlink(__DIR__ . '/uploads/avatars/' . basename($me['avatar']));
                        $pdo->prepare('UPDATE users SET avatar = ? WHERE id = ?')->execute([$file, $uid]);
                    }
                }
            }
            flash('success', 'Profile saved.');
        }
    } elseif ($isOwn && $action === 'remove_photo') {
        if ($me['avatar']) @unlink(__DIR__ . '/uploads/avatars/' . basename($me['avatar']));
        $pdo->prepare('UPDATE users SET avatar = NULL WHERE id = ?')->execute([$uid]);
        flash('success', 'Photo removed.');
    } elseif ($isOwn && $action === 'password') {
        if (!password_verify($_POST['current'] ?? '', $me['password'])) {
            flash('error', 'Your current password is not right.');
        } elseif (strlen($_POST['new'] ?? '') < 6) {
            flash('error', 'Use a new password of at least 6 characters.');
        } else {
            $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($_POST['new'], PASSWORD_DEFAULT), $uid]);
            flash('success', 'Password changed.');
        }
    } elseif (!$isOwn && $action === 'report') {
        $reasons = ['No-show', 'Inappropriate behaviour', 'Spam', 'Fake profile', 'Other'];
        $reason = in_array($_POST['reason'] ?? '', $reasons) ? $_POST['reason'] : 'Other';
        $pdo->prepare('INSERT INTO reports (reporter_id, reported_id, reason, details) VALUES (?,?,?,?)')
            ->execute([$uid, $viewId, $reason, mb_substr(trim($_POST['details'] ?? ''), 0, 1000)]);
        flash('success', 'Report sent. An admin will review it.');
    }
    redirect('profile.php' . ($isOwn ? '' : '?id=' . $viewId));
}

$st = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'student'");
$st->execute([$viewId]);
$user = $st->fetch();
if (!$user || ($user['status'] === 'blocked' && !$isOwn)) { flash('error', 'That student could not be found.'); redirect('browse.php'); }

$st = $pdo->prepare("SELECT us.type, us.level, s.name, s.id skill_id FROM user_skills us JOIN skills s ON s.id = us.skill_id WHERE us.user_id = ? ORDER BY s.name");
$st->execute([$viewId]);
$skills = $st->fetchAll();

$st = $pdo->prepare("SELECT rv.*, u.name reviewer, u.avatar, COALESCE(so.name, 'Credits') s1, sw.name s2 FROM reviews rv
                     JOIN users u ON u.id = rv.reviewer_id
                     JOIN exchange_requests r ON r.id = rv.request_id
                     LEFT JOIN skills so ON so.id = r.offer_skill_id JOIN skills sw ON sw.id = r.want_skill_id
                     WHERE rv.reviewee_id = ? ORDER BY rv.created_at DESC");
$st->execute([$viewId]);
$reviews = $st->fetchAll();
$rating  = user_rating($viewId);
$endorsed = endorsement_counts($viewId);
$reliable = reliability($viewId);
$points  = user_points($viewId);
$level   = level_info($points);

$st = $pdo->prepare("SELECT COUNT(*) FROM exchange_requests WHERE (sender_id=? OR receiver_id=?) AND status='completed'");
$st->execute([$viewId, $viewId]);
$completed = (int)$st->fetchColumn();

$saved = false;
if (!$isOwn) {
    $st = $pdo->prepare('SELECT 1 FROM bookmarks WHERE user_id = ? AND target_id = ?');
    $st->execute([$uid, $viewId]);
    $saved = (bool)$st->fetch();
}
$shared = array_values(array_intersect(days_of($me['availability_days']), days_of($user['availability_days'])));

$pageTitle = $isOwn ? 'My profile' : $user['name'];
include __DIR__ . '/includes/header.php';
?>
<section class="profile-hero">
    <div class="profile-id">
        <?= avatar($user['name'], 'xl', $user['avatar']) ?>
        <div>
            <h1><?= e($user['name']) ?></h1>
            <p class="muted"><?= e($user['department']) ?><?= $user['year'] ? ', year ' . (int)$user['year'] : '' ?></p>
            <div class="profile-meta">
                <span class="level-pill"><?= icon('award', 15) ?><?= e($level['name']) ?>, <?= $points ?> pts</span>
                <span><?= $rating['cnt'] ? stars($rating['avg']) . ' ' . $rating['avg'] . ' from ' . $rating['cnt'] . ' review' . ($rating['cnt'] > 1 ? 's' : '') : 'No reviews yet' ?></span>
                <span><?= $completed ?> swap<?= $completed === 1 ? '' : 's' ?> completed</span>
                <?php if ($reliable !== null): ?><span title="Share of past sessions that were completed rather than missed or cancelled"><?= icon('badge-check', 15) ?> <?= $reliable ?>% reliable</span><?php endif; ?>
            </div>
        </div>
    </div>
    <div class="profile-actions">
        <?php if ($isOwn): ?>
            <a class="btn btn-ghost" href="#edit"><?= icon('settings', 17) ?>Edit profile</a>
        <?php else: ?>
            <a class="btn btn-primary" href="<?= base_url('request.php?to=' . $user['id']) ?>"><?= icon('arrow-left-right', 17) ?>Request swap</a>
            <a class="btn btn-ghost" href="<?= base_url('request.php?kind=credit&to=' . $user['id']) ?>"><?= icon('coins', 17) ?>Learn with credits</a>
            <a class="btn btn-ghost" href="<?= base_url('messages.php?with=' . $user['id']) ?>"><?= icon('message-circle', 17) ?>Message</a>
            <button class="icon-btn save-btn <?= $saved ? 'saved' : '' ?>" data-bookmark="<?= $user['id'] ?>" aria-pressed="<?= $saved ? 'true' : 'false' ?>" aria-label="Save <?= e($user['name']) ?>"><?= icon('bookmark', 19) ?></button>
            <button class="icon-btn" data-open-dialog="report-dialog" aria-label="Report <?= e($user['name']) ?>"><?= icon('flag', 18) ?></button>
        <?php endif; ?>
    </div>
</section>

<div class="profile-layout">
    <div class="profile-main">
        <?php if ($user['bio']): ?><section class="panel"><h2>About</h2><p class="prose"><?= nl2br(e($user['bio'])) ?></p></section><?php endif; ?>

        <section class="panel">
            <div class="grid-2">
                <div><h2 class="tone-teach">Teaches</h2>
                    <?php $any = false; foreach ($skills as $s) if ($s['type'] === 'offer') { $any = true; $n = $endorsed[$s['skill_id']] ?? 0; echo '<span class="chip chip-teach">' . e($s['name']) . '<small>' . e($s['level']) . '</small>' . ($n ? '<span class="verified" title="Endorsed by ' . $n . ' peer' . ($n > 1 ? 's' : '') . ' after a completed swap">' . icon('badge-check', 14) . $n . '</span>' : '') . '</span>'; } if (!$any) echo '<p class="empty">Nothing listed yet.</p>'; ?>
                </div>
                <div><h2 class="tone-learn">Wants to learn</h2>
                    <?php $any = false; foreach ($skills as $s) if ($s['type'] === 'want') { $any = true; echo '<span class="chip chip-learn">' . e($s['name']) . '</span>'; } if (!$any) echo '<p class="empty">Nothing listed yet.</p>'; ?>
                </div>
            </div>
        </section>

        <section class="panel">
            <h2>Reviews</h2>
            <?php if (!$reviews): ?><p class="empty">No reviews yet. Reviews appear after a swap is completed.</p><?php endif; ?>
            <?php foreach ($reviews as $rv): ?>
                <article class="review">
                    <?= avatar($rv['reviewer'], 'sm', $rv['avatar']) ?>
                    <div>
                        <p class="review-head"><strong><?= e($rv['reviewer']) ?></strong> <?= stars($rv['rating']) ?> <time class="muted small"><?= time_ago($rv['created_at']) ?></time></p>
                        <p class="small muted">Swap: <?= e($rv['s1']) ?> and <?= e($rv['s2']) ?></p>
                        <?php if ($rv['comment']): ?><p><?= e($rv['comment']) ?></p><?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>

        <?php if ($isOwn): ?>
        <section class="panel" id="edit">
            <h2>Edit profile</h2>
            <form method="post" enctype="multipart/form-data" data-validate>
                <?= csrf_field() ?><input type="hidden" name="action" value="profile">
                <div class="photo-row">
                    <span data-avatar-preview><?= avatar($user['name'], 'lg', $user['avatar']) ?></span>
                    <label class="btn btn-ghost btn-sm file-btn"><?= icon('camera', 16) ?>Choose photo<input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" data-avatar-input hidden></label>
                    <small class="muted">JPG, PNG or WebP, up to 2 MB.</small>
                </div>
                <div class="grid-2">
                    <label>Full name<input type="text" name="name" value="<?= e($user['name']) ?>" required minlength="3"></label>
                    <label>Email<input type="email" value="<?= e($user['email']) ?>" disabled></label>
                    <label>Department<input type="text" name="department" value="<?= e($user['department']) ?>"></label>
                    <label>Year<input type="number" name="year" min="1" max="5" value="<?= e($user['year']) ?>"></label>
                </div>
                <label>Bio <small class="muted" data-counter-for="bio">0/500</small>
                    <textarea name="bio" id="bio" rows="3" maxlength="500" placeholder="What you are good at, what you are learning, how you like to teach."><?= e($user['bio']) ?></textarea></label>
                <fieldset class="field">
                    <legend>Days you are usually free</legend>
                    <div class="day-pick">
                        <?php $mine = days_of($user['availability_days']); foreach (DAYS as $d): ?>
                            <label><input type="checkbox" name="days[]" value="<?= $d ?>" <?= in_array($d, $mine) ? 'checked' : '' ?>><span><?= $d ?></span></label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <label>Best time of day
                    <select name="time"><?php foreach (['Morning', 'Afternoon', 'Evening', 'Flexible'] as $t): ?><option <?= $user['availability_time'] === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select>
                </label>
                <div class="grid-2">
                    <label>LinkedIn<input type="text" name="linkedin" value="<?= e($user['linkedin']) ?>" placeholder="linkedin.com/in/yourname"></label>
                    <label>GitHub<input type="text" name="github" value="<?= e($user['github']) ?>" placeholder="github.com/yourname"></label>
                </div>
                <button class="btn btn-primary">Save profile</button>
            </form>
            <?php if ($user['avatar']): ?>
                <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="remove_photo"><button class="link-btn">Remove photo</button></form>
            <?php endif; ?>
        </section>
        <section class="panel">
            <h2>Change password</h2>
            <form method="post" class="grid-3" data-validate>
                <?= csrf_field() ?><input type="hidden" name="action" value="password">
                <label>Current password<input type="password" name="current" required autocomplete="current-password"></label>
                <label>New password<input type="password" name="new" required minlength="6" autocomplete="new-password"></label>
                <div class="align-end"><button class="btn btn-ghost">Change password</button></div>
            </form>
        </section>
        <?php endif; ?>
    </div>

    <aside class="profile-side" aria-label="Profile details">
        <section class="panel">
            <h2>Availability</h2>
            <?= day_chips($user['availability_days'], $isOwn ? [] : $shared) ?>
            <p class="small muted"><?= $user['availability_days'] ? 'Prefers ' . strtolower($user['availability_time']) . 's' . (!$isOwn && $shared ? '. You are both free on ' . implode(', ', $shared) . '.' : '.') : 'No days set yet.' ?></p>
        </section>
        <?php if ($user['linkedin'] || $user['github']): ?>
        <section class="panel">
            <h2>Links</h2>
            <ul class="links">
                <?php if ($user['linkedin']): ?><li><a href="<?= e($user['linkedin']) ?>" target="_blank" rel="noopener noreferrer"><?= icon('link', 16) ?>LinkedIn</a></li><?php endif; ?>
                <?php if ($user['github']): ?><li><a href="<?= e($user['github']) ?>" target="_blank" rel="noopener noreferrer"><?= icon('link', 16) ?>GitHub</a></li><?php endif; ?>
            </ul>
        </section>
        <?php endif; ?>
        <section class="panel">
            <h2>Member since</h2>
            <p><?= date('F Y', strtotime($user['created_at'])) ?></p>
        </section>
    </aside>
</div>

<?php if (!$isOwn): ?>
<dialog id="report-dialog" class="dialog">
    <form method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="report">
        <h2>Report <?= e(first_name($user['name'])) ?></h2>
        <p class="muted small">Reports go to the SkillX admin. <?= e(first_name($user['name'])) ?> is not told who sent it.</p>
        <label>Reason
            <select name="reason"><?php foreach (['No-show', 'Inappropriate behaviour', 'Spam', 'Fake profile', 'Other'] as $r): ?><option><?= $r ?></option><?php endforeach; ?></select>
        </label>
        <label>What happened<textarea name="details" rows="3" maxlength="1000"></textarea></label>
        <div class="dialog-actions">
            <button type="button" class="btn btn-ghost" data-close-dialog>Cancel</button>
            <button class="btn btn-danger">Send report</button>
        </div>
    </form>
</dialog>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
