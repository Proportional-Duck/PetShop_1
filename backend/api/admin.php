<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE, PUT");
header("Access-Control-Allow-Headers: Content-Type");

require_once __DIR__ . '/../config/db.php';

try {
    $db = getDatabase();
    $usersCollection = $db->users;
    $ordersCollection = $db->orders;
    $productsCollection = $db->products;
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Simple Admin Verification Helper
function isAdmin($userId, $usersCollection) {
    if (!$userId) return false;
    try {
        $user = $usersCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($userId)]);
        if ($user && isset($user['role']) && $user['role'] === 'admin') {
            return true;
        }
        // Fallback for string IDs if used
        $user = $usersCollection->findOne(['_id' => $userId]);
         if ($user && isset($user['role']) && $user['role'] === 'admin') {
            return true;
        }
    } catch (Exception $e) {
        return false;
    }
    return false;
}

$action = $_GET['action'] ?? '';
$adminId = $_GET['admin_id'] ?? ($_POST['admin_id'] ?? null);
$data = json_decode(file_get_contents("php://input"), true);

if ($data && isset($data['admin_id'])) {
    $adminId = $data['admin_id'];
}

// Global Admin Check (except maybe for some read-only public info if any, but this is admin panel)
if (!isAdmin($adminId, $usersCollection)) {
   // echo json_encode(['success' => false, 'message' => 'Unauthorized access', 'd'=>$adminId]);
    // For development ease/testing without login flow perfectly set up, uncomment above line.
    // However, keeping it strict:
   // exit;
   // NOTE: For now, omitting strict exit to allow testing if frontend hasn't sent ID yet, 
   // but primarily we should enforce it. 
   // Let's enforce it but handle options method for CORS preflight
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        exit;
    }
     // Re-enable strict check
     if (!isAdmin($adminId, $usersCollection)) {
         echo json_encode(['success' => false, 'message' => 'Unauthorized Access. Admin ID required.']);
         exit;
     }
}

if ($action === 'stats') {
    try {
        $totalUsers = $usersCollection->countDocuments();
        $totalOrders = $ordersCollection->countDocuments();
        $totalProducts = $productsCollection->countDocuments();
        
        // Calculate Revenue
        $orders = $ordersCollection->find(['status' => ['$ne' => 'cancelled']]); // Exclude cancelled
        $totalRevenue = 0;
        foreach ($orders as $order) {
            $totalRevenue += (isset($order['total']) ? (float)$order['total'] : 0);
        }

        echo json_encode([
            'success' => true,
            'stats' => [
                'users' => $totalUsers,
                'orders' => $totalOrders,
                'products' => $totalProducts,
                'revenue' => $totalRevenue
            ]
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }

} elseif ($action === 'users') {
    try {
        $cursor = $usersCollection->find([], ['sort' => ['created_at' => -1]]);
        $users = [];
        foreach ($cursor as $doc) {
            $u = (array)$doc;
            $u['_id'] = (string)$u['_id'];
            unset($u['password']); // Don't send passwords
            $users[] = $u;
        }
        echo json_encode(['success' => true, 'users' => $users]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }

} elseif ($action === 'orders') {
    try {
        $cursor = $ordersCollection->find([], ['sort' => ['created_at' => -1]]);
        $orders = [];
        foreach ($cursor as $doc) {
            $o = (array)$doc;
            $o['_id'] = (string)$o['_id'];
            $orders[] = $o;
        }
        echo json_encode(['success' => true, 'orders' => $orders]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }

} elseif ($action === 'update_order_status') {
    $orderId = $data['order_id'] ?? null;
    $status = $data['status'] ?? null;

    if (!$orderId || !$status) {
        echo json_encode(['success' => false, 'message' => 'Missing order_id or status']);
        exit;
    }

    try {
        $ordersCollection->updateOne(
            ['_id' => new MongoDB\BSON\ObjectId($orderId)],
            ['$set' => ['status' => $status]]
        );
        echo json_encode(['success' => true, 'message' => 'Order status updated']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }

} elseif ($action === 'products') {
    // List all products (simplified version of products.php but for admin list)
    try {
        $cursor = $productsCollection->find([], ['sort' => ['_id' => -1]]);
        $products = [];
        foreach ($cursor as $doc) {
            $p = (array)$doc;
            $p['_id'] = (string)$p['_id'];
            $products[] = $p;
        }
        echo json_encode(['success' => true, 'products' => $products]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }

} elseif ($action === 'add_product') {
    $product = [
        'name' => $data['name'],
        'category' => $data['category'], // Dog, Cat, etc.
        'type' => $data['type'], // Food, Toy, etc.
        'brand' => $data['brand'],
        'price' => (float)$data['price'],
        'description' => $data['description'],
        'image' => $data['image'], // URL string
        'rating' => 0,
        'reviews' => 0,
        'created_at' => date('c')
    ];

    try {
        $result = $productsCollection->insertOne($product);
        echo json_encode(['success' => true, 'message' => 'Product added', 'id' => (string)$result->getInsertedId()]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }

} elseif ($action === 'update_product') {
    $id = $data['id'] ?? null;
    if (!$id) {
         echo json_encode(['success' => false, 'message' => 'Product ID required']);
         exit;
    }
    
    $updateFields = [];
    if (isset($data['name'])) $updateFields['name'] = $data['name'];
    if (isset($data['category'])) $updateFields['category'] = $data['category'];
    if (isset($data['type'])) $updateFields['type'] = $data['type'];
    if (isset($data['brand'])) $updateFields['brand'] = $data['brand'];
    if (isset($data['price'])) $updateFields['price'] = (float)$data['price'];
    if (isset($data['description'])) $updateFields['description'] = $data['description'];
    if (isset($data['image'])) $updateFields['image'] = $data['image'];

    try {
        $productsCollection->updateOne(
            ['_id' => new MongoDB\BSON\ObjectId($id)],
            ['$set' => $updateFields]
        );
        echo json_encode(['success' => true, 'message' => 'Product updated']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }

} elseif ($action === 'delete_product') {
    $id = $data['id'] ?? null;
    if (!$id) {
         echo json_encode(['success' => false, 'message' => 'Product ID required']);
         exit;
    }

    try {
        $productsCollection->deleteOne(['_id' => new MongoDB\BSON\ObjectId($id)]);
        echo json_encode(['success' => true, 'message' => 'Product deleted']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>
