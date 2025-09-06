<?php
// VPS-Optimized Configuration
// This version includes better error handling and VPS-specific considerations

// Error reporting for debugging (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0); // Set to 0 in production
ini_set('log_errors', 1);

// Security configurations - VPS optimized
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS on VPS
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);
ini_set('session.gc_maxlifetime', 1800); // 30 minutes

// Start session with security settings - with error handling
try {
    session_start([
        'cookie_lifetime' => 1800,
        'cookie_httponly' => true,
        'cookie_secure' => false, // Set to true if using HTTPS on VPS
        'cookie_samesite' => 'Strict',
        'use_strict_mode' => true,
        'use_only_cookies' => true,
        'use_trans_sid' => false,
        'sid_length' => 48,
        'sid_bits_per_character' => 6,
        'gc_maxlifetime' => 1800
    ]);
} catch (Exception $e) {
    // Fallback session start for VPS compatibility
    session_start();
}

// XSS Protection Functions
function escapeHtml($string) {
    if (is_null($string)) return '';
    return htmlspecialchars($string, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function escapeAttribute($string) {
    if (is_null($string)) return '';
    return htmlspecialchars($string, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function escapeJs($string) {
    return json_encode($string, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
}

function escapeUrl($string) {
    if (is_null($string)) return '';
    return urlencode($string);
}

function sanitizeInput($input) {
    if (is_array($input)) {
        foreach ($input as $key => $value) {
            $input[$key] = sanitizeInput($value);
        }
    } else {
        $input = trim($input);
        $input = stripslashes($input);
    }
    return $input;
}

// Content Security Policy and Security Headers
function setSecurityHeaders() {
    // Content Security Policy
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://js.hcaptcha.com https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; font-src 'self' https://cdn.jsdelivr.net; img-src 'self' data: https:; connect-src 'self' https://hcaptcha.com; frame-src https://hcaptcha.com;");
    
    // Additional security headers
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY");
    header("X-XSS-Protection: 1; mode=block");
    header("Referrer-Policy: strict-origin-when-cross-origin");
}

// Session security functions
function regenerateSessionId() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    }
}

function validateSession() {
    // Set security headers on every page load
    setSecurityHeaders();
    
    // Check if session needs regeneration (every 5 minutes)
    if (!isset($_SESSION['last_regeneration'])) {
        regenerateSessionId();
    } elseif (time() - $_SESSION['last_regeneration'] > 300) {
        regenerateSessionId();
    }
    
    // Check session expiration
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
        session_unset();
        session_destroy();
        header("Location: index.php?error=session_expired");
        exit;
    }
    $_SESSION['last_activity'] = time();
    
    // Validate IP address (optional, can cause issues with dynamic IPs)
    if (isset($_SESSION['ip_address']) && $_SESSION['ip_address'] !== getUserIP()) {
        session_unset();
        session_destroy();
        header("Location: index.php?error=security_violation");
        exit;
    }
}

function getUserIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    } else {
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }
}

// Database configuration - UPDATE THESE FOR YOUR VPS
$host = "localhost"; // Change if your database is on a different server
$user = "root"; // Change to your VPS database username
$pass = ""; // Change to your VPS database password
$dbname = "sia_dummy"; // Change to your VPS database name

// VPS Database Connection with enhanced error handling
$koneksi = null;
try {
    $koneksi = new mysqli($host, $user, $pass, $dbname);
    
    if ($koneksi->connect_error) {
        // Log the error for debugging
        error_log("Database connection failed: " . $koneksi->connect_error);
        
        // For production, you might want to show a generic error
        if (ini_get('display_errors')) {
            die("Database connection failed: " . $koneksi->connect_error);
        } else {
            die("Database connection failed. Please check your configuration.");
        }
    }
    
    // Set charset to prevent SQL injection via charset confusion
    $koneksi->set_charset("utf8mb4");
    
} catch (Exception $e) {
    error_log("Database connection exception: " . $e->getMessage());
    die("Database connection failed. Please check your configuration.");
}

