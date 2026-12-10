<?php
/**
 * Database connection (PDO) for MySQL/MariaDB and PostgreSQL/Supabase.
 *
 * Environment variables (Vercel / hosting):
 *   DB_DRIVER  mysql | pgsql
 *   DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, DB_SSLMODE
 *   DATABASE_URL (optional; e.g. postgres://user:pass@host:5432/db?sslmode=require)
 */

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit('Not found');
}

$driver = strtolower((string) env('DB_DRIVER', 'mysql'));
$host = (string) env('DB_HOST', '127.0.0.1');
$port = (string) env('DB_PORT', $driver === 'pgsql' ? '5432' : '3306');
$name = (string) env('DB_NAME', $driver === 'pgsql' ? 'postgres' : 'tea_collection_db');
$user = (string) env('DB_USER', $driver === 'pgsql' ? 'postgres' : 'root');
$pass = (string) env('DB_PASS', '');
$sslmode = env('DB_SSLMODE');

/* DATABASE_URL is used as a fallback / override. */
$databaseUrl = env('DATABASE_URL');
if ($databaseUrl) {
    $parts = parse_url($databaseUrl);
    if (is_array($parts)) {
        $scheme = strtolower($parts['scheme'] ?? '');
        if (in_array($scheme, ['postgres', 'postgresql', 'pgsql'], true)) {
            $driver = 'pgsql';
        } elseif (in_array($scheme, ['mysql', 'mariadb'], true)) {
            $driver = 'mysql';
        }
        if (!empty($parts['host'])) {
            $host = $parts['host'];
        }
        if (!empty($parts['port'])) {
            $port = (string) $parts['port'];
        }
        if (!empty($parts['user'])) {
            $user = rawurldecode($parts['user']);
        }
        if (isset($parts['pass'])) {
            $pass = rawurldecode($parts['pass']);
        }
        if (!empty($parts['path'])) {
            $name = ltrim($parts['path'], '/');
        }
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $query);
            if (!empty($query['sslmode'])) {
                $sslmode = (string) $query['sslmode'];
            }
        }
    }
}

if ($driver !== 'pgsql') {
    $driver = 'mysql';
}

/* Supabase and other hosted Postgres providers normally require SSL. */
if ($driver === 'pgsql' && ($sslmode === null || $sslmode === '')) {
    if (str_contains($host, 'supabase') || str_contains($host, 'neon.tech') || str_contains($host, 'render.com')) {
        $sslmode = 'require';
    }
}

/* Build the DSN. */
if ($driver === 'pgsql') {
    $dsn = "pgsql:host={$host};port={$port};dbname={$name}";
    if ($sslmode !== null && $sslmode !== '') {
        $dsn .= ";sslmode={$sslmode}";
    }
} else {
    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
}

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    // Native prepares are preferred. Set DB_EMULATE_PREPARES=1 when the host
    // uses a transaction pooler that cannot keep server-side statements.
    PDO::ATTR_EMULATE_PREPARES   => env('DB_EMULATE_PREPARES') === '1',
    PDO::ATTR_STRINGIFY_FETCHES  => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    error_log('[TeaCMS] Database connection failed: ' . $e->getMessage());

    http_response_code(500);
    $isLocal = !is_vercel();
    $message = $isLocal
        ? 'The database connection could not be established. Start MySQL in XAMPP and check config/database.php.'
        : 'The database connection could not be established. Check the DB_* environment variables in Vercel.';

    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Database unavailable</title>'
        . '<style>body{font-family:system-ui,Segoe UI,Arial,sans-serif;background:#f2f7f2;color:#1f2937;display:grid;place-items:center;min-height:100vh;margin:0}'
        . '.box{max-width:540px;background:#fff;border:1px solid #d7e5d7;border-radius:14px;padding:32px;box-shadow:0 8px 30px rgba(20,83,45,.08)}'
        . 'h1{font-size:1.35rem;color:#14532d;margin:0 0 12px}p{line-height:1.6}code{background:#eef6ee;padding:2px 6px;border-radius:4px}'
        . 'a{color:#15803d}</style></head><body><div class="box"><h1>Database unavailable</h1><p>'
        . htmlspecialchars($message, ENT_QUOTES, 'UTF-8')
        . '</p>'
        . ($isLocal
            ? '<p>Read the <a href="' . htmlspecialchars(url('README.md'), ENT_QUOTES, 'UTF-8') . '">README</a> for setup instructions.</p>'
            : '<p>Add the required variables under <strong>Project Settings &rarr; Environment Variables</strong>, then redeploy.</p>')
        . '</div></body></html>';
    exit;
}