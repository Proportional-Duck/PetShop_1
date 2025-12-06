<?php
// test_connection.php
header("Content-Type: text/html");

$host = '127.0.0.1';
$candidates = [
    ['user' => 'root', 'pass' => '', 'name' => 'Default Root (No Pass)'],
    ['user' => 'root', 'pass' => 'root', 'name' => 'Root (Pass=root)'],
    ['user' => 'petshop', 'pass' => 'proportial duck', 'name' => 'User: petshop']
];

echo "<h1>Database Connection Test</h1>";
echo "<p>Checking host: <strong>$host</strong></p>";
echo "<hr>";

$success = false;

foreach ($candidates as $cred) {
    echo "Testing <strong>{$cred['name']}</strong>... ";
    try {
        $dsn = "mysql:host=$host;dbname=petshop_db;charset=utf8mb4";
        // Convert warnings to exceptions to catch connection errors properly
        $pdo = new PDO($dsn, $cred['user'], $cred['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        echo "<span style='color:green'>SUCCESS!</span><br>";
        echo "Connected successfully as <code>{$cred['user']}</code>.<br>";
        $success = true;
        // Maybe check tables?
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        echo "Tables found: " . implode(", ", $tables) . "<br>";
        break; // Stop after first success
    } catch (PDOException $e) {
        // Try without dbname in case DB doesn't exist yet
        try {
             $dsnNoDb = "mysql:host=$host;charset=utf8mb4";
             $pdo = new PDO($dsnNoDb, $cred['user'], $cred['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
             echo "<span style='color:orange'>PARTIAL SUCCESS</span> (Connected, but database 'petshop_db' not found).<br>";
             $success = true;
             break;
        } catch (PDOException $e2) {
             echo "<span style='color:red'>FAILED</span>: " . $e->getMessage() . "<br>";
        }
    }
}

echo "<hr>";
if (!$success) {
    echo "<h3>Troubleshooting Tips:</h3>";
    echo "<ul>";
    echo "<li>Is your MySQL Server <strong>running</strong>? (Check XAMPP/WAMP Control Panel)</li>";
    echo "<li>Does the user <code>petshop</code> exist? (You usually need to create it as root first)</li>";
    echo "<li>Is the port 3306?</li>";
    echo "</ul>";
}
?>
