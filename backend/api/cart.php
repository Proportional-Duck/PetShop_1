<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET");

require_once __DIR__ . '/../config/db.php';

try {
    $db = getDatabase();
    $orders = $db->orders;
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$data = json_decode(file_get_contents("php://input"), true);

if ($method === 'POST') {
    // Basic mock order placement
    $userId = $data['user_id'] ?? 'guest';
    $cart = $data['cart'] ?? [];
    $total = $data['total'] ?? 0;
    $payment = $data['payment'] ?? 'cod';

    if (empty($cart)) {
        echo json_encode(['success' => false, 'message' => 'Cart is empty']);
        exit;
    }

    try {
        $order = [
            'user_id' => $userId,
            'items' => $cart,
            'total' => $total,
            'payment_method' => $payment,
            'status' => 'pending',
            'created_at' => date('c')
        ];

        $result = $orders->insertOne($order);
        
        echo json_encode(['success' => true, 'message' => 'Order placed successfully', 'order_id' => (string)$result->getInsertedId()]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }

} else {
    echo json_encode(['message' => 'Cart API ready']);
}
?>
