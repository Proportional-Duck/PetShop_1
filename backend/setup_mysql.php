<?php
// setup_mysql.php - Run this to initialize the database
$host = '127.0.0.1';
$user = 'petshop';
$pass = 'proportial duck';

try {
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create Database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `petshop_db`");
    $pdo->exec("USE `petshop_db`");
    
    // Create Tables with generic structure (ID + JSON Blob)
    // We use a dedicated _id column for performance on lookups by ID
    
    // PRODUCTS
    $pdo->exec("CREATE TABLE IF NOT EXISTS `products` (
        `_id` CHAR(24) NOT NULL,
        `data` JSON,
        PRIMARY KEY (`_id`)
    )");

    // USERS
    $pdo->exec("CREATE TABLE IF NOT EXISTS `users` (
        `_id` CHAR(24) NOT NULL,
        `data` JSON,
        PRIMARY KEY (`_id`)
    )");

    // ORDERS
    $pdo->exec("CREATE TABLE IF NOT EXISTS `orders` (
        `_id` CHAR(24) NOT NULL,
        `data` JSON,
        PRIMARY KEY (`_id`)
    )");

    echo "Database `petshop_db` and tables created successfully.<br>";

    // Optional: Seed some data if empty?
    $stmt = $pdo->query("SELECT COUNT(*) FROM `products`");
    if ($stmt->fetchColumn() == 0) {
        echo "Seeding sample products...<br>";
        $sampleProducts = [
            [
                '_id' => '656e12341234123412341234', 
                'name' => 'Premium Dog Food', 
                'category' => 'Dogs', 
                'type' => 'Food', 
                'brand' => 'Royal Canin', 
                'price' => 50, 
                'image' => 'dog_food.jpg' 
            ],
            [
                '_id' => '656e56785678567856785678', 
                'name' => 'Cat Toy Mouse', 
                'category' => 'Cats', 
                'type' => 'Toys', 
                'brand' => 'ToyMasters', 
                'price' => 5, 
                'image' => 'mouse.jpg' 
            ]
        ];
        
        $insert = $pdo->prepare("INSERT INTO `products` (`_id`, `data`) VALUES (:oid, :data)");
        foreach ($sampleProducts as $p) {
            $insert->execute([':oid' => $p['_id'], ':data' => json_encode($p)]);
        }
    }
    
    echo "Setup Complete.";

} catch (PDOException $e) {
    die("DB Setup Failed: " . $e->getMessage());
}
?>
