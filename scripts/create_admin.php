<?php
/**
 * Create or reset an administrator from the command line.
 *
 * Usage:
 *   ADMIN_USERNAME=admin ADMIN_PASSWORD='use-a-long-unique-password' php scripts/create_admin.php
 *
 * This script intentionally refuses web requests and never prints the password.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not found.\n");
}

require_once __DIR__ . '/../php/db.php';

$username = trim((string)(getenv('ADMIN_USERNAME') ?: ''));
$password = (string)(getenv('ADMIN_PASSWORD') ?: '');

if ($username === '' || strlen($username) > 100 || strlen($password) < 14) {
    fwrite(STDERR, "Set ADMIN_USERNAME and ADMIN_PASSWORD. Use a unique password of at least 14 characters.\n");
    exit(2);
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);
if ($passwordHash === false) {
    fwrite(STDERR, "Could not hash the administrator password.\n");
    exit(1);
}

$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO admins (username, password, created_at)
     VALUES (?, ?, NOW())
     ON DUPLICATE KEY UPDATE password = VALUES(password)"
);

if (!$stmt) {
    error_log('Admin setup statement failed: ' . mysqli_error($conn));
    fwrite(STDERR, "Could not prepare administrator setup. Check the database schema.\n");
    exit(1);
}

mysqli_stmt_bind_param($stmt, 'ss', $username, $passwordHash);
$ok = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

if (!$ok) {
    fwrite(STDERR, "Administrator setup failed. Check the application logs.\n");
    exit(1);
}

fwrite(STDOUT, "Administrator account created or password updated successfully.\n");
