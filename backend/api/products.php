<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once __DIR__ . '/../config/db.php';

$pdo = getDatabase();

$category = isset($_GET['category']) ? $_GET['category'] : null;
$animal = isset($_GET['animal']) ? $_GET['animal'] : null;
$type = isset($_GET['type']) ? $_GET['type'] : null;
$brand = isset($_GET['brand']) ? $_GET['brand'] : null;
$search = isset($_GET['q']) ? $_GET['q'] : null;
$id = isset($_GET['id']) ? $_GET['id'] : null;

$action = isset($_GET['action']) ? $_GET['action'] : 'list';

if ($action === 'brands' && $animal && $type) {
    // Fetch unique brands
    try {
        $sql = "SELECT DISTINCT JSON_UNQUOTE(JSON_EXTRACT(data, '$.brand')) as brand FROM products 
                WHERE JSON_UNQUOTE(JSON_EXTRACT(data, '$.category')) = ? 
                AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.type')) = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$animal, $type]);
        $brands = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        echo json_encode($brands);
    } catch (\Exception $e) {
        echo json_encode([]);
    }
    exit;
}

if ($id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE _id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        
        if ($row) {
            echo json_encode(json_decode($row['data'], true));
        } else {
             echo json_encode(null);
        }
    } catch (\Exception $e) {
        echo json_encode(['error' => 'Invalid ID']);
    }
} else {
    $sql = "SELECT * FROM products WHERE 1=1";
    $params = [];
    
    // Normalize category/animal
    $targetCat = $animal ?: $category;
    if ($targetCat) {
        $sql .= " AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.category')) = ?";
        $params[] = $targetCat;
    }

    if ($type) {
        $sql .= " AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.type')) = ?";
        $params[] = $type;
    }
    if ($brand) {
        $sql .= " AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.brand')) = ?";
        $params[] = $brand;
    }

    if ($search) {
        $sql .= " AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) LIKE ?";
        $params[] = '%' . $search . '%';
    }

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        
        $products = [];
        foreach ($rows as $row) {
            $p = json_decode($row['data'], true);
            // Ensure ID is set in the object (it is in our schema, but just in case)
            $p['_id'] = $row['_id'];
            $products[] = $p;
        }

        echo json_encode($products);
        } catch (\Exception $e) {
            echo json_encode([]);
        }
}
?>
