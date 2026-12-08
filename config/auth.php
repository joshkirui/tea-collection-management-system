<?php
/**
 * Authentication and role-based access control.
 */

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit('Not found');
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']['id']);
}

function user_role(): string
{
    return (string) ($_SESSION['user']['role'] ?? '');
}

function has_role($roles): bool
{
    $roles = is_array($roles) ? $roles : [$roles];
    return in_array(user_role(), $roles, true);
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Please sign in to continue.');
        redirect('login.php');
    }
}

function require_role($roles): void
{
    require_login();
    if (!has_role($roles)) {
        set_flash('danger', 'You do not have permission to access that page.');
        redirect('dashboard.php');
    }
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'        => (int) $user['id'],
        'username'  => $user['username'],
        'full_name' => $user['full_name'],
        'email'     => $user['email'] ?? '',
        'role'      => $user['role'],
    ];
    $_SESSION['login_time'] = time();
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
    }
    session_destroy();
}

/**
 * Redirect an authenticated user to the dashboard.
 */
function guest_only(): void
{
    if (is_logged_in()) {
        redirect('dashboard.php');
    }
}
