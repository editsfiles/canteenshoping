<?php
require_once __DIR__ . '/../bootstrap.php';
api_bootstrap();

include("../../php/db.php");

$input = json_decode(file_get_contents('php://input'), true);
$userId = $input['user_id'] ?? $_POST['user_id'] ?? null;
$token = api_get_token($input);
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

// Validate the signed API token before allowing profile changes.
if (!api_validate_user_token($conn, $userId, $token)) {
    api_json_error('Unauthorized: invalid or expired credentials.', 401);
    exit;
}


$update = $conn->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
$update->bind_param("ssi", $name, $phone, $userId);
if ($update->execute()) {
    echo json_encode(['success' => true, 'message' => 'Profile updated successfully', 'data' => null]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update profile', 'data' => null]);
}
$update->close();
?>
