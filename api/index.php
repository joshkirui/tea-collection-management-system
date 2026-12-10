<?php
/**
 * Vercel entrypoint / front controller.
 *
 * Every request is routed here by vercel.json. The router serves the
 * application's public PHP pages and static assets, while blocking
 * configuration, database, storage and include files.
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($uri, PHP_URL_PATH);
$path = is_string($path) ? rawurldecode($path) : '/';
$path = str_replace('\\', '/', $path);
$path = preg_replace('#/+#', '/', $path) ?? '/';
$relative = ltrim($path, '/');

/* Normalise a trailing slash (except the site root). */
if ($relative !== '' && str_ends_with($relative, '/')) {
    $relative = rtrim($relative, '/');
}

/* Reject traversal, null bytes and dotfiles outright. */
$invalidPath = str_contains($relative, '..')
    || str_contains($relative, "\0")
    || preg_match('#(^|/)\.#', $relative) === 1;

if ($invalidPath) {
    http_response_code(400);
    exit('Bad request');
}

function send_404(): void
{
    http_response_code(404);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Page not found</title>'
        . '<style>body{font-family:system-ui,Segoe UI,Arial,sans-serif;background:#f2f7f2;color:#1f2937;display:grid;place-items:center;min-height:100vh;margin:0}'
        . '.box{max-width:460px;background:#fff;border:1px solid #d7e5d7;border-radius:14px;padding:32px;text-align:center;box-shadow:0 8px 30px rgba(20,83,45,.08)}'
        . 'h1{color:#14532d;font-size:1.3rem;margin:0 0 10px}p{line-height:1.6}a{color:#15803d}</style></head>'
        . '<body><div class="box"><h1>Page not found</h1>'
        . '<p>The page you requested does not exist.</p>'
        . '<p><a href="/dashboard.php">Return to the dashboard</a></p></div></body></html>';
    exit;
}

function send_file(string $file): void
{
    $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $types = [
        'css'   => 'text/css; charset=UTF-8',
        'js'    => 'application/javascript; charset=UTF-8',
        'json'  => 'application/json; charset=UTF-8',
        'png'   => 'image/png',
        'jpg'   => 'image/jpeg',
        'jpeg'  => 'image/jpeg',
        'gif'   => 'image/gif',
        'webp'  => 'image/webp',
        'svg'   => 'image/svg+xml',
        'ico'   => 'image/x-icon',
        'woff'  => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf'   => 'font/ttf',
        'txt'   => 'text/plain; charset=UTF-8',
    ];
    if (!isset($types[$extension])) {
        send_404();
    }
    header('Content-Type: ' . $types[$extension]);
    header('Cache-Control: public, max-age=86400');
    header('Content-Length: ' . (string) filesize($file));
    readfile($file);
    exit;
}

/* Root -> landing page. */
if ($relative === '') {
    $relative = 'index.php';
}

/* API and non-public folders can never be requested directly. */
$blocked = ['api', 'config', 'includes', 'database', 'storage', 'docs'];
$first = strtolower(explode('/', $relative)[0]);
if (in_array($first, $blocked, true) || preg_match('#\.(env|md|sql|log|ini|json|lock|yml|yaml)$#i', $relative)) {
    send_404();
}

$file = realpath($root . '/' . $relative);
$rootReal = realpath($root);

if ($file === false || $rootReal === false || !str_starts_with(str_replace('\\', '/', $file), str_replace('\\', '/', $rootReal) . '/')) {
    send_404();
}

if (is_dir($file)) {
    $file = realpath($file . '/index.php');
    if ($file === false) {
        send_404();
    }
}

$extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

/* Static assets and uploaded images. */
if (str_starts_with(str_replace('\\', '/', $file), str_replace('\\', '/', $rootReal) . '/assets/')) {
    send_file($file);
}

/* Only PHP pages in the public module folders may execute. */
$allowedTop = ['index.php', 'login.php', 'dashboard.php'];
$allowedDirs = ['auth', 'farmers', 'centers', 'collections', 'quality', 'deductions', 'payments', 'reports', 'users', 'logs', 'settings'];

$relativeFile = str_replace('\\', '/', substr($file, strlen($rootReal) + 1));
$segments = explode('/', $relativeFile);
$isAllowed = $extension === 'php' && (
    (count($segments) === 1 && in_array($segments[0], $allowedTop, true))
    || (count($segments) === 2 && in_array(strtolower($segments[0]), $allowedDirs, true))
);

if (!$isAllowed) {
    send_404();
}

/* Execute the PHP page with the expected script metadata. */
$_SERVER['SCRIPT_NAME'] = '/' . $relativeFile;
$_SERVER['SCRIPT_FILENAME'] = $file;
$_SERVER['PHP_SELF'] = '/' . $relativeFile;

chdir(dirname($file));
require $file;
