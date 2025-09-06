<?php
// VPS Configuration Template
// Copy this file and modify the database settings for your VPS

// Common VPS database configurations - uncomment the one that matches your setup

// Option 1: cPanel/WHM with MySQL (most common)
/*
$host = "localhost";
$user = "yourdomain_username";  // Usually: yourdomain_dbuser
$pass = "your_database_password";
$dbname = "yourdomain_dbname";  // Usually: yourdomain_database
*/

// Option 2: Plesk Panel
/*
$host = "localhost";
$user = "database_username";
$pass = "database_password";
$dbname = "database_name";
*/

// Option 3: DirectAdmin
/*
$host = "localhost";
$user = "username_dbname";
$pass = "database_password";
$dbname = "username_dbname";
*/

// Option 4: Cloud hosting (like DigitalOcean, AWS RDS, etc.)
/*
$host = "your-database-host.amazonaws.com";  // or IP address
$user = "database_username";
$pass = "database_password";
$dbname = "database_name";
*/

// Option 5: Shared hosting
/*
$host = "localhost";
$user = "hosting_account_db_user";
$pass = "database_password";
$dbname = "hosting_account_database";
*/

// Current XAMPP settings (for reference)
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "sia_dummy";

// Test the connection
echo "<h2>VPS Database Connection Test</h2>";

try {
    $test_connection = new mysqli($host, $user, $pass, $dbname);
    
    if ($test_connection->connect_error) {
        echo "<p style='color:red;'>❌ Connection failed: " . htmlspecialchars($test_connection->connect_error) . "</p>";
        
        // Provide specific guidance based on error
        if (strpos($test_connection->connect_error, 'Access denied') !== false) {
            echo "<h3>Access Denied Error - Common Solutions:</h3>";
            echo "<ul>";
            echo "<li>Check your database username and password</li>";
            echo "<li>Ensure the database user has been created in your hosting panel</li>";
            echo "<li>Make sure the user has been assigned to the database</li>";
            echo "<li>Check if your hosting provider requires a prefix for database names</li>";
            echo "</ul>";
        } elseif (strpos($test_connection->connect_error, 'Unknown database') !== false) {
            echo "<h3>Unknown Database Error - Solutions:</h3>";
            echo "<ul>";
            echo "<li>Create the database in your hosting control panel</li>";
            echo "<li>Check if your hosting provider requires a username prefix for database names</li>";
            echo "<li>Import the database.sql file to create the required tables</li>";
            echo "</ul>";
        } elseif (strpos($test_connection->connect_error, "Can't connect") !== false) {
            echo "<h3>Connection Error - Solutions:</h3>";
            echo "<ul>";
            echo "<li>Check if MySQL service is running on your VPS</li>";
            echo "<li>Verify the hostname (might not be 'localhost' on some VPS)</li>";
            echo "<li>Check firewall settings</li>";
            echo "<li>Ensure MySQL is configured to accept connections</li>";
            echo "</ul>";
        }
        
        // Try connecting without database name to test server connection
        $test_server = new mysqli($host, $user, $pass);
        if ($test_server->connect_error) {
            echo "<p style='color:red;'>❌ Cannot connect to MySQL server at all</p>";
        } else {
            echo "<p style='color:orange;'>✓ Can connect to MySQL server, but database '{$dbname}' doesn't exist or access denied</p>";
            
            // Show available databases
            $result = $test_server->query("SHOW DATABASES");
            if ($result) {
                echo "<p><strong>Available databases:</strong></p><ul>";
                while ($row = $result->fetch_assoc()) {
                    echo "<li>" . htmlspecialchars($row['Database']) . "</li>";
                }
                echo "</ul>";
            }
        }
        
    } else {
        echo "<p style='color:green;'>✅ Database connection successful!</p>";
        echo "<p>Server Info: " . $test_connection->server_info . "</p>";
        echo "<p>Host Info: " . $test_connection->host_info . "</p>";
        
        // Check if tables exist
        echo "<h3>Checking Required Tables:</h3>";
        $required_tables = ['admin', 'mahasiswa', 'rate_limiting', 'login_logs', 'two_factor_access_tokens'];
        
        foreach ($required_tables as $table) {
            $result = $test_connection->query("SHOW TABLES LIKE '{$table}'");
            if ($result && $result->num_rows > 0) {
                echo "<p style='color:green;'>✅ Table '{$table}' exists</p>";
            } else {
                echo "<p style='color:red;'>❌ Table '{$table}' missing</p>";
            }
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color:red;'>❌ Exception: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>If connection failed, update the database credentials above</li>";
echo "<li>If tables are missing, import the database.sql file</li>";
echo "<li>Update your main config.php file with the working credentials</li>";
echo "<li>Test the login functionality</li>";
echo "</ol>";

echo "<h3>Common VPS Issues:</h3>";
echo "<ul>";
echo "<li><strong>Database Prefixes:</strong> Many hosting providers require database names and usernames to be prefixed with your account name</li>";
echo "<li><strong>Remote Database:</strong> Some VPS setups use a separate database server</li>";
echo "<li><strong>Firewall:</strong> Ensure MySQL port (3306) is not blocked</li>";
echo "<li><strong>PHP Extensions:</strong> Ensure mysqli extension is installed</li>";
echo "<li><strong>File Permissions:</strong> Check that PHP can read your config files</li>";
echo "</ul>";
?>