// Rate limiting functions
class RateLimiter {
    private $db;
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    public function isBlocked($ip) {
        if (!$this->db) return false; // Safety check for VPS
        
        try {
            $stmt = $this->db->prepare("SELECT blocked_until FROM rate_limiting WHERE ip_address = ? AND blocked_until > NOW()");
            $stmt->bind_param("s", $ip);
            $stmt->execute();
            $result = $stmt->get_result();
            return $result->num_rows > 0;
        } catch (Exception $e) {
            error_log("Rate limiter error: " . $e->getMessage());
            return false;
        }
    }
    
    public function recordAttempt($ip, $success = false) {
        if (!$this->db) return false; // Safety check for VPS
        
        try {
            $this->cleanOldAttempts();
            
            if ($success) {
                // Reset attempts on successful login
                $stmt = $this->db->prepare("DELETE FROM rate_limiting WHERE ip_address = ?");
                $stmt->bind_param("s", $ip);
                $stmt->execute();
                return true;
            }
            
            // Check current attempts
            $stmt = $this->db->prepare("SELECT attempts FROM rate_limiting WHERE ip_address = ? AND last_attempt > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
            $stmt->bind_param("s", $ip);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $attempts = $row['attempts'] + 1;
                
                $blocked_until = null;
                if ($attempts >= 5) {
                    $blocked_until = date('Y-m-d H:i:s', time() + 900); // Block for 15 minutes
                }
                
                $stmt = $this->db->prepare("UPDATE rate_limiting SET attempts = ?, last_attempt = NOW(), blocked_until = ? WHERE ip_address = ?");
                $stmt->bind_param("iss", $attempts, $blocked_until, $ip);
                $stmt->execute();
            } else {
                $stmt = $this->db->prepare("INSERT INTO rate_limiting (ip_address, attempts, last_attempt) VALUES (?, 1, NOW()) ON DUPLICATE KEY UPDATE attempts = 1, last_attempt = NOW(), blocked_until = NULL");
                $stmt->bind_param("s", $ip);
                $stmt->execute();
            }
            
            return false;
        } catch (Exception $e) {
            error_log("Rate limiter record error: " . $e->getMessage());
            return false;
        }
    }
    
    private function cleanOldAttempts() {
        if (!$this->db) return; // Safety check for VPS
        
        try {
            $this->db->query("DELETE FROM rate_limiting WHERE last_attempt < DATE_SUB(NOW(), INTERVAL 1 HOUR)");
        } catch (Exception $e) {
            error_log("Rate limiter cleanup error: " . $e->getMessage());
        }
    }
}

// Initialize rate limiter with safety check
$rateLimiter = null;
if ($koneksi) {
    try {
        $rateLimiter = new RateLimiter($koneksi);
    } catch (Exception $e) {
        error_log("Rate limiter initialization error: " . $e->getMessage());
    }
}

