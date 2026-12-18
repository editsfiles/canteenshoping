<?php

date_default_timezone_set('Asia/Kolkata');

// Load a local .env file before initializing sessions or database configuration.
$envPath = __DIR__ . '/../.env';
if (is_file($envPath) && is_readable($envPath)) {
    $envLines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($envLines ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value, " \\t\\n\\r\\0\\x0B\\\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}

$appEnv = strtolower((string)(getenv('APP_ENV') ?: 'local'));

// Short-lived, HttpOnly sessions; honor HTTPS when running behind a reverse proxy.
if (session_status() === PHP_SESSION_NONE) {
    $sessionLifetime = (int)(getenv('SESSION_LIFETIME_SECONDS') ?: 7200);
    $sessionLifetime = max(900, min($sessionLifetime, 86400));
    $isHttps = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0])) === 'https');

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

$url = getenv('DATABASE_URL') ?: getenv('MYSQL_URL');
$host = getenv('DB_HOST') ?: '127.0.0.1';
$user = getenv('DB_USER') ?: ($appEnv === 'production' ? '' : 'root');
$pass = (string)(getenv('DB_PASSWORD') ?: '');
$name = getenv('DB_NAME') ?: 'canteen_db';
$port = (int)(getenv('DB_PORT') ?: 3306);
$ssl = false;

if ($url) {
    $p = parse_url($url);
    if (!empty($p['host'])) $host = $p['host'];
    if (!empty($p['user'])) $user = $p['user'];
    if (isset($p['pass'])) $pass = urldecode($p['pass']);
    if (!empty($p['path'])) $name = ltrim($p['path'], '/');
    if (!empty($p['port'])) $port = (int)$p['port'];
    if (!empty($p['query'])) {
        parse_str($p['query'], $q);
        $ssl = isset($q['ssl-mode']) && strtoupper($q['ssl-mode']) === 'REQUIRED';
    }
}

if ($appEnv === 'production' && !$url && ($user === '' || $pass === '')) {
    error_log('Database configuration is incomplete for production.');
    http_response_code(503);
    exit('Service temporarily unavailable.');
}

mysqli_report(MYSQLI_REPORT_OFF);
$conn = false;
$error = '';

// Cloud database connection with SSL when requested.
if ($ssl) {
    $db = mysqli_init();
    if ($db) {
        mysqli_ssl_set($db, null, null, null, null, null);
        $ok = @mysqli_real_connect($db, $host, $user, $pass, $name, $port, null, MYSQLI_CLIENT_SSL);
        if ($ok) {
            $conn = $db;
        } else {
            $error = mysqli_connect_error() ?: 'SSL connection failed';
        }
    }
}

// Normal TCP connection.
if (!$conn && !$ssl) {
    $conn = @mysqli_connect($host, $user, $pass, $name, $port);
    if (!$conn) {
        $error = mysqli_connect_error() ?: $error ?: 'Database connection failed';
    }
}

if (!$conn) {
    error_log('Database connection failed: ' . ($error ?: mysqli_connect_error() ?: 'unknown error'));
    http_response_code(503);
    exit('Database temporarily unavailable. Please try again later.');
}

mysqli_set_charset($conn, 'utf8mb4');
@mysqli_query($conn, "SET time_zone = '+05:30'");

// Optional 30-day remember-me restoration. Signing is environment-backed.
require_once __DIR__ . '/api_tokens.php';
if ($conn && empty($_SESSION['user_id']) && !empty($_COOKIE['canteen_student_auth'])) {
    $authParts = explode(':', (string)$_COOKIE['canteen_student_auth'], 2);
    $cUserId = (int)($authParts[0] ?? 0);

    if ($cUserId > 0) {
        $cStmt = mysqli_prepare($conn, "SELECT id, name, email, password FROM users WHERE id = ? LIMIT 1");
        if ($cStmt) {
            mysqli_stmt_bind_param($cStmt, 'i', $cUserId);
            mysqli_stmt_execute($cStmt);
            $cRes = mysqli_stmt_get_result($cStmt);
            if ($cRow = mysqli_fetch_assoc($cRes)) {
                $expectedToken = canteen_create_api_token($cUserId, (string)$cRow['password']);
                if ($expectedToken !== null && hash_equals($expectedToken, (string)$_COOKIE['canteen_student_auth'])) {
                    $_SESSION['user_id'] = (int)$cRow['id'];
                    $_SESSION['user_name'] = $cRow['name'];
                    $_SESSION['name'] = $cRow['name'];
                    $_SESSION['user_email'] = $cRow['email'];
                }
            }
            mysqli_stmt_close($cStmt);
        }
    }
}
?>
