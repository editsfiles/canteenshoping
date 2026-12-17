<?php

date_default_timezone_set('Asia/Kolkata');

// Use a bounded server-side session. Production cookies are HTTPS-only.
if (session_status() === PHP_SESSION_NONE) {
    $sessionLifetime = max(900, (int)(getenv('SESSION_LIFETIME') ?: 28800));
    $isSecureRequest = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    ini_set('session.gc_maxlifetime', (string)$sessionLifetime);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isSecureRequest,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Load local .env if present (kept out of git to prevent secret leaks)
$envPath = __DIR__ . '/../.env';
if (file_exists($envPath)) {
    $envLines = @file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($envLines) {
        foreach ($envLines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') continue;
            if (strpos($line, '=') !== false) {
                list($k, $v) = explode('=', $line, 2);
                $k = trim($k);
                $v = trim($v, " \t\n\r\0\x0B\"'");
                if (!getenv($k)) {
                    putenv("$k=$v");
                    $_ENV[$k] = $v;
                    $_SERVER[$k] = $v;
                }
            }
        }
    }
}

$url = getenv('DATABASE_URL') ?: getenv('MYSQL_URL');
$host = getenv('DB_HOST') ?: '';
$user = getenv('DB_USER') ?: '';
$pass = getenv('DB_PASSWORD') ?: '';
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

if (!$url && ($host === '' || $user === '')) {
    http_response_code(500);
    error_log('Database configuration missing: set DATABASE_URL or DB_HOST and DB_USER.');
    die('Database is not configured. Set DATABASE_URL or DB_HOST, DB_USER, DB_PASSWORD and DB_NAME.');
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
if (!$conn) {
    $conn = @mysqli_connect($host, $user, $pass, $name, $port);
    if (!$conn) {
        $error = mysqli_connect_error() ?: $error ?: 'Database connection failed';
    }
}

if (!$conn) {
    http_response_code(500);
    $finalError = mysqli_connect_error() ?: $error ?: 'Database connection failed';
    error_log('Database connection failed: ' . $finalError);
    die('Database connection failed. Check the server configuration and application logs.');
}

mysqli_set_charset($conn, 'utf8mb4');
@mysqli_query($conn, "SET time_zone = '+05:30'");

// Auto-migrate schema updates if missing on live deployments (e.g. Render)
if ($conn) {
    // 1. Ensure users columns
    $uCols = @mysqli_query($conn, "SHOW COLUMNS FROM users");
    if ($uCols) {
        $uFields = [];
        while ($r = mysqli_fetch_assoc($uCols)) {
            $uFields[] = $r['Field'];
        }
        if (!in_array('phone', $uFields)) {
            @mysqli_query($conn, "ALTER TABLE users ADD COLUMN phone VARCHAR(20) DEFAULT NULL AFTER email");
        }
    }

    // 2. Ensure orders columns
    $oCols = @mysqli_query($conn, "SHOW COLUMNS FROM orders");
    if ($oCols) {
        $oFields = [];
        while ($r = mysqli_fetch_assoc($oCols)) {
            $oFields[] = $r['Field'];
        }
        if (!in_array('upi_id', $oFields)) {
            @mysqli_query($conn, "ALTER TABLE orders ADD COLUMN upi_id VARCHAR(100) DEFAULT '9952611859@slc' AFTER payment_method");
        }
        if (!in_array('bank_utr', $oFields)) {
            @mysqli_query($conn, "ALTER TABLE orders ADD COLUMN bank_utr VARCHAR(100) DEFAULT NULL AFTER payment_id");
        }
        if (!in_array('merchant_order_id', $oFields)) {
            @mysqli_query($conn, "ALTER TABLE orders ADD COLUMN merchant_order_id VARCHAR(255) DEFAULT NULL AFTER bank_utr");
        }
        if (!in_array('food_status', $oFields)) {
            @mysqli_query($conn, "ALTER TABLE orders ADD COLUMN food_status VARCHAR(50) NOT NULL DEFAULT 'Preparing' AFTER status");
        }
        if (!in_array('qr_code', $oFields)) {
            @mysqli_query($conn, "ALTER TABLE orders ADD COLUMN qr_code MEDIUMTEXT DEFAULT NULL AFTER upi_id");
        }
        if (!in_array('refund_status', $oFields)) {
            @mysqli_query($conn, "ALTER TABLE orders ADD COLUMN refund_status VARCHAR(100) DEFAULT NULL AFTER order_date");
        }
        if (!in_array('refund_notes', $oFields)) {
            @mysqli_query($conn, "ALTER TABLE orders ADD COLUMN refund_notes VARCHAR(255) DEFAULT NULL AFTER refund_status");
        }
    }
}

// Permanent Session Restorer: Auto-login from persistent cookie if session was cleared
if ($conn && empty($_SESSION['user_id']) && !empty($_COOKIE['canteen_student_auth'])) {
    $authParts = explode(':', $_COOKIE['canteen_student_auth'], 2);
    if (count($authParts) === 2) {
        $cUserId = (int)$authParts[0];
        $cToken  = $authParts[1];
        if ($cUserId > 0 && !empty($cToken) && (getenv('REMEMBER_ME_SECRET') ?: '') !== '') {
            $cStmt = @mysqli_prepare($conn, "SELECT id, name, email, password FROM users WHERE id = ? LIMIT 1");
            if ($cStmt) {
                mysqli_stmt_bind_param($cStmt, "i", $cUserId);
                mysqli_stmt_execute($cStmt);
                $cRes = mysqli_stmt_get_result($cStmt);
                if ($cRow = mysqli_fetch_assoc($cRes)) {
                    $expectedToken = hash_hmac('sha256', (string)$cRow['id'] . (string)$cRow['password'], getenv('REMEMBER_ME_SECRET'));
                    if (hash_equals($expectedToken, $cToken)) {
                        $_SESSION['user_id']    = (int)$cRow['id'];
                        $_SESSION['user_name']  = $cRow['name'];
                        $_SESSION['name']       = $cRow['name'];
                        $_SESSION['user_email'] = $cRow['email'];
                    }
                }
                mysqli_stmt_close($cStmt);
            }
        }
    }
}
?>
