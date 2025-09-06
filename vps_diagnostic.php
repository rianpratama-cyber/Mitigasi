<?php
// VPS Diagnostic Script
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

echo "<h2>VPS Environment Diagnostic</h2>";

echo "<h3>1. PHP Environment Check</h3>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>Server Software: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "</p>";
echo "<p>Document Root: " . ($_SERVER['DOCUMENT_ROOT'] ?? 'Unknown') . "</p>";
echo "<p>Script Path: " . __FILE__ . "</p>";

echo "<h3>2. File Permissions Check</h3>";
$files_to_check = [
    'config.php',
    'proses_login.php',
    'xss_monitoring_config.php',
    'index.php'
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        $perms = fileperms($file);
        $perms_octal = substr(sprintf('%o', $perms), -4);
        echo "<p>{$file}: {$perms_octal} " . (is_readable($file) ? '✓ Readable' : '✗ Not Readable') . "</p>";
    } else {
        echo "<p>{$file}: ✗ File not found</p>";
    }
}

echo "<h3>3. Database Connection Test</h3>";
try {
    // First, let's see what database credentials are being used
    echo "<p>Testing database connection...</p>";
    
    // Read config file to see current settings
    $config_content = file_get_contents('config.php');
    
    // Extract database settings using regex
    preg_match('/\$host\s*=\s*["\']([^"\']+)["\']/', $config_content, $host_match);
    preg_match('/\$user\s*=\s*["\']([^"\']+)["\']/', $config_content, $user_match);
    preg_match('/\$pass\s*=\s*["\']([^"\']*)["\']/', $config_content, $pass_match);
    preg_match('/\$dbname\s*=\s*["\']([^"\']+)["\']/', $config_content, $dbname_match);
    
    $host = $host_match[1] ?? 'not found';
    $user = $user_match[1] ?? 'not found';
    $pass_length = isset($pass_match[1]) ? strlen($pass_match[1]) : 0;
    $dbname = $dbname_match[1] ?? 'not found';
    
    echo "<p>Host: " . htmlspecialchars($host) . "</p>";
    echo "<p>Username: " . htmlspecialchars($user) . "</p>";
    echo "<p>Password length: " . $pass_length . " characters</p>";
    echo "<p>Database: " . htmlspecialchars($dbname) . "</p>";
    
    // Test connection with extracted credentials
    $test_host = $host_match[1] ?? 'localhost';
    $test_user = $user_match[1] ?? 'root';
    $test_pass = $pass_match[1] ?? '';
    $test_dbname = $dbname_match[1] ?? '';
    
    $test_conn = new mysqli($test_host, $test_user, $test_pass, $test_dbname);
    
    if ($test_conn->connect_error) {
        echo "<p>❌ Direct connection failed: " . htmlspecialchars($test_conn->connect_error) . "</p>";
        
        // Try without database name
        $test_conn2 = new mysqli($test_host, $test_user, $test_pass);
        if ($test_conn2->connect_error) {
            echo "<p>❌ Connection to MySQL server failed: " . htmlspecialchars($test_conn2->connect_error) . "</p>";
        } else {
            echo "<p>✅ MySQL server connection OK, but database '{$test_dbname}' might not exist</p>";
            
            // List available databases
            $result = $test_conn2->query("SHOW DATABASES");
            if ($result) {
                echo "<p>Available databases:</p><ul>";
                while ($row = $result->fetch_assoc()) {
                    echo "<li>" . htmlspecialchars($row['Database']) . "</li>";
                }
                echo "</ul>";
            }
        }
    } else {
        echo "<p>✅ Database connection successful!</p>";
        echo "<p>MySQL Version: " . $test_conn->server_info . "</p>";
        
        // Test if required tables exist
        $tables = ['admin', 'mahasiswa', 'rate_limiting', 'login_logs'];
        foreach ($tables as $table) {
            $result = $test_conn->query("SHOW TABLES LIKE '{$table}'");
            if ($result && $result->num_rows > 0) {
                echo "<p>✅ Table '{$table}' exists</p>";
            } else {
                echo "<p>❌ Table '{$table}' missing</p>";
            }
        }
    }
    
} catch (Exception $e) {
    echo "<p>❌ Database test exception: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3>4. PHP Extensions Check</h3>";
$required_extensions = ['mysqli', 'session', 'json', 'openssl', 'hash'];
foreach ($required_extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "<p>✅ {$ext} extension loaded</p>";
    } else {
        echo "<p>❌ {$ext} extension missing</p>";
    }
}

echo "<h3>5. Session Configuration</h3>";
echo "<p>Session Save Path: " . session_save_path() . "</p>";
echo "<p>Session Save Path Writable: " . (is_writable(session_save_path()) ? '✅ Yes' : '❌ No') . "</p>";
echo "<p>Session Module: " . session_module_name() . "</p>";

echo "<h3>6. Error Log Check</h3>";
$error_log = ini_get('error_log');
echo "<p>Error Log Location: " . ($error_log ?: 'Default location') . "</p>";

if ($error_log && file_exists($error_log)) {
    echo "<p>Recent errors from log:</p>";
    $log_content = file_get_contents($error_log);
    $lines = explode("\n", $log_content);
    $recent_lines = array_slice($lines, -20); // Last 20 lines
    echo "<pre style='background:#f0f0f0; padding:10px; max-height:300px; overflow:auto;'>";
    foreach ($recent_lines as $line) {
        if (trim($line) && (strpos($line, 'VunlTest') !== false || strpos($line, date('Y-m-d')) !== false)) {
            echo htmlspecialchars($line) . "\n";
        }
    }
    echo "</pre>";
}

echo "<h3>7. Try Loading Config</h3>";
try {
    ob_start(); // Capture any output
    include 'config.php';
    $config_output = ob_get_clean();
    
    if ($config_output) {
        echo "<p>Config output/warnings:</p>";
        echo "<pre style='background:#fff3cd; padding:10px;'>" . htmlspecialchars($config_output) . "</pre>";
    }
    
    if (isset($koneksi)) {
        echo "<p>✅ Config loaded, \$koneksi variable available</p>";
        if ($koneksi->ping()) {
            echo "<p>✅ Database connection is alive</p>";
        } else {
            echo "<p>❌ Database connection is dead</p>";
        }
    } else {
        echo "<p>❌ Config loaded but \$koneksi not available</p>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Config loading failed: " . htmlspecialchars($e->getMessage()) . "</p>";
} catch (Error $e) {
    echo "<p>❌ Config fatal error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3>8. Server Environment</h3>";
echo "<p>Operating System: " . php_uname() . "</p>";
echo "<p>Web Server User: " . (function_exists('posix_getpwuid') && function_exists('posix_geteuid') ? posix_getpwuid(posix_geteuid())['name'] : 'Unknown') . "</p>";
echo "<p>Current Working Directory: " . getcwd() . "</p>";
echo "<p>Include Path: " . get_include_path() . "</p>";

echo "<h3>9. Memory and Limits</h3>";
echo "<p>Memory Limit: " . ini_get('memory_limit') . "</p>";
echo "<p>Max Execution Time: " . ini_get('max_execution_time') . "</p>";
echo "<p>Current Memory Usage: " . memory_get_usage(true) . " bytes</p>";

echo "<p><strong>Diagnostic completed. Please check the results above to identify VPS-specific issues.</strong></p>";
?>
