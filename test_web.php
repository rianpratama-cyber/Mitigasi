<?php
// Simple test to verify the login process works
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Login Process Test</h2>";

try {
    include 'config.php';
    echo "<p>✓ Config loaded successfully</p>";
    
    if ($koneksi) {
        echo "<p>✓ Database connection established</p>";
        
        // Test if we can query the admin table
        $stmt = $koneksi->prepare("SELECT username FROM admin LIMIT 1");
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $admin = $result->fetch_assoc();
            echo "<p>✓ Admin table accessible. Found admin: " . htmlspecialchars($admin['username']) . "</p>";
        } else {
            echo "<p>⚠ Admin table is empty</p>";
        }
        
        // Test if we can query the mahasiswa table
        $stmt = $koneksi->prepare("SELECT nim, nama FROM mahasiswa LIMIT 1");
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $mahasiswa = $result->fetch_assoc();
            echo "<p>✓ Mahasiswa table accessible. Found student: " . htmlspecialchars($mahasiswa['nama']) . " (NIM: " . htmlspecialchars($mahasiswa['nim']) . ")</p>";
        } else {
            echo "<p>⚠ Mahasiswa table is empty</p>";
        }
        
        // Test rate limiting table
        $result = $koneksi->query("SELECT COUNT(*) as count FROM rate_limiting");
        if ($result) {
            $row = $result->fetch_assoc();
            echo "<p>✓ Rate limiting table accessible. Current entries: " . $row['count'] . "</p>";
        }
        
    } else {
        echo "<p>✗ Database connection failed</p>";
    }
    
} catch (Exception $e) {
    echo "<p>✗ Exception: " . htmlspecialchars($e->getMessage()) . "</p>";
} catch (Error $e) {
    echo "<p>✗ Fatal Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3>Test login form submission simulation</h3>";
echo "<p>This would simulate what happens when you submit the login form...</p>";

// Simulate a minimal login attempt (without actual POST data)
if (isset($_GET['test_login'])) {
    echo "<p>Testing login process...</p>";
    
    try {
        // Simulate what happens in proses_login.php
        $test_username = "admin";
        
        // Test admin query
        $stmt = $koneksi->prepare("SELECT * FROM admin WHERE username = ?");
        $stmt->bind_param("s", $test_username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            echo "<p>✓ Admin user found in database</p>";
            $admin = $result->fetch_assoc();
            
            // Test the isAccountLocked function
            $stmt2 = $koneksi->prepare("SELECT failed_login_attempts, locked_until FROM admin WHERE username = ?");
            $stmt2->bind_param("s", $test_username);
            $stmt2->execute();
            $result2 = $stmt2->get_result();
            
            if ($result2->num_rows > 0) {
                $row = $result2->fetch_assoc();
                echo "<p>✓ Account lock check successful. Failed attempts: " . $row['failed_login_attempts'] . "</p>";
                if ($row['locked_until']) {
                    echo "<p>Account locked until: " . $row['locked_until'] . "</p>";
                }
            }
            
        } else {
            echo "<p>⚠ Admin user not found</p>";
        }
        
    } catch (Exception $e) {
        echo "<p>✗ Login test failed: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

echo "<p><a href='?test_login=1'>Run login test</a></p>";
?>
