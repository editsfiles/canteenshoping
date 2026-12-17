<?php
require_once __DIR__ . '/../bootstrap.php';
api_bootstrap();

include("../../php/db.php");

$input = json_decode(file_get_contents('php://input'), true);
$userId = $input['user_id'] ?? $_GET['user_id'] ?? null;
$token = api_get_token($input);

if (!$userId || !$token) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Missing credentials', 'data' => null]);
    exit;
}

if (!api_validate_user_token($conn, $userId, $token)) {
    api_json_error('Unauthorized: invalid or expired credentials.', 401);
    exit;
}

$stmt = $conn->prepare("SELECT id, name, email, phone FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $userId);
$stmt->execute();
$res = $stmt->get_result();

if ($res && $res->num_rows === 1) {
    $user = $res->fetch_assoc();

    echo json_encode([
        'success' => true,
        'message' => 'Profile fetched successfully',
        'data' => [
            'id' => (int)$user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'phone' => $user['phone'] ?? ''
        ]
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'User not found', 'data' => null]);
}
$stmt->close();
?>
