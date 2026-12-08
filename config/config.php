<?php
/**
 * Tea Collection Management System
 * Core configuration: environment, paths, sessions and error handling.
 */

define('APP_ROOT', dirname(__DIR__));
define('APP_VERSION', '1.0.0');

/* ------------------------------------------------------------------
 |  Optional .env loader (local development only)
 |  On Vercel, environment variables are provided by the dashboard.
 * ------------------------------------------------------------------ */
$__envFile = APP_ROOT . '/.env';
if (is_file($__envFile) && is_readable($__envFile)) {
    foreach (file($__envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $__line) {
        $__line = trim($__line);
        if ($__line === '' || str_starts_with($__line, '#') || !str_contains($__line, '=')) {
            continue;
        }
        [$__key, $__value] = explode('=', $__line, 2);
        $__key = trim($__key);
        $__value = trim($__value);
        if ($__key === '') {
            continue;
        }
        if (strlen($__value) > 1) {
            $__first = $__value[0];
            $__last = $__value[strlen($__value) - 1];
            if (($__first === '"' && $__last === '"') || ($__first === "'" && $__last === "'")) {
                $__value = substr($__value, 1, -1);
            }
        }
        if (getenv($__key) === false) {
            putenv($__key . '=' . $__value);
            $_ENV[$__key] = $__value;
            $_SERVER[$__key] = $__value;
        }
    }
}
unset($__envFile, $__line, $__key, $__value, $__first, $__last);

/**
 * Read an environment variable with an optional default.
 */
function env(string $key, ?string $default = null): ?string
{
    $value = getenv($key);
    if ($value === false || $value === '') {
        return $default;
    }
    return $value;
}

/**
 * True when the application is running on Vercel (or a similar read-only host).
 */
function is_vercel(): bool
{
    return env('VERCEL') !== null || env('VERCEL_ENV') !== null || env('NOW_REGION') !== null;
}

/* ------------------------------------------------------------------
 |  Errors: never leak stack traces to the browser.
 * ------------------------------------------------------------------ */
$__debug = env('APP_DEBUG', '0') === '1';
error_reporting(E_ALL);
ini_set('display_errors', $__debug ? '1' : '0');
ini_set('log_errors', '1');
if (!is_vercel()) {
    $__logDir = APP_ROOT . '/storage/logs';
    if (!is_dir($__logDir)) {
        @mkdir($__logDir, 0775, true);
    }
    if (is_dir($__logDir) && is_writable($__logDir)) {
        ini_set('error_log', $__logDir . '/php-error.log');
    }
}
unset($__debug, $__logDir);

date_default_timezone_set(env('APP_TIMEZONE', 'Africa/Nairobi'));

/* ------------------------------------------------------------------
 |  Session: /tmp on serverless, storage/sessions locally.
 * ------------------------------------------------------------------ */
if (session_status() === PHP_SESSION_NONE) {
    $__savePath = is_vercel()
        ? rtrim(sys_get_temp_dir(), '/\\') . '/tea_sessions'
        : APP_ROOT . '/storage/sessions';

    if (!is_dir($__savePath)) {
        @mkdir($__savePath, 0775, true);
    }
    if (is_dir($__savePath) && is_writable($__savePath)) {
        session_save_path($__savePath);
    }

    $__https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || is_vercel();

    ini_set('session.use_strict_mode', '0');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    if ($__https) {
        ini_set('session.cookie_secure', '1');
    }
    session_name('TEACOLLECTSESS');
    session_start();
}
unset($__savePath, $__https);

/* ------------------------------------------------------------------
 |  URLs: works at localhost/tea_collection and at a Vercel root.
 * ------------------------------------------------------------------ */
function app_base_path(): string
{
    if (is_vercel()) {
        return '';
    }
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? (realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT']) : '';
    $appRoot = realpath(APP_ROOT) ?: APP_ROOT;
    $docRoot = rtrim(str_replace('\\', '/', $docRoot), '/');
    $appRoot = rtrim(str_replace('\\', '/', $appRoot), '/');

    if ($docRoot !== '' && $appRoot !== '' && str_starts_with($appRoot, $docRoot)) {
        $base = substr($appRoot, strlen($docRoot));
        return $base === '/' ? '' : rtrim($base, '/');
    }

    /*
     * Symlinked/junctioned installations (and some shared hosts) report a
     * DOCUMENT_ROOT that does not contain the physical project path. Fall
     * back to the request path, which still contains the public folder name.
     */
    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $folder = basename($appRoot);
    if ($folder !== '' && $scriptName !== '') {
        $pos = stripos($scriptName, '/' . $folder . '/');
        if ($pos !== false) {
            return substr($scriptName, 0, $pos + strlen($folder) + 1);
        }
    }

    return '';
}

define('BASE_PATH', app_base_path());

/**
 * Build an application URL, respecting the installation sub-directory.
 */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    if ($path === '') {
        return BASE_PATH === '' ? '/' : BASE_PATH . '/';
    }
    return (BASE_PATH === '' ? '' : BASE_PATH) . '/' . $path;
}

/**
 * Redirect and terminate.
 */
function redirect(string $path): void
{
    $target = preg_match('#^https?://#i', $path) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}
