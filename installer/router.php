<?php
/**
 * Router for the portable Windows build (PHP built-in web server).
 *
 * Returning false lets the built-in server handle normal PHP files and
 * static assets. Sensitive files and folders are blocked explicitly.
 */
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($uri, PHP_URL_PATH);
if (!is_string($path) || $path === '') {
    $path = '/';
}
$path = rawurldecode($path);

// The database error page links to the installation README; allow that
// one file while keeping every other markdown/secret file private.
if (strcasecmp($path, '/README.md') === 0) {
    return false;
}

$blocked = preg_match('#(^|/)\.#', $path)
    || preg_match('#^/(?:storage|database|docs|installer|dist)(?:/|$)#i', $path)
    || preg_match('#\.(?:env|sql|log|ini|lock|md|bak|old|orig|sh|bat|cmd|ps1|py|cs|iss|zip|7z|tar|gz)$#i', $path);

if ($blocked) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not found';
    return true;
}

return false;
