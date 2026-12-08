<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/auth.php';

require_role('admin');

$page_title = 'Create User';
$active_menu = 'users';
$errors = [];
$editUser = [
    'username' => '',
    'full_name' => '',
    'email' => '',
    'phone' => '',
    'role' => 'clerk',
    'status' => 'active',
];

if (is_post()) {
    verify_csrf();
    $editUser = [
        'username' => (string) post('username'),
        'full_name' => (string) post('full_name'),
        'email' => (string) post('email'),
        'phone' => (string) post('phone'),
        'role' => (string) post('role'),
        'status' => (string) post('status'),
    ];
    $password = (string) post('password');
    $confirm = (string) post('password_confirm');

    if ($editUser['username'] === '' || strlen($editUser['username']) > 50) {
        $errors[] = 'Username is required (maximum 50 characters).';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
        $stmt->execute([$editUser['username']]);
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
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
            $stmt->execute([$editUser['email']]);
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
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must be at least 8 characters and contain a letter and a number.';
    } elseif ($password !== $confirm) {
        $errors[] = 'The password confirmation does not match.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO users (username, email, password_hash, full_name, role, phone, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $editUser['username'],
            $editUser['email'] !== '' ? $editUser['email'] : null,
            password_hash($password, PASSWORD_DEFAULT),
            $editUser['full_name'],
            $editUser['role'],
            $editUser['phone'] !== '' ? $editUser['phone'] : null,
            $editUser['status'],
        ]);
        log_activity('create', 'users', 'Created user ' . $editUser['username'] . ' (' . $editUser['role'] . ')');
        set_flash('success', 'User account created.');
        redirect('users/index.php');
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h2>Create user account</h2><p>Assign an access role to a member of staff.</p></div>
    <a class="btn btn-light border btn-sm no-print" href="<?= e(url('users/index.php')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
</div>
<div class="row"><div class="col-lg-9"><?php $form_action = url('users/create.php'); $is_edit = false; include __DIR__ . '/_form.php'; ?></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
