<?php
require_once __DIR__ . '/functions.php';
$me        = current_user();
$pageTitle = $pageTitle ?? APP_NAME;
$shell     = $shell ?? ($me ? 'app' : 'public');   // 'app' | 'public' | 'auth'
$script    = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
$current   = (strpos($script, '/admin/') !== false ? 'admin/' : '') . basename($script);

function side_link(string $file, string $label, string $icon, string $current, int $badge = 0): string {
    $active = $current === $file ? ' aria-current="page" class="side-link active"' : ' class="side-link"';
    $b = $badge > 0 ? '<span class="count">' . $badge . '</span>' : '';
    return '<a href="' . base_url($file) . '"' . $active . '>' . icon($icon, 19) . '<span>' . $label . '</span>' . $b . '</a>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | SkillX</title>
    <meta name="description" content="SkillX: swap skills with classmates. Teach what you know, learn what you want.">
    <script>
        // Apply saved theme before paint to avoid a flash
        try { var t = localStorage.getItem('skillx-theme'); if (t) document.documentElement.setAttribute('data-theme', t); } catch (e) {}
    </script>
    <link rel="icon" href="data:image/svg+xml,<?= rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><rect width="32" height="32" rx="9" fill="#141A33"/><path d="M9 9L23 23" stroke="#4D6BFF" stroke-width="4.2" stroke-linecap="round"/><path d="M23 9L9 23" stroke="#F2A007" stroke-width="4.2" stroke-linecap="round"/></svg>') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
</head>
<body class="shell-<?= e($shell) ?>">
<a class="skip" href="#main">Skip to content</a>

<?php if ($shell === 'app' && $me): ?>
<div class="app">
    <aside class="sidebar" data-sidebar aria-label="Main menu">
        <a class="brand" href="<?= base_url($me['role'] === 'admin' ? 'admin/index.php' : 'dashboard.php') ?>"><?= logo_mark(30) ?><span>SkillX</span></a>
        <nav class="side-nav" aria-label="Main">
        <?php if ($me['role'] === 'admin'): ?>
            <?= side_link('admin/index.php', 'Overview', 'layout-dashboard', $current) ?>
            <?= side_link('admin/users.php', 'Students', 'users', $current) ?>
            <?= side_link('admin/skills.php', 'Skill catalog', 'book-open', $current) ?>
            <?= side_link('admin/exchanges.php', 'Exchanges', 'arrow-left-right', $current) ?>
            <?php $openReports = (int)$pdo->query("SELECT COUNT(*) FROM reports WHERE status='open'")->fetchColumn(); ?>
            <?= side_link('admin/reports.php', 'Reports', 'flag', $current, $openReports) ?>
            <?= side_link('admin/credits.php', 'Credits', 'coins', $current, (int)$pdo->query("SELECT COUNT(*) FROM redemptions WHERE status='pending'")->fetchColumn()) ?>
            <?= side_link('admin/ai_status.php', 'AI status', 'bot', $current) ?>
        <?php else: ?>
            <?= side_link('dashboard.php', 'Home', 'layout-dashboard', $current) ?>
            <?= side_link('matches.php', 'Matches', 'sparkles', $current) ?>
            <?= side_link('browse.php', 'Browse', 'search', $current) ?>
            <?= side_link('requests.php', 'Swaps', 'arrow-left-right', $current, pending_requests_count($me['id'])) ?>
            <?= side_link('sessions.php', 'Sessions', 'calendar', $current) ?>
            <?= side_link('credits.php', 'Credits <span class="side-credits">' . credit_balance((int)$me['id']) . '</span>', 'coins', $current) ?>
            <?= side_link('messages.php', 'Messages', 'message-circle', $current, unread_count($me['id'])) ?>
            <div class="side-sep"></div>
            <?= side_link('skills.php', 'My skills', 'graduation-cap', $current) ?>
            <?= side_link('board.php', 'Help board', 'megaphone', $current) ?>
            <?= side_link('saved.php', 'Saved', 'bookmark', $current) ?>
            <?= side_link('leaderboard.php', 'Leaderboard', 'trophy', $current) ?>
        <?php endif; ?>
        </nav>
        <div class="side-foot">
            <?php if ($me['role'] !== 'admin'): ?>
            <a class="side-me" href="<?= base_url('profile.php') ?>">
                <?= avatar($me['name'], 'sm', $me['avatar']) ?>
                <span><strong><?= e($me['name']) ?></strong><small>View profile</small></span>
            </a>
            <?php endif; ?>
            <a class="side-link" href="<?= base_url('logout.php') ?>"><?= icon('log-out', 19) ?><span>Log out</span></a>
        </div>
    </aside>
    <div class="scrim" data-scrim></div>

    <div class="main-col">
        <header class="topbar">
            <button class="icon-btn menu-btn" data-open-sidebar aria-label="Open menu"><?= icon('menu', 20) ?></button>
            <?php if ($me['role'] !== 'admin'): ?>
            <form class="global-search" action="<?= base_url('browse.php') ?>" method="get" role="search" data-live-search>
                <?= icon('search', 18) ?>
                <input type="search" name="q" placeholder="Search skills or students" autocomplete="off" aria-label="Search skills or students">
                <div class="search-pop" data-search-results hidden></div>
            </form>
            <?php else: ?><div class="grow"></div><?php endif; ?>
            <button class="icon-btn" data-theme-toggle aria-label="Switch light or dark theme"><?= icon('moon', 19, 'i-moon') . icon('sun', 19, 'i-sun') ?></button>
            <?php if ($me['role'] !== 'admin'): $nCount = unread_notifications($me['id']); ?>
            <div class="notif" data-notif>
                <button class="icon-btn" data-notif-toggle aria-label="Notifications" aria-expanded="false">
                    <?= icon('bell', 19) ?><?php if ($nCount): ?><span class="dot" data-notif-dot><?= $nCount ?></span><?php endif; ?>
                </button>
                <div class="notif-pop" data-notif-pop hidden>
                    <div class="notif-head"><strong>Notifications</strong><a href="<?= base_url('notifications.php') ?>">See all</a></div>
                    <div class="notif-list" data-notif-list><p class="empty">Loading</p></div>
                </div>
            </div>
            <?php endif; ?>
        </header>
        <main id="main" class="page">
<?php elseif ($shell === 'auth'): ?>
<main id="main" class="auth">
<?php else: ?>
<header class="public-top">
    <div class="wrap public-inner">
        <a class="brand" href="<?= base_url('index.php') ?>"><?= logo_mark(30) ?><span>SkillX</span></a>
        <nav class="public-nav">
            <a href="<?= base_url('index.php#how') ?>">How it works</a>
            <button class="icon-btn" data-theme-toggle aria-label="Switch light or dark theme"><?= icon('moon', 19, 'i-moon') . icon('sun', 19, 'i-sun') ?></button>
            <a class="btn btn-ghost btn-sm" href="<?= base_url('login.php') ?>">Log in</a>
            <a class="btn btn-primary btn-sm" href="<?= base_url('register.php') ?>">Sign up</a>
        </nav>
    </div>
</header>
<main id="main">
<?php endif; ?>

<div class="toasts" aria-live="polite">
<?php foreach (get_flashes() as $f): ?>
    <div class="toast toast-<?= e($f['type']) ?>" data-toast>
        <?= icon($f['type'] === 'error' ? 'triangle-alert' : 'circle-check', 18) ?>
        <span><?= e($f['msg']) ?></span>
        <button aria-label="Dismiss"><?= icon('x', 16) ?></button>
    </div>
<?php endforeach; ?>
</div>
