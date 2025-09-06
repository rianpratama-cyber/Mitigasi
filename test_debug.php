<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Starting debug test...\n";

try {
    // Test basic PHP functionality
    echo "1. PHP is working\n";
    
    // Test config inclusion
    include 'config.php';
    echo "2. Config included successfully\n";
    
    // Test database connection
    if ($koneksi) {
        echo "3. Database connection established\n";
        
        // Test a simple query
        $result = $koneksi->query("SELECT 1");
        if ($result) {
            echo "4. Database query successful\n";
        } else {
            echo "4. Database query failed: " . $koneksi->error . "\n";
        }
    } else {
        echo "3. Database connection failed\n";
    }
    
    // Test functions that might be causing issues
    echo "5. Testing getUserIP function: " . getUserIP() . "\n";
    
    // Test rate limiter
    if (isset($rateLimiter)) {
        echo "6. Rate limiter initialized\n";
    } else {
        echo "6. Rate limiter NOT initialized\n";
    }
    
    // Test session functions
    echo "7. Testing session functions\n";
    generateCSRFToken();
    echo "8. CSRF token generated\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
} catch (Error $e) {
    echo "FATAL ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}

echo "Debug test completed.\n";
?>
