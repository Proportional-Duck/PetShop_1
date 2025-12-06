<?php
// require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/MysqlAdapter.php';

use MongoDB\Client;

function getDatabase() {
    try {
        // The Shim Client ignores the URI and connects to local MySQL by default
        $client = new Client("mongodb://localhost:27017");
        return $client->selectDatabase('petshop_db');
    } catch (Exception $e) {
        header("HTTP/1.1 500 Internal Server Error");
        echo json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]);
        exit;
    }
}
?>