// Two-factor authentication functions
function generateTwoFactorSecret($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

function generateTwoFactorCode($secret, $time = null) {
    if ($time === null) {
        $time = floor(time() / 30);
    }
    $hash = hash_hmac('sha1', pack('N*', 0) . pack('N*', $time), $secret, true);
    $offset = ord($hash[19]) & 0xf;
    $code = (
        ((ord($hash[$offset+0]) & 0x7f) << 24) |
        ((ord($hash[$offset+1]) & 0xff) << 16) |
        ((ord($hash[$offset+2]) & 0xff) << 8) |
        (ord($hash[$offset+3]) & 0xff)
    ) % 1000000;
    return sprintf('%06d', $code);
}

function verifyTwoFactorCode($secret, $code, $window = 1) {
    $time = floor(time() / 30);
    for ($i = -$window; $i <= $window; $i++) {
        $test_time = $time + $i;
        if (generateTwoFactorCode($secret, $test_time) === $code) {
            return true;
        }
    }
    return false;
}

// Generate secure 2FA access link
function generate2FAAccessLink() {
    global $koneksi;
    
    if (!$koneksi) return "#"; // Safety check for VPS
    
    try {
        // Clean up expired tokens first
        $stmt = $koneksi->prepare("DELETE FROM two_factor_access_tokens WHERE expires_at < NOW()");
        $stmt->execute();
        
        // Get user info
        $user_id = '';
        $user_type = '';
        
        if (isset($_SESSION['username'])) {
            $user_id = $_SESSION['username'];
            $user_type = 'admin';
        } elseif (isset($_SESSION['nim'])) {
            $user_id = $_SESSION['nim'];
            $user_type = 'mahasiswa';
        } elseif (isset($_SESSION['temp_user']) && isset($_SESSION['temp_user_type'])) {
            // Handle temporary session during 2FA login process
            $temp_user = $_SESSION['temp_user'];
            $temp_user_type = $_SESSION['temp_user_type'];
            $user_id = $temp_user[$temp_user_type === 'admin' ? 'username' : 'nim'];
            $user_type = $temp_user_type;
        } else {
            return "#"; // Invalid session
        }
        
        // Generate new token if needed or if current one is expired
        if (!isset($_SESSION['2fa_access_token']) || 
            !isset($_SESSION['2fa_token_created']) || 
            (time() - $_SESSION['2fa_token_created']) > 300) {
            
            $new_token = bin2hex(random_bytes(32));
            $session_id = session_id();
            $ip_address = getUserIP();
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            $expires_at = date('Y-m-d H:i:s', time() + 300); // 5 minutes
            
            // Deactivate old tokens for this user
            $stmt = $koneksi->prepare("UPDATE two_factor_access_tokens SET is_active = FALSE WHERE user_id = ? AND user_type = ?");
            $stmt->bind_param("ss", $user_id, $user_type);
            $stmt->execute();
            
            // Insert new token
            $stmt = $koneksi->prepare("INSERT INTO two_factor_access_tokens (user_id, user_type, session_id, access_token, ip_address, user_agent, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss", $user_id, $user_type, $session_id, $new_token, $ip_address, $user_agent, $expires_at);
            $stmt->execute();
            
            $_SESSION['2fa_access_token'] = $new_token;
            $_SESSION['2fa_token_created'] = time();
        }
        
        return "view_2fa_code.php?token=" . $_SESSION['2fa_access_token'];
    } catch (Exception $e) {
        error_log("2FA token generation error: " . $e->getMessage());
        return "#";
    }
}

// Security logging function
function logSecurityEvent($user_id, $user_type, $status, $failure_reason = null) {
    global $koneksi;
    
    if (!$koneksi) return; // Safety check for VPS
    
    try {
        $ip = getUserIP();
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $stmt = $koneksi->prepare("INSERT INTO login_logs (user_id, user_type, ip_address, user_agent, login_status, failure_reason) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $user_id, $user_type, $ip, $user_agent, $status, $failure_reason);
        $stmt->execute();
    } catch (Exception $e) {
        error_log("Security logging error: " . $e->getMessage());
    }
}

// CSRF Protection
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// hCaptcha verification function
function verifyHCaptcha($response) {
    $secret_key = 'ES_be8ec183da3945748586fee278c53c7b';
    $verify_url = 'https://hcaptcha.com/siteverify';
    
    $data = array(
        'secret' => $secret_key,
        'response' => $response,
        'remoteip' => getUserIP()
    );
    
    $options = array(
        'http' => array(
            'header' => "Content-type: application/x-www-form-urlencoded\r\n",
            'method' => 'POST',
            'content' => http_build_query($data),
            'timeout' => 10 // Add timeout for VPS
        )
    );
    
    $context = stream_context_create($options);
    $result = @file_get_contents($verify_url, false, $context);
    
    if ($result === FALSE) {
        error_log("hCaptcha verification failed - network error");
        return false;
    }
    
    $response_data = json_decode($result, true);
    return isset($response_data['success']) && $response_data['success'] === true;
}

// Clean up expired 2FA tokens
function cleanup2FATokens() {
    global $koneksi;
    
    if (!isset($koneksi) || !$koneksi) {
        return; // Exit if database connection is not available
    }
    
    try {
        $stmt = $koneksi->prepare("DELETE FROM two_factor_access_tokens WHERE expires_at < NOW() OR is_active = FALSE");
        if ($stmt) {
            $stmt->execute();
        }
    } catch (Exception $e) {
        error_log("2FA cleanup error: " . $e->getMessage());
    }
}

// Call cleanup on every page load (with random chance to avoid performance issues)
if (mt_rand(1, 100) <= 5) { // 5% chance
    cleanup2FATokens();
}
?>
