<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

guest_only();

$error = '';
$identifier = '';

if (is_post()) {
    verify_csrf();
    $identifier = (string) post('identifier');
    $password = (string) post('password');

    // Basic throttling: 5 failed attempts per session.
    if (($_SESSION['login_attempts'] ?? 0) >= 5 && (time() - ($_SESSION['last_attempt'] ?? 0)) < 60) {
        $error = 'Too many failed attempts. Please wait a minute and try again.';
    } elseif ($identifier === '' || $password === '') {
        $error = 'Enter your username/email and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE (username = ? OR email = ?) LIMIT 1');
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if ($user && $user['status'] === 'active' && password_verify($password, $user['password_hash'])) {
            login_user($user);
            $pdo->prepare('UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = ?')->execute([$user['id']]);
            log_activity('login', 'auth', 'Successful sign-in as ' . $user['username']);
            unset($_SESSION['login_attempts'], $_SESSION['last_attempt']);
            set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
            redirect('dashboard.php');
        }

        $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
        $_SESSION['last_attempt'] = time();
        $error = 'Invalid credentials, or the account is inactive.';
    }
}

$flashes = get_flashes();
$coopName = setting('cooperative_name', 'Green Leaf Tea Cooperative');
$systemName = setting('system_name', 'Tea Collection Management System');
$logoPath = setting('logo', '');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in &middot; <?= e($systemName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="auth-page">
    <section class="auth-hero">
        <div class="hero-brand">
            <span class="leaf"><i class="fa-solid fa-leaf"></i></span>
            <span><?= e($coopName) ?></span>
        </div>

        <div>
            <span class="badge text-bg-success mb-3 px-3 py-2">Digital tea collection</span>
            <h2>Accurate green-leaf records, from the field to the payment.</h2>
            <p class="mt-3">Replace manual collection books with a secure, database-driven system for farmers, collection centres, quality inspection and payments.</p>
            <ul class="hero-points">
                <li><i class="fa-solid fa-circle-check"></i> Record daily deliveries in seconds</li>
                <li><i class="fa-solid fa-circle-check"></i> Track grades, deductions and balances</li>
                <li><i class="fa-solid fa-circle-check"></i> Print receipts and management reports</li>
            </ul>
        </div>

        <footer><?= e($systemName) ?> &middot; <?= e($coopName) ?></footer>
    </section>

    <section class="auth-panel">
        <div class="auth-card">
            <div class="auth-logo">
                <span class="leaf">
                    <?php if ($logoPath !== '' && is_file(APP_ROOT . '/' . ltrim($logoPath, '/'))): ?>
                        <img src="<?= e(url($logoPath)) ?>" alt="Logo" style="width:100%;height:100%;object-fit:cover;border-radius:11px">
                    <?php else: ?>
                        <i class="fa-solid fa-leaf"></i>
                    <?php endif; ?>
                </span>
                <span><?= e($coopName) ?></span>
            </div>

            <h3>Sign in</h3>
            <p class="sub">Use your staff account to access the collection system.</p>

            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endforeach; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation me-2"></i><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="identifier">Username or email</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                        <input type="text" class="form-control" id="identifier" name="identifier" value="<?= e($identifier) ?>" autocomplete="username" required autofocus>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required>
                        <button class="btn btn-outline-secondary" type="button" id="togglePassword" tabindex="-1" aria-label="Show password">
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn btn-success w-100">
                    <i class="fa-solid fa-arrow-right-to-bracket me-2"></i>Sign in
                </button>
            </form>

            <div class="demo-box">
                <strong><i class="fa-solid fa-circle-info me-1"></i>Default administrator</strong><br>
                Username: <code>admin</code> &nbsp;|&nbsp; Password: <code>Admin@123</code><br>
                <span class="text-muted">Change the password after your first sign-in.</span>
            </div>
        </div>
    </section>
</div>

<script>
document.getElementById('togglePassword').addEventListener('click', function () {
    var input = document.getElementById('password');
    var icon = this.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fa-regular fa-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'fa-regular fa-eye';
    }
});
</script>
</body>
</html>
