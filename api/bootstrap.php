<?php
/**
 * Shared REST API bootstrap.
 * Browser origins must be explicitly allow-listed in CORS_ALLOWED_ORIGINS.
 */
function api_bootstrap(): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    header('Vary: Origin');

    $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    $allowedOrigins = array_values(array_filter(array_map(
        'trim',
        explode(',', (string)(getenv('CORS_ALLOWED_ORIGINS') ?: ''))
    )));

    if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

function api_create_user_token(int $userId, string $passwordHash): ?string
{
    $secret = (string)(getenv('API_TOKEN_SECRET') ?: '');
    if ($secret === '' || $userId <= 0 || $passwordHash === '') {
        return null;
    }

    return $userId . ':' . hash_hmac('sha256', (string)$userId . $passwordHash, $secret);
}

function api_validate_user_token(mysqli $conn, $userId, $token): bool
{
    $userId = (int)$userId;
    $token = (string)$token;
    if ($userId <= 0 || $token === '') return false;

    $stmt = mysqli_prepare($conn, 'SELECT password FROM users WHERE id = ? LIMIT 1');
    if (!$stmt) return false;

    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    if (!$user) return false;
    $expected = api_create_user_token($userId, (string)$user['password']);
    return $expected !== null && hash_equals($expected, $token);
}

function api_json_error(string $message, int $status = 400): void
{
    http_response_code($status);
    echo json_encode(['success' => false, 'message' => $message, 'data' => null]);
}
