<?php
/**
 * XSS Attack Detection and Logging System
 * Detects and logs all XSS attack attempts
 * 
 * Date: September 5, 2025
 * Version: 1.0
 */

class XSSDetector {
    private $db;
    private $suspicious_patterns;
    private $high_risk_patterns;
    private $log_table = 'xss_attack_logs';
    
    public function __construct($database) {
        $this->db = $database;
        $this->initializePatterns();
        $this->createLogTable();
    }
    
    /**
     * Initialize XSS detection patterns
     */
    private function initializePatterns() {
        // Common XSS attack patterns
        $this->suspicious_patterns = [
            // Script tags
            '/<script[^>]*>.*?<\/script>/is',
            '/<script[^>]*>/i',
            '/javascript:/i',
            '/vbscript:/i',
            
            // Event handlers
            '/on\w+\s*=/i',
            '/onload\s*=/i',
            '/onerror\s*=/i',
            '/onclick\s*=/i',
            '/onmouseover\s*=/i',
            '/onfocus\s*=/i',
            '/onblur\s*=/i',
            '/onchange\s*=/i',
            '/onsubmit\s*=/i',
            
            // HTML entities and encoding attempts
            '/&lt;script/i',
            '/&gt;/i',
            '/&#x?[0-9a-f]+;/i',
            '/%3C/i',
            '/%3E/i',
            '/%22/i',
            '/%27/i',
            
            // SVG and XML attacks
            '/<svg[^>]*>/i',
            '/<iframe[^>]*>/i',
            '/<embed[^>]*>/i',
            '/<object[^>]*>/i',
            '/<applet[^>]*>/i',
            
            // Data URIs
            '/data:\s*text\/html/i',
            '/data:\s*application\/javascript/i',
            
            // CSS expressions
            '/expression\s*\(/i',
            '/behavior\s*:/i',
            
            // Common XSS payloads
            '/alert\s*\(/i',
            '/confirm\s*\(/i',
            '/prompt\s*\(/i',
            '/document\.cookie/i',
            '/document\.write/i',
            '/innerHTML/i',
            '/eval\s*\(/i',
            '/setTimeout/i',
            '/setInterval/i',
            
            // Protocol handlers
            '/livescript:/i',
            '/mocha:/i',
            '/view-source:/i',
            
            // Base64 encoded attempts
            '/YWxlcnQ/i', // alert
            '/dmFyIA/i',  // var 
            '/ZXZhbA/i',  // eval
            
            // CSS injection
            '/import\s+/i',
            '/@import/i',
            '/url\s*\(/i',
            
            // Meta refresh
            '/<meta[^>]*refresh/i',
            
            // Form manipulation
            '/<form[^>]*>/i',
            '/<input[^>]*>/i',
            
            // Common bypasses
            '/\+\/v8/i',
            '/\+\/v9/i',
            '/javas\s*cript/i',
            '/java\s*script/i',
        ];
        
        // High-risk patterns that are almost certainly attacks
        $this->high_risk_patterns = [
            '/<script[^>]*>.*alert.*<\/script>/is',
            '/javascript:.*alert/i',
            '/on\w+\s*=.*alert/i',
            '/document\.cookie/i',
            '/window\.location/i',
            '/<iframe[^>]*src\s*=\s*["\']javascript:/i',
            '/eval\s*\(.*\)/i',
            '/setTimeout\s*\(.*alert/i',
            '/document\.write\s*\(/i',
            '/<svg[^>]*onload/i',
        ];
    }
    
