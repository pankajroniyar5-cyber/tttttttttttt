<?php
// STEP 1: Enable full PHP error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "DATABASE FIX SCRIPT<br>";
echo "==================<br>";

// Step 1: Test connection to MySQL server (without specifying database)
try {
    $conn = new mysqli("localhost", "root", "");
    if ($conn->connect_error) {
        die("✗ Cannot connect to MySQL server: " . $conn->connect_error);
    }
    echo "✓ Connected to MySQL server<br>";
} catch (Exception $e) {
    die("✗ MySQL connection error: " . $e->getMessage());
}

// Step 2: Check if database exists
$result = $conn->query("SHOW DATABASES LIKE 'everest_ecommerce'");
if ($result->num_rows == 0) {
    echo "✗ Database 'everest_ecommerce' does not exist. Creating it...<br>";
    
    // Create database
    if ($conn->query("CREATE DATABASE everest_ecommerce")) {
        echo "✓ Database 'everest_ecommerce' created successfully<br>";
    } else {
        die("✗ Failed to create database: " . $conn->error);
    }
} else {
    echo "✓ Database 'everest_ecommerce' exists<br>";
}

// Step 3: Select the database
$conn->select_db("everest_ecommerce");

// Step 4: Check if tables exist
$tables_to_check = ['admins', 'categories', 'products', 'orders', 'site_settings'];
$missing_tables = [];

foreach ($tables_to_check as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows == 0) {
        $missing_tables[] = $table;
    }
}

if (!empty($missing_tables)) {
    echo "✗ Missing tables: " . implode(", ", $missing_tables) . "<br>";
    echo "Please import the database.sql file to create the required tables.<br>";
} else {
    echo "✓ All required tables exist<br>";
}

// Step 5: Test basic query
try {
    $result = $conn->query("SELECT COUNT(*) as count FROM products");
    if ($result) {
        $row = $result->fetch_assoc();
        echo "✓ Products table contains " . $row['count'] . " records<br>";
    }
} catch (Exception $e) {
    echo "✗ Error querying products: " . $e->getMessage() . "<br>";
}

$conn->close();

echo "<br>";
echo "FIX RECOMMENDATIONS:<br>";
echo "===================<br>";

if (!empty($missing_tables)) {
    echo "1. IMPORT DATABASE: Open phpMyAdmin, select 'everest_select' database, and import database.sql<br>";
}

echo "2. After fixing database, test: <a href='test_connection.php'>test_connection.php</a><br>";
echo "3. Then test main site: <a href='index.php'>index.php</a><br>";
?>
