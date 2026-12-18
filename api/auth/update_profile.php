<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); 
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . "/../../php/db.php";
require_once __DIR__ . "/../../php/api_tokens.php";

$input = json_decode(file_get_contents('php://input'), true);
$userId = $input['user_id'] ?? $_POST['user_id'] ?? null;
$token = $input['token'] ?? $_POST['token'] ?? null;
$name = trim($input['name'] ?? $_POST['name'] ?? '');
$phone = trim($input['phone'] ?? $_POST['phone'] ?? '');

if (!$userId || !$token) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Missing credentials', 'data' => null]);
    exit;
}

if (empty($name)) {
    echo json_encode(['success' => false, 'message' => 'Name cannot be empty', 'data' => null]);
    exit;
}

// Validate Token
$stmt = $conn->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $userId);
$stmt->execute();
$res = $stmt->get_result();
if ($res && $res->num_rows === 1) {
    $user = $res->fetch_assoc();
    
    if (!canteen_verify_api_token((int)$userId, (string)$user['password'], (string)$token)) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized: Invalid token', 'data' => null]);
        exit;
    }
} else {
    echo json_encode(['success' => false, 'message' => 'User not found', 'data' => null]);
    exit;
}
$stmt->close();

$update = $conn->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
$update->bind_param("ssi", $name, $phone, $userId);
if ($update->execute()) {
    echo json_encode(['success' => true, 'message' => 'Profile updated successfully', 'data' => null]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update profile', 'data' => null]);
}
$update->close();
?>
