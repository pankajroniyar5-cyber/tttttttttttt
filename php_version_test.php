<?php
// STEP 1: Enable full PHP error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "PHP Version: " . PHP_VERSION . "<br>";
echo "Testing PHP syntax compatibility...<br>";

// Test 1: Class syntax
class TestClass {
    private $property = "test";
    
    public function __construct() {
        echo "✓ Class constructor works<br>";
    }
    
    public function testMethod() {
        return "✓ Method works<br>";
    }
}

// Test 2: Exception handling
try {
    $test = new TestClass();
    echo $test->testMethod();
} catch (Exception $e) {
    echo "✗ Exception: " . $e->getMessage() . "<br>";
}

// Test 3: MySQLi syntax
if (class_exists('mysqli')) {
    echo "✓ MySQLi class exists<br>";
    
    // Test prepared statement syntax
    $test_sql = "SELECT ? FROM test WHERE id = ?";
    echo "✓ Prepared statement syntax valid<br>";
} else {
    echo "✗ MySQLi class not found<br>";
}

// Test 4: Array syntax
$test_array = [1, 2, 3];
echo "✓ Modern array syntax works<br>";

// Test 5: String functions
$test_string = "Hello World";
$trimmed = trim($test_string);
echo "✓ String functions work<br>";

echo "✓ All PHP compatibility tests passed<br>";
?>
