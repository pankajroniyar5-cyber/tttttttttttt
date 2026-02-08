<?php
// STEP 1: Enable full PHP error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "Starting minimal test...<br>";

// Test 1: Basic PHP
echo "✓ PHP is working<br>";

// Test 2: Include database config without instantiation
try {
    require_once 'config/database.php';
    echo "✓ Database config file included successfully<br>";
} catch (Error $e) {
    die("FATAL ERROR in database config: " . $e->getMessage());
} catch (Exception $e) {
    die("FATAL EXCEPTION in database config: " . $e->getMessage());
}

// Test 3: Test helper functions
try {
    if (function_exists('sanitize_input')) {
        $test = sanitize_input("test");
        echo "✓ sanitize_input function works<br>";
    } else {
        echo "✗ sanitize_input function not found<br>";
    }
    
    if (function_exists('format_price')) {
        $price = format_price(100.50);
        echo "✓ format_price function works: $price<br>";
    } else {
        echo "✗ format_price function not found<br>";
    }
} catch (Error $e) {
    die("FATAL ERROR in helper functions: " . $e->getMessage());
}

// Test 4: Database class instantiation
try {
    $db = new Database();
    echo "✓ Database class instantiated successfully<br>";
} catch (Error $e) {
    die("FATAL ERROR in Database class: " . $e->getMessage());
} catch (Exception $e) {
    die("FATAL EXCEPTION in Database class: " . $e->getMessage());
}

echo "✓ All minimal tests passed!";
?>
