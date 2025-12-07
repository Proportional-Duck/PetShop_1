<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET");

require_once __DIR__ . '/../config/db.php';

$pdo = getDatabase();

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
        $newId = bin2hex(random_bytes(12));
        $order = [
            '_id' => $newId,
            'user_id' => $userId,
            'items' => $cart,
            'total' => $total,
            'payment_method' => $payment,
            'status' => 'pending',
            'created_at' => date('c')
        ];

        $stmt = $pdo->prepare("INSERT INTO orders (_id, data) VALUES (?, ?)");
        $stmt->execute([$newId, json_encode($order)]);

        echo json_encode(['success' => true, 'message' => 'Order placed successfully', 'order_id' => $newId]);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }

} else {
    echo json_encode(['message' => 'Cart API ready']);
}
?>
