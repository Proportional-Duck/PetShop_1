<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use MongoDB\Client;

function getDatabase() {
    try {
        // Replace with your MongoDB connection string if different
        $client = new Client("mongodb://localhost:27017");
        return $client->selectDatabase('petshop_db');
    } catch (Exception $e) {
        header("HTTP/1.1 500 Internal Server Error");
        echo json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]);
        exit;
    }
}
?>
