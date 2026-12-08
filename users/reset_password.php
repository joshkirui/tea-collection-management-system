<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role('admin');

$id = (int) get_param('id');
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    set_flash('danger', 'User not found.');
    redirect('users/index.php');
}

$page_title = 'Reset Password';
$active_menu = 'users';
$errors = [];

if (is_post()) {
    verify_csrf();
    $password = (string) post('password');
    $confirm = (string) post('password_confirm');

    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must be at least 8 characters and contain a letter and a number.';
    } elseif ($password !== $confirm) {
        $errors[] = 'The password confirmation does not match.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('UPDATE users SET password_hash = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
        log_activity('update', 'users', 'Reset password for user ' . $user['username']);
        set_flash('success', 'Password reset successfully for ' . $user['full_name'] . '.');
        redirect('users/index.php');
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h2>Reset password</h2><p><?= e($user['full_name']) ?> (<?= e($user['username']) ?>)</p></div>
    <a class="btn btn-light border btn-sm no-print" href="<?= e(url('users/index.php')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><i class="fa-solid fa-key me-2 text-success"></i>Set a new password</div>
            <div class="card-body">
                <?php if ($errors): ?>
                    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>
                <form method="post" data-once>
                    <?= csrf_field() ?>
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
                        <a class="btn btn-light border" href="<?= e(url('users/index.php')) ?>">Cancel</a>
                        <button class="btn btn-success" type="submit"><i class="fa-solid fa-key me-1"></i>Reset password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="alert alert-warning">
            <strong><i class="fa-solid fa-triangle-exclamation me-1"></i>Security notice</strong>
            <p class="mb-0 mt-2" style="font-size:.85rem">The user will need the new password the next time they sign in. Share it through a secure channel and ask them to change it after logging in.</p>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
