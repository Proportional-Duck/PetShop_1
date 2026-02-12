<?php
require_once __DIR__ . '/backend/config/db.php';

try {
    $db = getDatabase();
    $collection = $db->products;

    $cursor = $collection->find();
    $productsByCategory = [];

    foreach ($cursor as $document) {
        $product = (array) $document;
        // Convert BSON ObjectId to string
        if (isset($product['_id']) && $product['_id'] instanceof MongoDB\BSON\ObjectId) {
            $product['_id'] = (string) $product['_id'];
        }

        $category = isset($product['category']) ? $product['category'] : 'Uncategorized';
        
        if (!isset($productsByCategory[$category])) {
            $productsByCategory[$category] = [];
        }
        
        $productsByCategory[$category][] = $product;
    }

    $json = json_encode($productsByCategory, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    
    if (file_put_contents('products_by_category.json', $json)) {
        echo "Successfully created products_by_category.json\n";
    } else {
        echo "Error writing to products_by_category.json\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
