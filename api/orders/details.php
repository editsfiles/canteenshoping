<?php
require_once __DIR__ . '/../bootstrap.php';
api_bootstrap();

include("../../php/db.php");

$input = json_decode(file_get_contents('php://input'), true);
$userId = $input['user_id'] ?? $_GET['user_id'] ?? null;
$token = api_get_token($input);
$orderId = $input['order_id'] ?? $_GET['order_id'] ?? null;

if (!$userId || !$token || !$orderId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Missing credentials or order ID', 'data' => null]);
    exit;
}

// Validate the signed API token before returning customer data.
if (!api_validate_user_token($conn, $userId, $token)) {
    api_json_error('Unauthorized: invalid or expired credentials.', 401);
    exit;
}


// Fetch Order Items
$stmt = $conn->prepare("
    SELECT oi.id, oi.product_id, oi.quantity, oi.price, p.name as product_name, p.image_url 
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ? AND (SELECT user_id FROM orders WHERE id = ?) = ?
");
$stmt->bind_param("iii", $orderId, $orderId, $userId);
$stmt->execute();
$result = $stmt->get_result();

$items = [];
while ($row = $result->fetch_assoc()) {
    $items[] = [
        'id' => (int)$row['id'],
        'product_id' => (int)$row['product_id'],
        'product_name' => $row['product_name'],
        'quantity' => (int)$row['quantity'],
        'price' => (float)$row['price'],
        'image_url' => $row['image_url']
    ];
}
$stmt->close();

echo json_encode([
    'success' => true,
    'message' => 'Order details fetched successfully',
    'data' => [
        'order_id' => (int)$orderId,
        'items' => $items
    ]
]);
?>
