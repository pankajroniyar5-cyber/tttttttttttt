<?php
// STEP 1: Enable full PHP error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "<h1>EVEREST SELECT - DIAGNOSTIC TOOL</h1>";
echo "<h2>White Screen Issue Diagnosis</h2>";
echo "<hr>";

// Test 1: Basic PHP
echo "<h3>Test 1: Basic PHP Functionality</h3>";
echo "PHP Version: " . PHP_VERSION . "<br>";
echo "✓ PHP is working<br>";

// Test 2: Required Extensions
echo "<h3>Test 2: Required Extensions</h3>";
$required_extensions = ['mysqli', 'session', 'json'];
foreach ($required_extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "✓ $ext extension loaded<br>";
    } else {
        echo "✗ $ext extension MISSING - This will cause errors!<br>";
    }
}

// Test 3: File Permissions
echo "<h3>Test 3: File Permissions</h3>";
$required_files = [
    'config/database.php',
    'index.php'
];
foreach ($required_files as $file) {
    if (file_exists($file)) {
        if (is_readable($file)) {
            echo "✓ $file is readable<br>";
        } else {
            echo "✗ $file is not readable<br>";
        }
    } else {
        echo "✗ $file does not exist<br>";
    }
}

// Test 4: Database Connection
echo "<h3>Test 4: Database Connection</h3>";
try {
    // Test MySQL server connection
    $mysql_test = new mysqli("localhost", "root", "");
    if ($mysql_test->connect_error) {
        echo "✗ Cannot connect to MySQL server: " . $mysql_test->connect_error . "<br>";
        echo "<strong>SOLUTION:</strong> Start MySQL service in XAMPP<br>";
    } else {
        echo "✓ MySQL server connection successful<br>";
        
        // Check database exists
        $db_check = $mysql_test->query("SHOW DATABASES LIKE 'everest_ecommerce'");
        if ($db_check->num_rows == 0) {
            echo "✗ Database 'everest_ecommerce' does not exist<br>";
            echo "<strong>SOLUTION:</strong> Import database.sql in phpMyAdmin<br>";
        } else {
            echo "✓ Database 'everest_ecommerce' exists<br>";
            
            // Check tables
            $mysql_test->select_db("everest_ecommerce");
            $tables = $mysql_test->query("SHOW TABLES");
            $table_count = $tables->num_rows;
            echo "✓ Found $table_count tables in database<br>";
            
            if ($table_count < 5) {
                echo "⚠ Not enough tables. Please import database.sql<br>";
            }
        }
        $mysql_test->close();
    }
} catch (Exception $e) {
    echo "✗ Database error: " . $e->getMessage() . "<br>";
}

// Test 5: Include Test
echo "<h3>Test 5: File Include Test</h3>";
try {
    include_once 'config/database.php';
    echo "✓ Database config included successfully<br>";
    
    if (class_exists('Database')) {
        echo "✓ Database class exists<br>";
        
        try {
            $db_test = new Database();
            echo "✓ Database class instantiated successfully<br>";
        } catch (Exception $e) {
            echo "✗ Database class instantiation failed: " . $e->getMessage() . "<br>";
        }
    } else {
        echo "✗ Database class not found<br>";
    }
} catch (Error $e) {
    echo "✗ Fatal error including database config: " . $e->getMessage() . "<br>";
} catch (Exception $e) {
    echo "✗ Exception including database config: " . $e->getMessage() . "<br>";
}

// Test 6: Session Test
echo "<h3>Test 6: Session Functionality</h3>";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
    echo "✓ Session started successfully<br>";
} else {
    echo "✓ Session already active<br>";
}

echo "<hr>";
echo "<h2>SOLUTION STEPS:</h2>";
echo "<ol>";
echo "<li><strong>Start XAMPP:</strong> Make sure Apache and MySQL are running</li>";
echo "<li><strong>Import Database:</strong> Open phpMyAdmin and import database.sql</li>";
echo "<li><strong>Test Connection:</strong> <a href='test_connection.php'>Click here to test database</a></li>";
echo "<li><strong>Test Main Site:</strong> <a href='index.php'>Click here to test main site</a></li>";
echo "</ol>";

echo "<hr>";
echo "<h2>Debug Files Created:</h2>";
echo "<ul>";
echo "<li><a href='test_connection.php'>test_connection.php</a> - Tests database connection</li>";
echo "<li><a href='minimal_test.php'>minimal_test.php</a> - Tests basic functionality</li>";
echo "<li><a href='debug_index.php'>debug_index.php</a> - Tests index.php step by step</li>";
echo "<li><a href='fix_database.php'>fix_database.php</a> - Database fix script</li>";
echo "</ul>";
?>
