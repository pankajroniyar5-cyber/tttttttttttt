<?php
// STEP 1: Enable full PHP error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "Testing basic PHP functionality...<br>";

// Test if mysqli extension is loaded
if (!extension_loaded('mysqli')) {
    die("FATAL ERROR: MySQLi extension is not loaded!");
}
echo "✓ MySQLi extension is loaded<br>";

// Test database connection
try {
    $conn = new mysqli("localhost", "root", "", "everest_ecommerce");
    
    if ($conn->connect_error) {
        die("FATAL ERROR: Database connection failed: " . $conn->connect_error);
    }
    echo "✓ Database connection successful<br>";
    
    // Test if tables exist
    $result = $conn->query("SHOW TABLES");
    if ($result) {
        $tables = [];
        while ($row = $result->fetch_array()) {
            $tables[] = $row[0];
        }
        echo "✓ Found " . count($tables) . " tables: " . implode(", ", $tables) . "<br>";
    }
    
    $conn->close();
    
} catch (Exception $e) {
    die("FATAL ERROR: " . $e->getMessage());
}

echo "✓ All tests passed! Database is working correctly.";
?>
