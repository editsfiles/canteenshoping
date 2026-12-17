<?php
require_once __DIR__ . '/../bootstrap.php';
api_bootstrap();


include("../../php/db.php");

// The user ID is bound to a signed, expiring token and is checked server-side.
$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data) || !isset($data['user_id']) || !isset($data['items']) || !is_array($data['items']) || empty($data['items'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request data or missing credentials']);
    exit;
}

$user_id = (int)$data['user_id'];
$token = api_get_token($data);
$items = $data['items']; // Array of {product_id, quantity}
if (count($items) > 30) {
    api_json_error('An order cannot contain more than 30 line items.', 422);
    exit;
}
foreach ($items as $item) {
    $quantity = (int)($item['quantity'] ?? 0);
    $productId = (int)($item['product_id'] ?? 0);
    if ($productId <= 0 || $quantity < 1 || $quantity > 20) {
        api_json_error('Each item must have a valid product and quantity between 1 and 20.', 422);
        exit;
    }
}

// Validate the signed API token before creating an order.
if (!api_validate_user_token($conn, $user_id, $token)) {
    api_json_error('Unauthorized: invalid or expired credentials.', 401);
    exit;
}


mysqli_begin_transaction($conn);

try {
    $total_amount = 0;
    
    // Calculate total amount from database prices (do not trust client price)
    foreach ($items as $item) {
        $product_id = (int)$item['product_id'];
        $quantity = (int)$item['quantity'];
        
        $stmt = $conn->prepare("SELECT price, status FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $res = $stmt->get_result();
        
        if ($res->num_rows === 0) {
            throw new Exception("Product ID $product_id not found.");
        }
        
        $product = $res->fetch_assoc();
        if ($product['status'] !== 'Available') {
            throw new Exception("Product ID $product_id is not available.");
        }
        
        $total_amount += (float)$product['price'] * $quantity;
    }
    
    // Create order
    $status = 'Pending';
    $stmt = $conn->prepare("INSERT INTO orders (user_id, total_amount, status) VALUES (?, ?, ?)");
    $stmt->bind_param("ids", $user_id, $total_amount, $status);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to create order.");
    }
    
    $order_id = $stmt->insert_id;
    
    // Insert order items
    $stmt_item = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    foreach ($items as $item) {
        $product_id = (int)$item['product_id'];
        $quantity = (int)$item['quantity'];
        
        // Fetch price again or use cached
        $p_stmt = $conn->prepare("SELECT price FROM products WHERE id = ?");
        $p_stmt->bind_param("i", $product_id);
        $p_stmt->execute();
        $p_res = $p_stmt->get_result();
        $p_price = (float)$p_res->fetch_assoc()['price'];
        
        $stmt_item->bind_param("iiid", $order_id, $product_id, $quantity, $p_price);
        if (!$stmt_item->execute()) {
            throw new Exception("Failed to insert order item.");
        }
    }
    
    mysqli_commit($conn);
    
    echo json_encode([
        'success' => true,
        'message' => 'Order placed successfully',
        'data' => [
            'order_id' => $order_id,
            'total_amount' => $total_amount,
            'status' => $status
        ]
    ]);
    
} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
