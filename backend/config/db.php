<?php
require_once __DIR__ . '/../../vendor/autoload.php';

function getDatabase() {
    try {
        $client = new MongoDB\Client("mongodb://127.0.0.1:27017");
        return $client->Petshop; // Select the database
    } catch (Exception $e) {
        die("Error connecting to MongoDB: " . $e->getMessage());
    }
}
?>
