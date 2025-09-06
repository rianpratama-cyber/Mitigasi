<?php
// VPS Error Logger - helps capture the exact 500 error
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Custom error handler to capture all errors
function customErrorHandler($errno, $errstr, $errfile, $errline) {
    $error_info = [
        'type' => 'PHP Error',
        'level' => $errno,
        'message' => $errstr,
        'file' => $errfile,
        'line' => $errline,
        'time' => date('Y-m-d H:i:s')
    ];
    
    // Log to file
    file_put_contents('vps_error_log.txt', json_encode($error_info) . "\n", FILE_APPEND);
    
    // Display error
    echo "<div style='background:#ffebee; border:1px solid #f44336; padding:10px; margin:5px;'>";
    echo "<strong>Error Level {$errno}:</strong> {$errstr}<br>";
    echo "<strong>File:</strong> {$errfile}<br>";
    echo "<strong>Line:</strong> {$errline}";
    echo "</div>";
    
    return true;
}

set_error_handler('customErrorHandler');

echo "<h2>VPS Error Testing</h2>";
echo "<p>This script will help identify the exact error causing HTTP 500 on your VPS.</p>";

// Test 1: Basic PHP functionality
echo "<h3>Test 1: Basic PHP</h3>";
try {
    echo "<p>✅ PHP is working</p>";
    echo "<p>PHP Version: " . phpversion() . "</p>";
} catch (Exception $e) {
    echo "<p>❌ PHP Error: " . $e->getMessage() . "</p>";
}

// Test 2: File includes
echo "<h3>Test 2: File Includes</h3>";
try {
    if (file_exists('config.php')) {
        echo "<p>✅ config.php file exists</p>";
        
        // Try to include config
        ob_start();
        include 'config.php';
        $config_output = ob_get_clean();
        
        if ($config_output) {
            echo "<p>⚠ Config produced output:</p>";
            echo "<pre style='background:#fff3cd; padding:5px;'>" . htmlspecialchars($config_output) . "</pre>";
        } else {
            echo "<p>✅ config.php included without errors</p>";
        }
        
        if (isset($koneksi)) {
            echo "<p>✅ Database connection variable available</p>";
            if ($koneksi) {
                echo "<p>✅ Database connection successful</p>";
            } else {
                echo "<p>❌ Database connection failed</p>";
            }
        } else {
            echo "<p>❌ Database connection variable not available</p>";
        }
        
    } else {
        echo "<p>❌ config.php file not found</p>";
    }
} catch (Exception $e) {
    echo "<p>❌ Config include error: " . $e->getMessage() . "</p>";
} catch (Error $e) {
    echo "<p>❌ Config fatal error: " . $e->getMessage() . "</p>";
}

// Test 3: Simulate login process
echo "<h3>Test 3: Simulate Login Process</h3>";
try {
    // Set up environment like a real POST request
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $_SERVER['HTTP_USER_AGENT'] = 'VPS Test';
    
    // Test POST data
    $_POST['csrf_token'] = 'test_token';
    $_POST['h-captcha-response'] = 'test_response';
    $_POST['username'] = 'admin';
    $_POST['password'] = 'test_password';
    
    echo "<p>✅ Environment variables set</p>";
    
    // Test individual function calls that might fail
    if (function_exists('getUserIP')) {
        $ip = getUserIP();
        echo "<p>✅ getUserIP() works: " . htmlspecialchars($ip) . "</p>";
    } else {
        echo "<p>❌ getUserIP() function not found</p>";
    }
    
    if (isset($rateLimiter)) {
        echo "<p>✅ Rate limiter object available</p>";
        try {
            $is_blocked = $rateLimiter->isBlocked($ip ?? '127.0.0.1');
            echo "<p>✅ Rate limiter check works</p>";
        } catch (Exception $e) {
            echo "<p>❌ Rate limiter error: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<p>❌ Rate limiter not available</p>";
    }
    
    if (function_exists('generateCSRFToken')) {
        $token = generateCSRFToken();
        echo "<p>✅ CSRF token generation works</p>";
    } else {
        echo "<p>❌ generateCSRFToken() function not found</p>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Login simulation error: " . $e->getMessage() . "</p>";
} catch (Error $e) {
    echo "<p>❌ Login simulation fatal error: " . $e->getMessage() . "</p>";
}

// Test 4: Try the actual login file
echo "<h3>Test 4: Test Actual Login File</h3>";
try {
    if (file_exists('proses_login.php')) {
        echo "<p>✅ proses_login.php exists</p>";
        
        // Check if it has syntax errors
        $syntax_check = shell_exec('php -l proses_login.php 2>&1');
        if (strpos($syntax_check, 'No syntax errors') !== false) {
            echo "<p>✅ proses_login.php has no syntax errors</p>";
        } else {
            echo "<p>❌ Syntax errors in proses_login.php:</p>";
            echo "<pre style='background:#ffebee; padding:5px;'>" . htmlspecialchars($syntax_check) . "</pre>";
        }
    } else {
        echo "<p>❌ proses_login.php not found</p>";
    }
} catch (Exception $e) {
    echo "<p>❌ Login file test error: " . $e->getMessage() . "</p>";
}

// Test 5: Check error log
echo "<h3>Test 5: Error Log Analysis</h3>";
if (file_exists('vps_error_log.txt')) {
    $errors = file_get_contents('vps_error_log.txt');
    if ($errors) {
        echo "<p>Errors captured during this test:</p>";
        echo "<pre style='background:#ffebee; padding:10px; max-height:300px; overflow:auto;'>";
        echo htmlspecialchars($errors);
        echo "</pre>";
    } else {
        echo "<p>✅ No errors captured</p>";
    }
}

echo "<h3>Instructions for VPS Deployment:</h3>";
echo "<ol>";
echo "<li><strong>Upload these diagnostic files to your VPS</strong></li>";
echo "<li><strong>Run this diagnostic script on your VPS</strong></li>";
echo "<li><strong>Check the results and error messages</strong></li>";
echo "<li><strong>Update database credentials in config.php for your VPS</strong></li>";
echo "<li><strong>Import database.sql to create required tables</strong></li>";
echo "<li><strong>Set proper file permissions (644 for PHP files, 755 for directories)</strong></li>";
echo "<li><strong>Test the login functionality</strong></li>";
echo "</ol>";

echo "<h3>Common VPS-Specific Issues:</h3>";
echo "<ul>";
echo "<li><strong>Database credentials differ from localhost setup</strong></li>";
echo "<li><strong>Database doesn't exist or tables are missing</strong></li>";
echo "<li><strong>PHP extensions (mysqli) not installed</strong></li>";
echo "<li><strong>File permissions are incorrect</strong></li>";
echo "<li><strong>Session directory not writable</strong></li>";
echo "<li><strong>Error display turned off in production</strong></li>";
echo "</ul>";

echo "<p><em>Run this script on your VPS and share the output to get specific help with your configuration.</em></p>";
?>
