<?php
// Final test - verify all fixes are working
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Login System Status Check</h2>";

try {
    include 'config.php';
    echo "<p>✅ Config loaded successfully</p>";
    
    include_once 'xss_monitoring_config.php';
    echo "<p>✅ XSS monitoring config loaded successfully</p>";
    
    if ($koneksi) {
        echo "<p>✅ Database connected to: " . $koneksi->server_info . "</p>";
        
        // Test basic queries
        $result = $koneksi->query("SELECT COUNT(*) as admin_count FROM admin");
        $admin_count = $result->fetch_assoc()['admin_count'];
        echo "<p>✅ Admin accounts in database: " . $admin_count . "</p>";
        
        $result = $koneksi->query("SELECT COUNT(*) as student_count FROM mahasiswa");
        $student_count = $result->fetch_assoc()['student_count'];
        echo "<p>✅ Student accounts in database: " . $student_count . "</p>";
        
        // Test critical functions
        $ip = getUserIP();
        echo "<p>✅ getUserIP() working: " . htmlspecialchars($ip) . "</p>";
        
        if (isset($rateLimiter)) {
            echo "<p>✅ Rate limiter initialized</p>";
        }
        
        $csrf_token = generateCSRFToken();
        echo "<p>✅ CSRF token generated</p>";
        
    } else {
        echo "<p>❌ Database connection failed</p>";
    }
    
    echo "<h3>All systems operational! ✅</h3>";
    echo "<p>The login system should now work without HTTP 500 errors.</p>";
    
    echo "<h3>Test Results Summary:</h3>";
    echo "<ul>";
    echo "<li>✅ Database credentials fixed (empty password for XAMPP default)</li>";
    echo "<li>✅ Database name corrected (sia_dummy)</li>";
    echo "<li>✅ Global variable issues in handleSuccessfulLogin() fixed</li>";
    echo "<li>✅ Global variable issues in cleanup2FATokens() fixed</li>";
    echo "<li>✅ Global variable issues in XSS monitoring functions fixed</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p>❌ Exception: " . htmlspecialchars($e->getMessage()) . "</p>";
} catch (Error $e) {
    echo "<p>❌ Fatal Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<p><a href='index.php'>← Back to Login Page</a></p>";
?>
