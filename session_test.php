<?php
// STEP 1: Enable full PHP error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "Testing session functionality...<br>";

// Test session status before including config
echo "Session status before config: " . session_status() . "<br>";

try {
    // Manually start session to test
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
        echo "✓ Session started manually<br>";
    }
    
    $_SESSION['test'] = 'working';
    echo "✓ Session write test passed<br>";
    
    session_write_close();
    echo "✓ Session closed successfully<br>";
    
} catch (Error $e) {
    die("FATAL ERROR in session: " . $e->getMessage());
} catch (Exception $e) {
    die("FATAL EXCEPTION in session: " . $e->getMessage());
}

echo "✓ Session test completed successfully";
?>