    /**
     * Create XSS attack logs table if it doesn't exist
     */
    private function createLogTable() {
        $sql = "CREATE TABLE IF NOT EXISTS {$this->log_table} (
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
            INDEX idx_attack_type (attack_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        $this->db->query($sql);
    }
    
    /**
     * Scan all input for XSS attempts
     */
    public function scanAllInput() {
        $attacks_detected = [];
        
        // Scan GET parameters
        foreach ($_GET as $key => $value) {
            $result = $this->scanInput($value, 'GET', $key);
            if ($result) {
                $attacks_detected[] = $result;
            }
        }
        
        // Scan POST parameters
        foreach ($_POST as $key => $value) {
            $result = $this->scanInput($value, 'POST', $key);
            if ($result) {
                $attacks_detected[] = $result;
            }
        }
        
        // Scan COOKIE values
        foreach ($_COOKIE as $key => $value) {
            $result = $this->scanInput($value, 'COOKIE', $key);
            if ($result) {
                $attacks_detected[] = $result;
            }
        }
        
        // Scan HTTP headers for XSS
        $headers_to_scan = ['HTTP_USER_AGENT', 'HTTP_REFERER', 'HTTP_X_FORWARDED_FOR'];
        foreach ($headers_to_scan as $header) {
            if (isset($_SERVER[$header])) {
                $result = $this->scanInput($_SERVER[$header], 'HEADER', $header);
                if ($result) {
                    $attacks_detected[] = $result;
                }
            }
        }
        
        return $attacks_detected;
    }
    
    /**
     * Scan individual input for XSS patterns
     */
    public function scanInput($input, $source = 'UNKNOWN', $parameter = '') {
        if (empty($input) || !is_string($input)) {
            return false;
        }
        
        $decoded_input = $this->decodeInput($input);
        $risk_level = 'LOW';
        $attack_type = 'UNKNOWN';
        $matched_patterns = [];
        
        // Check high-risk patterns first
        foreach ($this->high_risk_patterns as $pattern) {
            if (preg_match($pattern, $decoded_input)) {
                $risk_level = 'CRITICAL';
                $attack_type = $this->getAttackType($pattern);
                $matched_patterns[] = $pattern;
                break;
            }
        }
        
        // Check suspicious patterns if not high-risk
        if ($risk_level === 'LOW') {
            $suspicious_count = 0;
            foreach ($this->suspicious_patterns as $pattern) {
                if (preg_match($pattern, $decoded_input)) {
                    $suspicious_count++;
                    $matched_patterns[] = $pattern;
                    $attack_type = $this->getAttackType($pattern);
                }
            }
            
            if ($suspicious_count > 0) {
                if ($suspicious_count >= 3) {
                    $risk_level = 'HIGH';
                } elseif ($suspicious_count >= 2) {
                    $risk_level = 'MEDIUM';
                } else {
                    $risk_level = 'LOW';
                }
            }
        }
        
        // If patterns matched, log the attack
        if (!empty($matched_patterns)) {
            $attack_data = [
                'attack_type' => $attack_type,
                'risk_level' => $risk_level,
                'detected_payload' => implode(' | ', $matched_patterns),
                'original_input' => $input,
                'decoded_input' => $decoded_input,
                'source_parameter' => $parameter,
                'source' => $source
            ];
            
            $this->logAttack($attack_data);
            return $attack_data;
        }
        
        return false;
    }
    
    /**
     * Decode various encoding attempts
     */
    private function decodeInput($input) {
        $decoded = $input;
        
        // URL decode multiple times
        for ($i = 0; $i < 3; $i++) {
            $decoded = urldecode($decoded);
        }
        
        // HTML entity decode
        $decoded = html_entity_decode($decoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        
        // Base64 decode attempts
        if (preg_match('/^[a-zA-Z0-9\/\+]+=*$/', $decoded) && strlen($decoded) % 4 === 0) {
            $base64_decoded = base64_decode($decoded, true);
            if ($base64_decoded !== false && mb_check_encoding($base64_decoded, 'UTF-8')) {
                $decoded .= ' ' . $base64_decoded;
            }
        }
        
        // Convert to lowercase for pattern matching
        return strtolower($decoded);
    }
    
    /**
     * Determine attack type based on pattern
     */
    private function getAttackType($pattern) {
        if (strpos($pattern, 'script') !== false) return 'SCRIPT_INJECTION';
        if (strpos($pattern, 'on\\w+') !== false) return 'EVENT_HANDLER';
        if (strpos($pattern, 'javascript:') !== false) return 'JAVASCRIPT_PROTOCOL';
        if (strpos($pattern, 'iframe') !== false) return 'IFRAME_INJECTION';
        if (strpos($pattern, 'svg') !== false) return 'SVG_INJECTION';
        if (strpos($pattern, 'alert') !== false) return 'ALERT_EXECUTION';
        if (strpos($pattern, 'cookie') !== false) return 'COOKIE_THEFT';
        if (strpos($pattern, 'eval') !== false) return 'CODE_EVALUATION';
        if (strpos($pattern, 'data:') !== false) return 'DATA_URI_INJECTION';
        if (strpos($pattern, 'expression') !== false) return 'CSS_EXPRESSION';
        return 'GENERIC_XSS';
    }
    
    /**
     * Log attack attempt to database
     */
    private function logAttack($attack_data) {
        $stmt = $this->db->prepare("
            INSERT INTO {$this->log_table} (
                attack_type, risk_level, detected_payload, original_input, 
                source_parameter, source_page, ip_address, user_agent, 
                user_id, session_id, referer, request_method, request_uri, headers
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $ip_address = $this->getUserIP();
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $user_id = $_SESSION['username'] ?? $_SESSION['nim'] ?? 'anonymous';
        $session_id = session_id();
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        $request_method = $_SERVER['REQUEST_METHOD'] ?? '';
        $request_uri = $_SERVER['REQUEST_URI'] ?? '';
        $source_page = $_SERVER['PHP_SELF'] ?? '';
        $headers = json_encode($this->getRelevantHeaders());
        
        $stmt->bind_param(
            "ssssssssssssss",
            $attack_data['attack_type'],
            $attack_data['risk_level'],
            $attack_data['detected_payload'],
            $attack_data['original_input'],
            $attack_data['source_parameter'],
            $source_page,
            $ip_address,
            $user_agent,
            $user_id,
            $session_id,
            $referer,
            $request_method,
            $request_uri,
            $headers
        );
        
        $stmt->execute();
    }
    
    /**
     * Get user IP address
     */
    private function getUserIP() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        } else {
            return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        }
    }
    
    /**
     * Get relevant HTTP headers for logging
     */
    private function getRelevantHeaders() {
        $headers = [];
        $relevant_headers = [
            'HTTP_USER_AGENT', 'HTTP_REFERER', 'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP', 'HTTP_ACCEPT', 'HTTP_ACCEPT_LANGUAGE',
            'HTTP_ACCEPT_ENCODING', 'HTTP_CONNECTION', 'HTTP_CACHE_CONTROL'
        ];
        
        foreach ($relevant_headers as $header) {
            if (isset($_SERVER[$header])) {
                $headers[$header] = $_SERVER[$header];
            }
        }
        
        return $headers;
    }
    
    /**
     * Get attack statistics
     */
    public function getAttackStats($timeframe = '24 HOUR') {
        $sql = "SELECT 
                    attack_type,
                    risk_level,
                    COUNT(*) as count,
                    COUNT(DISTINCT ip_address) as unique_ips
                FROM {$this->log_table} 
                WHERE timestamp >= DATE_SUB(NOW(), INTERVAL {$timeframe})
                GROUP BY attack_type, risk_level
                ORDER BY count DESC";
        
        $result = $this->db->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Get recent attacks
     */
    public function getRecentAttacks($limit = 50) {
        $sql = "SELECT * FROM {$this->log_table} 
                ORDER BY timestamp DESC 
                LIMIT ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Block IP address after multiple attacks
     */
    public function checkAndBlockIP($ip_address, $threshold = 5, $timeframe = '1 HOUR') {
        $sql = "SELECT COUNT(*) as attack_count 
                FROM {$this->log_table} 
                WHERE ip_address = ? 
                AND timestamp >= DATE_SUB(NOW(), INTERVAL {$timeframe})
                AND risk_level IN ('HIGH', 'CRITICAL')";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("s", $ip_address);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if ($result['attack_count'] >= $threshold) {
            // Add to blocked IPs table
            $block_sql = "INSERT IGNORE INTO blocked_ips (ip_address, reason, blocked_until) 
                         VALUES (?, 'Multiple XSS attempts', DATE_ADD(NOW(), INTERVAL 24 HOUR))";
            $block_stmt = $this->db->prepare($block_sql);
            $reason = "Multiple XSS attempts ({$result['attack_count']} in last {$timeframe})";
            $block_stmt->bind_param("s", $ip_address);
            $block_stmt->execute();
            
            return true;
        }
        
        return false;
    }
}

// Initialize XSS detector
if (!isset($xss_detector)) {
    include_once 'config.php';
    $xss_detector = new XSSDetector($koneksi);
}

// Auto-scan all input on every request (if enabled)
if (defined('XSS_AUTO_SCAN') && XSS_AUTO_SCAN) {
    $detected_attacks = $xss_detector->scanAllInput();
    
    if (!empty($detected_attacks)) {
        // Log security event
        foreach ($detected_attacks as $attack) {
            error_log("XSS Attack Detected: " . json_encode($attack));
        }
        
        // Optional: Block request if critical
        $critical_attacks = array_filter($detected_attacks, function($attack) {
            return $attack['risk_level'] === 'CRITICAL';
        });
        
        if (!empty($critical_attacks)) {
            http_response_code(403);
            die('Security violation detected. Request blocked.');
        }
    }
}
?>
