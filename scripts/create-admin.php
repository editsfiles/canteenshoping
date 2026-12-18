<?php
/**
 * Create the first admin account from the command line.
 *
 * Usage:
 *   ADMIN_INITIAL_PASSWORD='use-a-unique-password' php scripts/create-admin.php admin
 *
 * Set ADMIN_INITIAL_PASSWORD temporarily in the shell or private .env file.
 * This script must never be exposed through the web server.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not found.\n");
}

require_once __DIR__ . '/../php/db.php';

$username = trim((string)($argv[1] ?? ''));
$password = (string)(getenv('ADMIN_INITIAL_PASSWORD') ?: '');

if ($username === '' || strlen($username) > 100) {
    fwrite(STDERR, "Usage: ADMIN_INITIAL_PASSWORD='...' php scripts/create-admin.php <username>\n");
    exit(2);
}

if (strlen($password) < 12) {
    fwrite(STDERR, "ADMIN_INITIAL_PASSWORD must contain at least 12 characters.\n");
    exit(2);
}

$check = $conn->prepare("SELECT id FROM admins WHERE username = ? LIMIT 1");
if (!$check) {
    fwrite(STDERR, "Could not read the admins table. Import the database schema first.\n");
    exit(1);
}
$check->bind_param('s', $username);
$check->execute();
$existing = $check->get_result()->fetch_assoc();
$check->close();

if ($existing) {
    fwrite(STDERR, "That administrator username already exists.\n");
    exit(1);
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$insert = $conn->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
if (!$insert) {
    fwrite(STDERR, "Could not prepare administrator creation.\n");
    exit(1);
}
$insert->bind_param('ss', $username, $passwordHash);

if (!$insert->execute()) {
    fwrite(STDERR, "Administrator could not be created.\n");
    exit(1);
}

$insert->close();
fwrite(STDOUT, "Administrator account created successfully. Remove ADMIN_INITIAL_PASSWORD from the environment now.\n");
