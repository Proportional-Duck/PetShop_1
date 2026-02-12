<?php
header("Content-Type: text/html");
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Environment Check</h1>";

// 1. Check Extension
echo "<h2>1. PHP MongoDB Extension</h2>";
if (extension_loaded("mongodb")) {
    echo "<p style='color:green'>✅ Extension 'mongodb' is LOADED.</p>";
} else {
    echo "<p style='color:red'>❌ Extension 'mongodb' is NOT LOADED.</p>";
    echo "<p>Please add <code>extension=php_mongodb.dll</code> to your php.ini file.</p>";
    echo "<p>Loaded php.ini: " . php_ini_loaded_file() . "</p>";
}

// 2. Check Class Availability
echo "<h2>2. MongoDB Library Classes</h2>";
if (class_exists("MongoDB\Client")) {
    echo "<p style='color:green'>✅ Class 'MongoDB\Client' is AVAILABLE.</p>";
} else {
    echo "<p style='color:red'>❌ Class 'MongoDB\Client' is NOT FOUND.</p>";
    echo "<p>Did you run <code>composer update</code>?</p>";
}

// 3. Connection Test
echo "<h2>3. Database Connection</h2>";
if (class_exists("MongoDB\Client")) {
    try {
        require_once __DIR__ . '/backend/config/db.php';
        $db = getDatabase();
        // Try a command
        $db->listCollections();
        echo "<p style='color:green'>✅ Connection Successful!</p>";
    } catch (Throwable $e) {
        echo "<p style='color:red'>❌ Connection Failed: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p>Skipped (Class missing)</p>";
}

echo "<h2>4. PHP Info</h2>";
echo "PHP Version: " . phpversion();
?>
