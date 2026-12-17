<?php
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in() && current_user()) redirect('dashboard.php');

$errors = [];
$old = ['name' => '', 'email' => '', 'department' => 'Information Technology', 'year' => ''];
$departments = ['Information Technology', 'Computer Science', 'Data Science', 'Electronics', 'Mechanical', 'Civil', 'Other'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $old['name']       = trim($_POST['name'] ?? '');
    $old['email']      = strtolower(trim($_POST['email'] ?? ''));
    $old['department'] = in_array($_POST['department'] ?? '', $departments) ? $_POST['department'] : 'Other';
    $old['year']       = (int)($_POST['year'] ?? 0);
    $password          = $_POST['password'] ?? '';
    $confirm           = $_POST['confirm'] ?? '';

    if (mb_strlen($old['name']) < 3)                        $errors[] = 'Enter your full name (at least 3 characters).';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($password) < 6)                             $errors[] = 'Use a password of at least 6 characters.';
    if ($password !== $confirm)                            $errors[] = 'The two passwords do not match.';
    if ($old['year'] < 1 || $old['year'] > 5)              $errors[] = 'Choose your year of study.';

    if (!$errors) {
        $st = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute([$old['email']]);
        if ($st->fetch()) $errors[] = 'An account with this email already exists. Log in instead.';
    }

    if (!$errors) {
        $pdo->prepare('INSERT INTO users (name, email, password, department, year) VALUES (?,?,?,?,?)')
            ->execute([$old['name'], $old['email'], password_hash($password, PASSWORD_DEFAULT), $old['department'], $old['year']]);
        $id = (int)$pdo->lastInsertId();
        credit_move($id, CREDIT_WELCOME, 'welcome', 'Welcome credits');
        notify($id, 'system', 'Welcome to SkillX. Add skills to start getting matches.', 'skills.php');
        session_regenerate_id(true);
        $_SESSION['user_id'] = $id;
        flash('success', 'Account created. Add your first skills to get matched.');
        redirect('skills.php');
    }
}

$pageTitle = 'Create account';
$shell = 'auth';
include __DIR__ . '/includes/header.php';
?>
<?php include __DIR__ . '/includes/auth_aside.php'; ?>
<section class="auth-form">
    <div class="auth-box">
        <h1>Create your account</h1>
        <p class="muted">It takes about a minute.</p>
        <?php if ($errors): ?>
            <div class="alert alert-error"><?= icon('triangle-alert', 18) ?><ul><?php foreach ($errors as $er) echo '<li>' . e($er) . '</li>'; ?></ul></div>
        <?php endif; ?>
        <form method="post" data-validate novalidate>
            <?= csrf_field() ?>
            <label>Full name<input type="text" name="name" value="<?= e($old['name']) ?>" required minlength="3" autocomplete="name"></label>
            <label>College email<input type="email" name="email" value="<?= e($old['email']) ?>" required autocomplete="email"></label>
            <div class="grid-2">
                <label>Department
                    <select name="department">
                        <?php foreach ($departments as $d): ?>
                            <option <?= $old['department'] === $d ? 'selected' : '' ?>><?= $d ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Year
                    <select name="year" required>
                        <option value="">Choose</option>
                        <?php for ($y = 1; $y <= 5; $y++): ?>
                            <option value="<?= $y ?>" <?= (int)$old['year'] === $y ? 'selected' : '' ?>>Year <?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </label>
            </div>
            <label>Password
                <span class="pw-wrap"><input type="password" name="password" required minlength="6" data-strength autocomplete="new-password"><button type="button" class="pw-eye" data-pw-toggle aria-label="Show password"><?= icon('eye', 18) ?></button></span>
            </label>
            <div class="strength" data-strength-bar><span></span></div>
            <small class="hint" data-strength-text>Use 6 or more characters. Mixing in numbers and symbols makes it stronger.</small>
            <label>Confirm password<input type="password" name="confirm" required data-match="password" autocomplete="new-password"></label>
            <button class="btn btn-primary btn-block" type="submit">Create account</button>
        </form>
        <p class="auth-switch">Already have an account? <a href="<?= base_url('login.php') ?>">Log in</a></p>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
