<?php
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in() && current_user()) {
    redirect(current_user()['role'] === 'admin' ? 'admin/index.php' : 'dashboard.php');
}

$stats = [
    'students' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='student' AND status='active'")->fetchColumn(),
    'skills'   => (int)$pdo->query("SELECT COUNT(DISTINCT skill_id) FROM user_skills WHERE type='offer'")->fetchColumn(),
    'swaps'    => (int)$pdo->query("SELECT COUNT(*) FROM exchange_requests WHERE status IN ('accepted','completed')")->fetchColumn(),
    'sessions' => (int)$pdo->query("SELECT COUNT(*) FROM sessions WHERE status='completed'")->fetchColumn(),
];

// Real swaps for the hero ticket stack
$recent = $pdo->query("SELECT su.name sender, ru.name receiver, COALESCE(so.name, 'Credits') offer, sw.name want
                       FROM exchange_requests r
                       JOIN users su ON su.id = r.sender_id JOIN users ru ON ru.id = r.receiver_id
                       LEFT JOIN skills so ON so.id = r.offer_skill_id JOIN skills sw ON sw.id = r.want_skill_id
                       WHERE r.status IN ('accepted','completed')
                       ORDER BY r.updated_at DESC LIMIT 3")->fetchAll();

$offered = $pdo->query("SELECT s.name, COUNT(*) c FROM user_skills us JOIN skills s ON s.id = us.skill_id
                        WHERE us.type='offer' GROUP BY s.id ORDER BY c DESC, s.name")->fetchAll();

$pageTitle = 'Swap skills with classmates';
$shell = 'public';
include __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="wrap hero-grid">
        <div class="hero-copy">
            <h1>Swap what you know for what you want&nbsp;to&nbsp;learn.</h1>
            <p class="lead">SkillX pairs you with classmates whose skills fit yours. You give an hour of Java, they give an hour of guitar. Nobody pays, everybody learns.</p>
            <div class="hero-cta">
                <a href="<?= base_url('register.php') ?>" class="btn btn-primary btn-lg">Create your profile</a>
                <a href="<?= base_url('login.php') ?>" class="btn btn-ghost btn-lg">Log in</a>
            </div>
            <dl class="hero-stats">
                <div><dt>Students</dt><dd><?= $stats['students'] ?></dd></div>
                <div><dt>Skills on offer</dt><dd><?= $stats['skills'] ?></dd></div>
                <div><dt>Swaps agreed</dt><dd><?= $stats['swaps'] ?></dd></div>
            </dl>
        </div>
        <div class="ticket-stack" aria-label="Recent swaps on SkillX">
            <?php foreach ($recent as $i => $r): ?>
                <div class="stack-item s<?= $i ?>">
                    <?= ticket($r['offer'], $r['want'], first_name($r['sender']) . ' teaches', first_name($r['receiver']) . ' teaches') ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="ticker" aria-label="Skills students are teaching">
    <div class="ticker-track">
        <?php for ($rep = 0; $rep < 2; $rep++): foreach ($offered as $o): ?>
            <span class="ticker-item" <?= $rep ? 'aria-hidden="true"' : '' ?>><?= e($o['name']) ?><b><?= (int)$o['c'] ?></b></span>
        <?php endforeach; endfor; ?>
    </div>
</section>

<section class="wrap block" id="how">
    <h2 class="block-title">How a swap works</h2>
    <ol class="steps">
        <li><span class="step-n">1</span><h3>List your skills</h3><p>Add what you can teach, what you want to learn, and the days you are free.</p></li>
        <li><span class="step-n">2</span><h3>Get matched</h3><p>SkillX finds students who want your skills and teach the ones you are after.</p></li>
        <li><span class="step-n">3</span><h3>Agree the swap</h3><p>Send "I teach X, you teach Y". They accept or decline, and you can chat first.</p></li>
        <li><span class="step-n">4</span><h3>Learn, then rate</h3><p>Book sessions on campus or online. When you finish, rate each other and earn points.</p></li>
    </ol>
</section>

<section class="wrap block features">
    <div class="features-intro">
        <h2 class="block-title">Built around the swap, not the feed</h2>
        <p class="muted">Every tool on SkillX exists to get two students from "I want to learn this" to a finished session.</p>
        <a class="btn btn-primary" href="<?= base_url('register.php') ?>">Start swapping</a>
    </div>
    <ul class="feature-list">
        <li><?= icon('sparkles', 22) ?><div><h3>Two-way matching</h3><p>Matches rank students who can teach you and want to learn from you first, and show the days you are both free.</p></div></li>
        <li><?= icon('calendar', 22) ?><div><h3>Clash-free scheduling</h3><p>Book a session and SkillX checks both calendars. Add it to Google Calendar in one click.</p></div></li>
        <li><?= icon('message-circle', 22) ?><div><h3>Chat</h3><p>Sort out the details before you commit. New messages show up without reloading.</p></div></li>
        <li><?= icon('star', 22) ?><div><h3>Ratings and points</h3><p>Finished swaps earn points and reviews, so good teachers rise up the leaderboard.</p></div></li>
        <li><?= icon('bell', 22) ?><div><h3>Notifications</h3><p>Know the moment someone sends a request, accepts yours or books a session.</p></div></li>
        <li><?= icon('shield', 22) ?><div><h3>Safe by default</h3><p>Report a no-show or misuse and an admin reviews it. Blocked accounts are signed out straight away.</p></div></li>
    </ul>
</section>

<section class="wrap block cta-band">
    <p><?= $stats['sessions'] ?> sessions finished so far. Yours could be next.</p>
    <a class="btn btn-learn btn-lg" href="<?= base_url('register.php') ?>">Create your profile</a>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
