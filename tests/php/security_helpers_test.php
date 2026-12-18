<?php
require_once __DIR__ . '/../../php/api_tokens.php';
require_once __DIR__ . '/../../php/passwords.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
    fwrite(STDOUT, "PASS: {$message}\n");
}

putenv('APP_TOKEN_SECRET');
check(canteen_create_api_token(7, 'stored-hash') === null, 'tokens are disabled without an application secret');

putenv('APP_TOKEN_SECRET=' . str_repeat('a', 64));
$token = canteen_create_api_token(7, 'stored-hash');
check(is_string($token) && str_starts_with($token, '7:'), 'API token keeps the compatible user-id prefix');
check(canteen_verify_api_token(7, 'stored-hash', $token), 'valid token is accepted');
check(!canteen_verify_api_token(8, 'stored-hash', $token), 'token cannot be reused for another user');
check(!canteen_verify_api_token(7, 'changed-hash', $token), 'token is invalidated when the password hash changes');
check(!canteen_verify_api_token(7, 'stored-hash', '7:invalid'), 'invalid token is rejected');

$account = [
    'id' => 7,
    'password' => password_hash('Correct-Password-2026', PASSWORD_DEFAULT)
];
check(
    canteen_verify_and_upgrade_password(null, $account, 'Correct-Password-2026', 'users'),
    'modern password hashes verify without a database write'
);
check(
    !canteen_verify_and_upgrade_password(null, $account, 'wrong-password', 'users'),
    'incorrect passwords are rejected'
);

fwrite(STDOUT, "All security helper tests passed.\n");
