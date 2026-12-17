<?php
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in() && current_user()) redirect('dashboard.php');

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $st->execute([$email]);
    $user = $st->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        $error = 'That email and password do not match an account. Check both and try again.';
    } elseif ($user['status'] === 'blocked') {
        $error = 'This account has been blocked. Contact the SkillX admin to restore it.';
    } else {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        flash('success', 'Welcome back, ' . first_name($user['name']) . '.');
        redirect($user['role'] === 'admin' ? 'admin/index.php' : 'dashboard.php');
    }
}

$pageTitle = 'Log in';
$shell = 'auth';
include __DIR__ . '/includes/header.php';
?>
<?php include __DIR__ . '/includes/auth_aside.php'; ?>
<section class="auth-form">
    <div class="auth-box">
        <h1>Log in</h1>
        <p class="muted">Pick up where you left off.</p>
        <?php if ($error): ?><div class="alert alert-error"><?= icon('triangle-alert', 18) ?><span><?= e($error) ?></span></div><?php endif; ?>
        <form method="post" data-validate novalidate>
            <?= csrf_field() ?>
            <label>College email<input type="email" name="email" value="<?= e($email) ?>" required autofocus autocomplete="email"></label>
            <label>Password
                <span class="pw-wrap"><input type="password" name="password" required autocomplete="current-password"><button type="button" class="pw-eye" data-pw-toggle aria-label="Show password"><?= icon('eye', 18) ?></button></span>
            </label>
            <button class="btn btn-primary btn-block" type="submit">Log in</button>
        </form>
        <p class="auth-switch">New to SkillX? <a href="<?= base_url('register.php') ?>">Create an account</a></p>
        <details class="demo-creds">
            <summary>Demo accounts</summary>
            <p>Student: <code>garv@muj.edu</code> / <code>password123</code><br>Admin: <code>admin@skillx.com</code> / <code>admin123</code></p>
        </details>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
