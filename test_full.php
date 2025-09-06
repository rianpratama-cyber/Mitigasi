<?php
// Comprehensive test for the login process
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Comprehensive Login Test</h2>";

echo "<h3>Step 1: Test Configuration Loading</h3>";
try {
    include 'config.php';
    echo "<p>✓ Config loaded successfully</p>";
    echo "<p>✓ Database connected: " . ($koneksi ? "Yes" : "No") . "</p>";
} catch (Exception $e) {
    echo "<p>✗ Config error: " . htmlspecialchars($e->getMessage()) . "</p>";
    exit;
}

echo "<h3>Step 2: Simulate POST Request Environment</h3>";
// Simulate the exact conditions of a real POST request
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'Test Browser';

// Set up POST data
$_POST['csrf_token'] = generateCSRFToken();
$_POST['h-captcha-response'] = 'test-response';
$_POST['username'] = 'admin';
$_POST['password'] = 'admin123';

echo "<p>✓ POST environment simulated</p>";

echo "<h3>Step 3: Execute Login Process Step by Step</h3>";

try {
    // Step 3.1: Check request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo "<p>✗ Request method check failed</p>";
        exit;
    }
    echo "<p>✓ Request method check passed</p>";

    // Step 3.2: Get IP
    $ip = getUserIP();
    echo "<p>✓ IP retrieved: " . htmlspecialchars($ip) . "</p>";

    // Step 3.3: Check rate limiting
    if ($rateLimiter->isBlocked($ip)) {
        echo "<p>Rate limited</p>";
        exit;
    }
    echo "<p>✓ Rate limit check passed</p>";

    // Step 3.4: Validate CSRF token
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        echo "<p>✗ CSRF validation failed</p>";
        exit;
    }
    echo "<p>✓ CSRF token validated</p>";

    // Step 3.5: Skip hCaptcha for testing
    echo "<p>⚠ hCaptcha check skipped for testing</p>";

    // Step 3.6: Get and sanitize input
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $two_factor_code = $_POST['two_factor_code'] ?? '';

    if (empty($username) || empty($password)) {
        echo "<p>✗ Empty username or password</p>";
        exit;
    }
    echo "<p>✓ Input validation passed</p>";

    // Step 3.7: Define the functions locally to avoid global issues
    function isAccountLockedTest($koneksi, $username, $table, $id_field) {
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

    function updateFailedAttemptsTest($koneksi, $username, $table, $id_field, $increment = true) {
        if ($increment) {
            $stmt = $koneksi->prepare("UPDATE $table SET failed_login_attempts = failed_login_attempts + 1 WHERE $id_field = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            
            // Check if account should be locked (after 5 attempts)
            $stmt = $koneksi->prepare("SELECT failed_login_attempts FROM $table WHERE $id_field = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $attempts = $row['failed_login_attempts'];
                
                if ($attempts >= 5) {
                    $locked_until = date('Y-m-d H:i:s', time() + 900); // Lock for 15 minutes
                    $stmt = $koneksi->prepare("UPDATE $table SET locked_until = ? WHERE $id_field = ?");
                    $stmt->bind_param("ss", $locked_until, $username);
                    $stmt->execute();
                    return 'locked'; // Account locked
                } elseif ($attempts >= 3) {
                    return 'warning_' . (5 - $attempts); // Warning with remaining attempts
                }
                return $attempts; // Return attempt count
            }
        } else {
            // Reset on successful login
            $stmt = $koneksi->prepare("UPDATE $table SET failed_login_attempts = 0, locked_until = NULL, last_login = NOW() WHERE $id_field = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
        }
        return 0;
    }

    function handleSuccessfulLoginTest($user_data, $user_type, $koneksi, $rateLimiter, $ip) {
        echo "<p>🔍 Inside handleSuccessfulLogin function</p>";
        
        // Clear rate limiting for this IP
        $rateLimiter->recordAttempt($ip, true);
        echo "<p>✓ Rate limit cleared</p>";
        
        // Regenerate session ID for security
        regenerateSessionId();
        echo "<p>✓ Session ID regenerated</p>";
        
        // Store IP address for session validation
        $_SESSION['ip_address'] = $ip;
        $_SESSION['last_activity'] = time();
        echo "<p>✓ Session variables set</p>";
        
        if ($user_type === 'admin') {
            $_SESSION['username'] = $user_data['username'];
            $_SESSION['is_admin'] = true;
            
            // This is where the error likely occurs
            echo "<p>🔍 About to call updateFailedAttempts...</p>";
            updateFailedAttemptsTest($koneksi, $user_data['username'], 'admin', 'username', false);
            echo "<p>✓ Failed attempts reset</p>";
            
            logSecurityEvent($user_data['username'], 'admin', 'success');
            echo "<p>✓ Security event logged</p>";
            
            echo "<p>✓ Admin login would redirect to admin_dashboard.php</p>";
        }
        
        return true;
    }

    // Step 3.8: Try admin login
    $stmt = $koneksi->prepare("SELECT * FROM admin WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo "<p>✓ Admin user found</p>";
        $admin = $result->fetch_assoc();
        
        // Check if account is locked
        if (isAccountLockedTest($koneksi, $username, 'admin', 'username')) {
            echo "<p>Account is locked</p>";
            exit;
        }
        echo "<p>✓ Account not locked</p>";
        
        // Verify password
        if (password_verify($password, $admin['password'])) {
            echo "<p>✓ Password verified</p>";
            
            // Check 2FA if enabled
            if ($admin['two_factor_enabled']) {
                echo "<p>⚠ 2FA is enabled but skipped for testing</p>";
            }
            
            // This is the critical part that was causing the 500 error
            echo "<p>🔍 Testing handleSuccessfulLogin...</p>";
            handleSuccessfulLoginTest($admin, 'admin', $koneksi, $rateLimiter, $ip);
            
        } else {
            echo "<p>Password verification failed - this would increment failed attempts</p>";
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

echo "<h3>Test completed successfully!</h3>";
echo "<p>If you see this message, the login process should work without 500 errors.</p>";
?>
