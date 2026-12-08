<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role('admin');

$id = (int) get_param('id');
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
$editUser = $stmt->fetch();

if (!$editUser) {
    set_flash('danger', 'User not found.');
    redirect('users/index.php');
}

$page_title = 'Edit User';
$active_menu = 'users';
$errors = [];
$isSelf = (int) $editUser['id'] === (int) current_user()['id'];

if (is_post()) {
    verify_csrf();
    $editUser = [
        'id' => $id,
        'username' => (string) post('username'),
        'full_name' => (string) post('full_name'),
        'email' => (string) post('email'),
        'phone' => (string) post('phone'),
        'role' => (string) post('role'),
        'status' => (string) post('status'),
    ];

    if ($editUser['username'] === '') {
        $errors[] = 'Username is required.';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?');
        $stmt->execute([$editUser['username'], $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'That username is already taken.';
        }
    }
    if ($editUser['full_name'] === '') {
        $errors[] = 'Full name is required.';
    }
    if ($editUser['email'] !== '') {
        if (!filter_var($editUser['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address.';
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?');
            $stmt->execute([$editUser['email'], $id]);
            if ((int) $stmt->fetchColumn() > 0) {
                $errors[] = 'That email address is already in use.';
            }
        }
    }
    if ($editUser['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $editUser['phone'])) {
        $errors[] = 'Enter a valid phone number.';
    }
    if (!in_array($editUser['role'], ['admin', 'clerk', 'accountant'], true)) {
        $errors[] = 'Choose a valid role.';
    }
    if (!in_array($editUser['status'], ['active', 'inactive'], true)) {
        $errors[] = 'Choose a valid status.';
    }
    if ($isSelf && ($editUser['role'] !== 'admin' || $editUser['status'] !== 'active')) {
        $errors[] = 'You cannot change your own role or deactivate your own account.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'UPDATE users SET username = ?, full_name = ?, email = ?, phone = ?, role = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
        );
        $stmt->execute([
            $editUser['username'],
            $editUser['full_name'],
            $editUser['email'] !== '' ? $editUser['email'] : null,
            $editUser['phone'] !== '' ? $editUser['phone'] : null,
            $editUser['role'],
            $editUser['status'],
            $id,
        ]);
        log_activity('update', 'users', 'Updated user ' . $editUser['username']);
        set_flash('success', 'User account updated.');
        redirect('users/index.php');
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h2>Edit user</h2><p><?= e($editUser['full_name'] ?? '') ?></p></div>
    <a class="btn btn-light border btn-sm no-print" href="<?= e(url('users/index.php')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
</div>
<div class="row">
    <div class="col-lg-9">
        <?php $form_action = url('users/edit.php?id=' . $id); $is_edit = true; include __DIR__ . '/_form.php'; ?>
    </div>
    <div class="col-lg-3">
        <div class="alert alert-info">
            <strong><i class="fa-solid fa-key me-1"></i>Password</strong>
            <p class="mb-2 mt-2" style="font-size:.82rem">Passwords are not displayed. Use <em>Reset password</em> from the user list to set a new one.</p>
            <a class="btn btn-sm btn-light border w-100" href="<?= e(url('users/reset_password.php?id=' . $id)) ?>"><i class="fa-solid fa-key me-1"></i>Reset password</a>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
