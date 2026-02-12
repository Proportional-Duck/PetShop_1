<?php
require_once __DIR__ . '/backend/config/db.php';

try {
    $db = getDatabase();
    $products = $db->products;
    
    // Clear existing products to avoid duplicates during dev
    $products->deleteMany([]);
    echo "Cleared existing products.\n";

    // Load JSON data
    $json = file_get_contents(__DIR__ . '/data/products_seed.json');
    if (!$json) {
        die("Error reading data/products_seed.json");
    }

    $data = json_decode($json, true);
    if (!$data) {
        die("Error parsing JSON data");
    }

    // Insert
    $result = $products->insertMany($data);
    
    echo "Inserted " . $result->getInsertedCount() . " products into 'petshop_db.products'.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
