<?php
// STEP 1: Enable full PHP error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "DEBUG: Starting index.php debug...<br>";

// Test 1: Include database config
echo "DEBUG: Including database config...<br>";
try {
    require_once 'config/database.php';
    echo "DEBUG: ✓ Database config included<br>";
} catch (Error $e) {
    die("DEBUG: ✗ Error including database config: " . $e->getMessage());
} catch (Exception $e) {
    die("DEBUG: ✗ Exception including database config: " . $e->getMessage());
}

// Test 2: Instantiate Database class
echo "DEBUG: Creating Database instance...<br>";
try {
    $db = new Database();
    echo "DEBUG: ✓ Database instance created<br>";
} catch (Error $e) {
    die("DEBUG: ✗ Error creating Database instance: " . $e->getMessage());
} catch (Exception $e) {
    die("DEBUG: ✗ Exception creating Database instance: " . $e->getMessage());
}

// Test 3: Get connection
echo "DEBUG: Getting database connection...<br>";
try {
    $conn = $db->getConnection();
    echo "DEBUG: ✓ Database connection obtained<br>";
} catch (Error $e) {
    die("DEBUG: ✗ Error getting connection: " . $e->getMessage());
} catch (Exception $e) {
    die("DEBUG: ✗ Exception getting connection: " . $e->getMessage());
}

// Test 4: Test query
echo "DEBUG: Testing database query...<br>";
try {
    $featured_products = [];
    $result = $conn->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'active' ORDER BY p.created_at DESC LIMIT 8");
    if ($result) {
        $featured_products = $result->fetch_all(MYSQLI_ASSOC);
        echo "DEBUG: ✓ Query executed, found " . count($featured_products) . " products<br>";
    } else {
        echo "DEBUG: ✗ Query failed<br>";
    }
} catch (Error $e) {
    die("DEBUG: ✗ Error in query: " . $e->getMessage());
} catch (Exception $e) {
    die("DEBUG: ✗ Exception in query: " . $e->getMessage());
}

// Test 5: Test get_site_setting function
echo "DEBUG: Testing get_site_setting function...<br>";
try {
    $site_name = get_site_setting('site_name', 'EVEREST SELECT');
    echo "DEBUG: ✓ get_site_setting works, site name: $site_name<br>";
} catch (Error $e) {
    die("DEBUG: ✗ Error in get_site_setting: " . $e->getMessage());
} catch (Exception $e) {
    die("DEBUG: ✗ Exception in get_site_setting: " . $e->getMessage());
}

echo "DEBUG: ✓ All tests passed! The issue might be in the HTML/JavaScript part.<br>";
echo "DEBUG: Proceeding to output HTML...<br>";
?>

<!DOCTYPE html>
<html>
<head>
    <title>Debug Test</title>
</head>
<body>
    <h1>DEBUG: HTML Output Working</h1>
    <p>If you see this, the PHP part is working correctly.</p>
</body>
</html>
