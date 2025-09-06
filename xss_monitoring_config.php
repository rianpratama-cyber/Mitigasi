<?php
/**
 * XSS Monitoring Configuration and Setup
 * Creates necessary database tables and configures XSS detection
 * 
 * Date: September 5, 2025
 * Version: 1.0
 */

// Only include config.php if not already loaded
if (!isset($koneksi)) {
    include_once 'config.php';
}

// Enable XSS auto-scanning
define('XSS_AUTO_SCAN', true);

// Create necessary database tables
function createXSSMonitoringTables($db) {
    // XSS attack logs table
    $sql_xss_logs = "CREATE TABLE IF NOT EXISTS xss_attack_logs (
        id INT PRIMARY KEY AUTO_INCREMENT,
        attack_type VARCHAR(50) NOT NULL,
        risk_level ENUM('LOW', 'MEDIUM', 'HIGH', 'CRITICAL') NOT NULL,
        detected_payload TEXT NOT NULL,
        original_input TEXT NOT NULL,
        source_parameter VARCHAR(100),
        source_page VARCHAR(255),
        ip_address VARCHAR(45) NOT NULL,
        user_agent TEXT,
        user_id VARCHAR(50),
        session_id VARCHAR(128),
        referer VARCHAR(500),
        request_method VARCHAR(10),
        request_uri TEXT,
        headers TEXT,
        timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        is_blocked BOOLEAN DEFAULT TRUE,
        false_positive BOOLEAN DEFAULT FALSE,
        INDEX idx_ip (ip_address),
        INDEX idx_timestamp (timestamp),
        INDEX idx_risk (risk_level),
        INDEX idx_attack_type (attack_type),
        INDEX idx_user_id (user_id),
        INDEX idx_false_positive (false_positive)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    // Blocked IPs table
    $sql_blocked_ips = "CREATE TABLE IF NOT EXISTS blocked_ips (
        id INT PRIMARY KEY AUTO_INCREMENT,
        ip_address VARCHAR(45) NOT NULL UNIQUE,
        reason VARCHAR(255) NOT NULL,
        blocked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        blocked_until TIMESTAMP NULL,
        is_active BOOLEAN DEFAULT TRUE,
        created_by VARCHAR(50) DEFAULT 'system',
        INDEX idx_ip (ip_address),
        INDEX idx_blocked_until (blocked_until),
        INDEX idx_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    // Rate limiting table (if not exists)
    $sql_rate_limiting = "CREATE TABLE IF NOT EXISTS rate_limiting (
        id INT PRIMARY KEY AUTO_INCREMENT,
        ip_address VARCHAR(45) NOT NULL UNIQUE,
        attempts INT DEFAULT 1,
        last_attempt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        blocked_until TIMESTAMP NULL,
        INDEX idx_ip (ip_address),
        INDEX idx_last_attempt (last_attempt)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    // XSS monitoring settings table
    $sql_xss_settings = "CREATE TABLE IF NOT EXISTS xss_monitoring_settings (
        id INT PRIMARY KEY AUTO_INCREMENT,
        setting_name VARCHAR(100) NOT NULL UNIQUE,
        setting_value TEXT NOT NULL,
        description TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    try {
        $db->query($sql_xss_logs);
        $db->query($sql_blocked_ips);
        $db->query($sql_rate_limiting);
        $db->query($sql_xss_settings);
        
        // Insert default settings
        $default_settings = [
            ['auto_scan_enabled', '1', 'Enable automatic XSS scanning on all requests'],
            ['auto_block_critical', '1', 'Automatically block requests with critical XSS attempts'],
            ['alert_threshold', '5', 'Number of attacks before sending alert'],
            ['cleanup_days', '30', 'Days to keep XSS logs before cleanup'],
            ['whitelist_ips', '', 'Comma-separated list of whitelisted IP addresses'],
            ['notification_email', '', 'Email address for security notifications']
        ];
        
        foreach ($default_settings as $setting) {
            $stmt = $db->prepare("INSERT IGNORE INTO xss_monitoring_settings (setting_name, setting_value, description) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $setting[0], $setting[1], $setting[2]);
            $stmt->execute();
        }
        
        echo "✅ XSS monitoring tables created successfully!\n";
        return true;
        
    } catch (Exception $e) {
        echo "❌ Error creating tables: " . $e->getMessage() . "\n";
        return false;
    }
}

// Function to silently ensure tables exist (no output)
function ensureXSSTablesExist($db) {
    // Check if main table exists first
    $check = $db->query("SHOW TABLES LIKE 'xss_attack_logs'");
    if ($check->num_rows > 0) {
        return true; // Tables already exist
    }
    
    // Create tables silently
    $sql_xss_logs = "CREATE TABLE IF NOT EXISTS xss_attack_logs (
        id INT PRIMARY KEY AUTO_INCREMENT,
        attack_type VARCHAR(50) NOT NULL,
        risk_level ENUM('LOW', 'MEDIUM', 'HIGH', 'CRITICAL') NOT NULL,
        detected_payload TEXT NOT NULL,
        original_input TEXT NOT NULL,
        source_parameter VARCHAR(100),
        source_page VARCHAR(255),
        ip_address VARCHAR(45) NOT NULL,
        user_agent TEXT,
        user_id VARCHAR(50),
        session_id VARCHAR(128),
        referer VARCHAR(500),
        request_method VARCHAR(10),
        request_uri TEXT,
        headers TEXT,
        timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        is_blocked BOOLEAN DEFAULT TRUE,
        false_positive BOOLEAN DEFAULT FALSE,
        INDEX idx_ip (ip_address),
        INDEX idx_timestamp (timestamp),
        INDEX idx_risk (risk_level),
        INDEX idx_attack_type (attack_type),
        INDEX idx_user_id (user_id),
        INDEX idx_false_positive (false_positive)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $sql_blocked_ips = "CREATE TABLE IF NOT EXISTS blocked_ips (
        id INT PRIMARY KEY AUTO_INCREMENT,
        ip_address VARCHAR(45) NOT NULL UNIQUE,
        reason VARCHAR(255) NOT NULL,
        blocked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        blocked_until TIMESTAMP NULL,
        is_active BOOLEAN DEFAULT TRUE,
        created_by VARCHAR(50) DEFAULT 'system',
        INDEX idx_ip (ip_address),
        INDEX idx_blocked_until (blocked_until),
        INDEX idx_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $sql_rate_limiting = "CREATE TABLE IF NOT EXISTS rate_limiting (
        id INT PRIMARY KEY AUTO_INCREMENT,
        ip_address VARCHAR(45) NOT NULL UNIQUE,
        attempts INT DEFAULT 1,
        last_attempt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        blocked_until TIMESTAMP NULL,
        INDEX idx_ip (ip_address),
        INDEX idx_last_attempt (last_attempt)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    $sql_xss_settings = "CREATE TABLE IF NOT EXISTS xss_monitoring_settings (
        id INT PRIMARY KEY AUTO_INCREMENT,
        setting_name VARCHAR(100) NOT NULL UNIQUE,
        setting_value TEXT NOT NULL,
        description TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    try {
        $db->query($sql_xss_logs);
        $db->query($sql_blocked_ips);
        $db->query($sql_rate_limiting);
        $db->query($sql_xss_settings);
        
        // Insert default settings silently
        $default_settings = [
            ['auto_scan_enabled', '1', 'Enable automatic XSS scanning on all requests'],
            ['auto_block_critical', '1', 'Automatically block requests with critical XSS attempts'],
            ['alert_threshold', '5', 'Number of attacks before sending alert'],
            ['cleanup_days', '30', 'Days to keep XSS logs before cleanup'],
            ['whitelist_ips', '', 'Comma-separated list of whitelisted IP addresses'],
            ['notification_email', '', 'Email address for security notifications']
        ];
        
        foreach ($default_settings as $setting) {
            $stmt = $db->prepare("INSERT IGNORE INTO xss_monitoring_settings (setting_name, setting_value, description) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $setting[0], $setting[1], $setting[2]);
            $stmt->execute();
        }
        
        return true;
        
    } catch (Exception $e) {
        error_log("XSS monitoring table creation error: " . $e->getMessage());
        return false;
    }
}

// Function to check if IP is whitelisted
function isWhitelistedIP($ip) {
    global $koneksi;
    
    if (!isset($koneksi) || !$koneksi) {
        return false; // If no DB connection, don't whitelist
    }
    
    $stmt = $koneksi->prepare("SELECT setting_value FROM xss_monitoring_settings WHERE setting_name = 'whitelist_ips'");
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if ($result && !empty($result['setting_value'])) {
        $whitelist = array_map('trim', explode(',', $result['setting_value']));
        return in_array($ip, $whitelist);
    }
    
    return false;
}

// Function to check if IP is blocked
function isIPBlocked($ip) {
    global $koneksi;
    
    if (!isset($koneksi) || !$koneksi) {
        return false; // If no DB connection, don't block
    }
    
    $stmt = $koneksi->prepare("SELECT id FROM blocked_ips WHERE ip_address = ? AND blocked_until > NOW() AND is_active = TRUE");
    $stmt->bind_param("s", $ip);
    $stmt->execute();
    
    return $stmt->get_result()->num_rows > 0;
}

// Function to clean up old logs automatically
function cleanupOldLogs() {
    global $koneksi;
    
    if (!isset($koneksi) || !$koneksi) {
        return 0; // Return 0 if no DB connection
    }
    
    $stmt = $koneksi->prepare("SELECT setting_value FROM xss_monitoring_settings WHERE setting_name = 'cleanup_days'");
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    $cleanup_days = $result ? intval($result['setting_value']) : 30;
    
    $cleanup_stmt = $koneksi->prepare("DELETE FROM xss_attack_logs WHERE timestamp < DATE_SUB(NOW(), INTERVAL ? DAY)");
    $cleanup_stmt->bind_param("i", $cleanup_days);
    $cleanup_stmt->execute();
    
    return $cleanup_stmt->affected_rows;
}

// Create tables silently on first run (no output)
if (isset($koneksi)) {
    ensureXSSTablesExist($koneksi);
}

// Auto-cleanup old logs (run occasionally)
if (random_int(1, 100) === 1) { // 1% chance on each page load
    cleanupOldLogs();
}

// XSS monitoring middleware
function xssMonitoringMiddleware() {
    global $koneksi;
    
    if (!isset($koneksi) || !$koneksi) {
        return; // Skip monitoring if no DB connection
    }
    
    $user_ip = getUserIP();
    
    // Skip monitoring for whitelisted IPs
    if (isWhitelistedIP($user_ip)) {
        return;
    }
    
    // Check if IP is blocked
    if (isIPBlocked($user_ip)) {
        http_response_code(403);
        die('
            <!DOCTYPE html>
            <html>
            <head>
                <title>Access Blocked</title>
                <style>
                    body { font-family: Arial, sans-serif; text-align: center; padding: 50px; background: #f8f9fa; }
                    .blocked { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto; }
                    .icon { font-size: 48px; color: #dc3545; margin-bottom: 20px; }
                    h1 { color: #dc3545; margin-bottom: 20px; }
                    p { color: #6c757d; line-height: 1.6; }
                </style>
            </head>
            <body>
                <div class="blocked">
                    <div class="icon">🛡️</div>
                    <h1>Access Blocked</h1>
                    <p>Your IP address has been temporarily blocked due to suspicious activity.</p>
                    <p>If you believe this is an error, please contact the administrator.</p>
                    <p><strong>IP:</strong> ' . htmlspecialchars($user_ip) . '</p>
                </div>
            </body>
            </html>
        ');
    }
    
    // Initialize XSS detector and scan
    if (class_exists('XSSDetector')) {
        $xss_detector = new XSSDetector($koneksi);
        $detected_attacks = $xss_detector->scanAllInput();
        
        if (!empty($detected_attacks)) {
            // Check for critical attacks
            $critical_attacks = array_filter($detected_attacks, function($attack) {
                return $attack['risk_level'] === 'CRITICAL';
            });
            
            // Auto-block for critical attacks
            $stmt = $koneksi->prepare("SELECT setting_value FROM xss_monitoring_settings WHERE setting_name = 'auto_block_critical'");
            $stmt->execute();
            $auto_block = $stmt->get_result()->fetch_assoc()['setting_value'] ?? '1';
            
            if ($auto_block === '1' && !empty($critical_attacks)) {
                // Block IP for 24 hours
                $block_stmt = $koneksi->prepare("INSERT IGNORE INTO blocked_ips (ip_address, reason, blocked_until) VALUES (?, 'Critical XSS attack detected', DATE_ADD(NOW(), INTERVAL 24 HOUR))");
                $block_stmt->bind_param("s", $user_ip);
                $block_stmt->execute();
                
                http_response_code(403);
                die('
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <title>Security Violation</title>
                        <style>
                            body { font-family: Arial, sans-serif; text-align: center; padding: 50px; background: #f8f9fa; }
                            .violation { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto; }
                            .icon { font-size: 48px; color: #dc3545; margin-bottom: 20px; }
                            h1 { color: #dc3545; margin-bottom: 20px; }
                            p { color: #6c757d; line-height: 1.6; }
                        </style>
                    </head>
                    <body>
                        <div class="violation">
                            <div class="icon">⚠️</div>
                            <h1>Security Violation Detected</h1>
                            <p>A critical security violation has been detected and logged.</p>
                            <p>Your access has been temporarily restricted.</p>
                            <p><strong>Incident ID:</strong> XSS-' . time() . '</p>
                        </div>
                    </body>
                    </html>
                ');
            }
        }
    }
}

// Function to get user IP
if (!function_exists('getUserIP')) {
    function getUserIP() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        } else {
            return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        }
    }
}

// Initialize XSS monitoring on every request
if (!defined('XSS_MONITORING_INITIALIZED')) {
    define('XSS_MONITORING_INITIALIZED', true);
    
    // Only run monitoring if not in CLI mode
    if (php_sapi_name() !== 'cli') {
        xssMonitoringMiddleware();
    }
}
?>
