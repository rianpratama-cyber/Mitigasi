<?php
// Test the specific scenario: login after account lockout
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Account Lockout Scenario Test</h2>";

include 'config.php';

// Simulate the exact POST request that causes the 500 error
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST['csrf_token'] = generateCSRFToken();
$_POST['h-captcha-response'] = 'test'; // We'll modify the verification for testing
$_POST['username'] = 'admin';
$_POST['password'] = 'admin123';

echo "<p>Testing login scenario that causes 500 error...</p>";

// Temporarily modify hCaptcha verification for testing
function verifyHCaptcha_test($response) {
    return true; // Always return true for testing
}

try {
    $ip = getUserIP();
    echo "<p>IP: " . htmlspecialchars($ip) . "</p>";
    
    // Check rate limiting
    if ($rateLimiter->isBlocked($ip)) {
        echo "<p>Rate limited</p>";
        exit;
    }
    echo "<p>✓ Rate limit check passed</p>";
    
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        echo "<p>CSRF validation failed</p>";
        exit;
    }
    echo "<p>✓ CSRF token validated</p>";
    
    // Skip hCaptcha for testing
    echo "<p>✓ hCaptcha check skipped for testing</p>";
    
    // Get and sanitize input
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    echo "<p>Username: " . htmlspecialchars($username) . "</p>";
    
    if (empty($username) || empty($password)) {
        echo "<p>Empty username or password</p>";
        exit;
    }
    echo "<p>✓ Input validation passed</p>";
    
    // Test the isAccountLocked function
    function isAccountLocked_test($koneksi, $username, $table, $id_field) {
        $stmt = $koneksi->prepare("SELECT failed_login_attempts, locked_until FROM $table WHERE $id_field = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if ($row['locked_until'] && $row['locked_until'] > date('Y-m-d H:i:s')) {
                return true;
            }
        }
        return false;
    }
    
    // Try admin login
    $stmt = $koneksi->prepare("SELECT * FROM admin WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo "<p>✓ Admin user found</p>";
        $admin = $result->fetch_assoc();
        
        // Check if account is locked
        if (isAccountLocked_test($koneksi, $username, 'admin', 'username')) {
            echo "<p>Account is locked</p>";
            exit;
        }
        echo "<p>✓ Account not locked</p>";
        
        // Verify password
        if (password_verify($password, $admin['password'])) {
            echo "<p>✓ Password verified</p>";
            
            // Test the problematic function call
            echo "<p>Testing handleSuccessfulLogin function...</p>";
            
            // Create a minimal version of handleSuccessfulLogin to test
            function handleSuccessfulLogin_test($user_data, $user_type) {
                global $rateLimiter, $ip, $koneksi;
                
                echo "<p>Inside handleSuccessfulLogin function</p>";
                echo "<p>Global variables available:</p>";
                echo "<ul>";
                echo "<li>rateLimiter: " . (isset($rateLimiter) ? "✓" : "✗") . "</li>";
                echo "<li>ip: " . (isset($ip) ? "✓" : "✗") . "</li>";
                echo "<li>koneksi: " . (isset($koneksi) ? "✓" : "✗") . "</li>";
                echo "</ul>";
                
                if (!isset($koneksi)) {
                    echo "<p>✗ koneksi not available as global!</p>";
                    return;
                }
                
                // Test the updateFailedAttempts call
                echo "<p>Testing updateFailedAttempts call...</p>";
                
                // Test direct function call
                $stmt = $koneksi->prepare("UPDATE admin SET failed_login_attempts = 0, locked_until = NULL, last_login = NOW() WHERE username = ?");
                $stmt->bind_param("s", $user_data['username']);
                $result = $stmt->execute();
                
                if ($result) {
                    echo "<p>✓ Failed attempts reset successfully</p>";
                } else {
                    echo "<p>✗ Failed to reset attempts: " . $koneksi->error . "</p>";
                }
            }
            
            handleSuccessfulLogin_test($admin, 'admin');
            
        } else {
            echo "<p>Password verification failed</p>";
        }
    } else {
        echo "<p>Admin user not found</p>";
    }
    
} catch (Exception $e) {
    echo "<p>✗ Exception: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Stack trace: " . htmlspecialchars($e->getTraceAsString()) . "</p>";
} catch (Error $e) {
    echo "<p>✗ Fatal Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Stack trace: " . htmlspecialchars($e->getTraceAsString()) . "</p>";
}

echo "<p>Test completed.</p>";
?>
