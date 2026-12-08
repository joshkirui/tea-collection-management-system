<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_login();

$page_title = 'Change Password';
$active_menu = '';
$errors = [];

if (is_post()) {
    verify_csrf();
    $current = (string) post('current_password');
    $password = (string) post('password');
    $confirm = (string) post('password_confirm');

    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([current_user()['id']]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($current, $user['password_hash'])) {
        $errors[] = 'Your current password is not correct.';
    }
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'The new password must be at least 8 characters and contain a letter and a number.';
    } elseif ($password !== $confirm) {
        $errors[] = 'The new password confirmation does not match.';
    } elseif ($current !== '' && $password === $current) {
        $errors[] = 'Choose a new password that is different from your current one.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('UPDATE users SET password_hash = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), current_user()['id']]);
        log_activity('update', 'users', 'Changed own password');
        set_flash('success', 'Your password has been changed successfully.');
        redirect('dashboard.php');
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h2>Change password</h2><p>Update the password used to sign in to your account.</p></div>
    <a class="btn btn-light border btn-sm no-print" href="<?= e(url('dashboard.php')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><i class="fa-solid fa-key me-2 text-success"></i>Account security</div>
            <div class="card-body">
                <?php if ($errors): ?>
                    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>
                <form method="post" data-once>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="current_password">Current password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="current_password" name="current_password" required autocomplete="current-password">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">New password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="password" name="password" minlength="8" required autocomplete="new-password">
                        <div class="form-text">At least 8 characters, including a letter and a number.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password_confirm">Confirm new password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="password_confirm" name="password_confirm" minlength="8" required autocomplete="new-password">
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <a class="btn btn-light border" href="<?= e(url('dashboard.php')) ?>">Cancel</a>
                        <button class="btn btn-success" type="submit"><i class="fa-solid fa-key me-1"></i>Change password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="alert alert-info">
            <strong><i class="fa-solid fa-circle-info me-1"></i>Password tips</strong>
            <ul class="mb-0 mt-2" style="font-size:.84rem">
                <li>Use at least 8 characters with letters and numbers.</li>
                <li>Avoid names, dates of birth and common words.</li>
                <li>Do not share your password with anyone.</li>
                <li>Sign out when leaving a shared computer.</li>
            </ul>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
