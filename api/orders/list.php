<?php
require_once __DIR__ . '/../bootstrap.php';
api_bootstrap();

// Adjust include path since we are in api/orders/
include("../../php/db.php");

$input = json_decode(file_get_contents('php://input'), true);
$userId = $input['user_id'] ?? $_GET['user_id'] ?? null;
$token = api_get_token($input);

if (!$userId || !$token) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Missing credentials', 'data' => null]);
    exit;
}

// Validate the signed API token before returning customer data.
if (!api_validate_user_token($conn, $userId, $token)) {
    api_json_error('Unauthorized: invalid or expired credentials.', 401);
    exit;
}


$stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$orders = [];
while ($row = mysqli_fetch_assoc($result)) {
    $order = [
        'id' => (int)$row['id'],
        'total_amount' => (float)$row['total_amount'],
        'payment_method' => $row['payment_method'],
        'status' => $row['status'],
        'food_status' => $row['food_status'] ?? 'Preparing',
        'order_date' => $row['order_date'] ?? $row['created_at'] ?? ''
    ];
    $orders[] = $order;
}
mysqli_stmt_close($stmt);

echo json_encode([
    'success' => true,
    'message' => 'Orders fetched successfully',
    'data' => [
        'orders' => $orders
    ]
]);
