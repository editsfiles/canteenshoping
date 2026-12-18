<?php
/**
 * Shared signing for Android/API tokens and the optional remember-me cookie.
 *
 * APP_TOKEN_SECRET must be random and at least 32 characters.
 * The public token format remains user_id:signature for app compatibility.
 */
function canteen_token_secret(): string
{
    $secret = trim((string)(getenv('APP_TOKEN_SECRET') ?: ''));
    return strlen($secret) >= 32 ? $secret : '';
}

function canteen_create_user_token_signature(int $userId, string $passwordHash): ?string
{
    $secret = canteen_token_secret();
    if ($userId <= 0 || $passwordHash === '' || $secret === '') {
        return null;
    }

    return hash_hmac('sha256', (string)$userId . $passwordHash, $secret);
}

function canteen_create_api_token(int $userId, string $passwordHash): ?string
{
    $signature = canteen_create_user_token_signature($userId, $passwordHash);
    return $signature === null ? null : $userId . ':' . $signature;
}

function canteen_verify_api_token(int $userId, string $passwordHash, string $token): bool
{
    $expected = canteen_create_api_token($userId, $passwordHash);
    return $expected !== null && $token !== '' && hash_equals($expected, $token);
}

function canteen_is_https_request(): bool
{
    $https = strtolower((string)($_SERVER['HTTPS'] ?? ''));
    $forwarded = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
    return ($https !== '' && $https !== 'off') || $forwarded === 'https';
}
