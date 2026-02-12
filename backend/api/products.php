<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once __DIR__ . '/../config/db.php';

try {
    $db = getDatabase();
    $collection = $db->products;
} catch (Exception $e) {
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

$category = isset($_GET['category']) ? $_GET['category'] : null;
$animal = isset($_GET['animal']) ? $_GET['animal'] : null;
$type = isset($_GET['type']) ? $_GET['type'] : null;
$brand = isset($_GET['brand']) ? $_GET['brand'] : null;
$search = isset($_GET['q']) ? $_GET['q'] : null;
$id = isset($_GET['id']) ? $_GET['id'] : null;

$action = isset($_GET['action']) ? $_GET['action'] : 'list';

if ($action === 'brands' && $animal && $type) {
    try {
        $filter = [
            'category' => $animal,
            'type' => $type
        ];
        $brands = $collection->distinct('brand', $filter);
        echo json_encode($brands);
    } catch (Exception $e) {
        echo json_encode([]);
    }
    exit;
}

if ($id) {
    try {
        // ID might be an ObjectId or a string depending on how it was stored
        $filter = ['_id' => new MongoDB\BSON\ObjectId($id)]; 
        // Fallback or multiple tries might be needed if IDs are strings, 
        // but typically they are ObjectIds in MongoDB
        
        $product = $collection->findOne($filter);
        
        if ($product) {
            $p = (array) $product;
            $p['_id'] = (string) $p['_id'];
            echo json_encode($p);
        } else {
             // Try string ID if ObjectId failed (legacy data support)
             $product = $collection->findOne(['_id' => $id]);
             if ($product) {
                $p = (array) $product;
                $p['_id'] = (string) $p['_id'];
                echo json_encode($p);
             } else {
                echo json_encode(null);
             }
        }
    } catch (Exception $e) {
        // If ID is malformed string for ObjectId, it throws exception, handle gracefully
        echo json_encode(['error' => 'Invalid ID']);
    }
} else {
    $filter = [];
    
    // Normalize category/animal logic (assuming animal is a synonym for category in frontend)
    $targetCat = $animal ?: $category;
    if ($targetCat) {
        $filter['category'] = $targetCat;
    }

    if ($type) {
        $filter['type'] = $type;
    }
    if ($brand) {
        $filter['brand'] = $brand;
    }

    if ($search) {
        $filter['name'] = ['$regex' => $search, '$options' => 'i'];
    }

    try {
        $cursor = $collection->find($filter);
        
        $products = [];
        foreach ($cursor as $document) {
            $p = (array) $document;
            if (isset($p['_id']) && $p['_id'] instanceof MongoDB\BSON\ObjectId) {
                $p['_id'] = (string) $p['_id'];
            }
            $products[] = $p;
        }

        echo json_encode($products);
    } catch (Exception $e) {
        echo json_encode([]);
    }
}
?>
