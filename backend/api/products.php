<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once __DIR__ . '/../config/db.php';

$db = getDatabase();
$collection = $db->products;

$category = isset($_GET['category']) ? $_GET['category'] : null; // Legacy
$animal = isset($_GET['animal']) ? $_GET['animal'] : null;
$type = isset($_GET['type']) ? $_GET['type'] : null;
$brand = isset($_GET['brand']) ? $_GET['brand'] : null;
$search = isset($_GET['q']) ? $_GET['q'] : null;
$id = isset($_GET['id']) ? $_GET['id'] : null;

// Action default to fetching products
$action = isset($_GET['action']) ? $_GET['action'] : 'list';

if ($action === 'brands' && $animal && $type) {
    // Fetch unique brands for this combo
    // Requires MongoDB aggregation or distinct query
    try {
        $brands = $collection->distinct('brand', ['category' => $animal, 'type' => $type]);
        echo json_encode($brands);
    } catch (Exception $e) {
        echo json_encode([]);
    }
    exit;
}

if ($id) {
    try {
        $product = $collection->findOne(['_id' => new MongoDB\BSON\ObjectId($id)]);
        echo json_encode($product);
    } catch (Exception $e) {
        echo json_encode(['error' => 'Invalid ID']);
    }
} else {
    $filter = [];
    
    // Normalize category/animal
    if ($animal) $filter['category'] = $animal;
    elseif ($category) $filter['category'] = $category;

    if ($type) $filter['type'] = $type;
    if ($brand) $filter['brand'] = $brand;

    if ($search) {
        $filter['name'] = ['$regex' => $search, '$options' => 'i'];
    }

    $cursor = $collection->find($filter);
    $products = [];
    foreach ($cursor as $doc) {
        $doc['_id'] = (string)$doc['_id'];
        $products[] = $doc;
    }

    echo json_encode($products);
}
?>
