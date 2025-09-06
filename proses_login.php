<?php
include 'config.php';

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$ip = getUserIP();

// Check rate limiting
if ($rateLimiter->isBlocked($ip)) {
    logSecurityEvent('unknown', 'unknown', 'blocked', 'Rate limit exceeded');
    header("Location: index.php?error=rate_limit");
    exit;
}

// Validate CSRF token
if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
    logSecurityEvent('unknown', 'unknown', 'failed', 'CSRF token validation failed');
    header("Location: index.php?error=csrf");
    exit;
}

// Validate hCaptcha
$hcaptcha_response = $_POST['h-captcha-response'] ?? '';
if (empty($hcaptcha_response) || !verifyHCaptcha($hcaptcha_response)) {
    $rateLimiter->recordAttempt($ip, false);
    logSecurityEvent('unknown', 'unknown', 'failed', 'hCaptcha verification failed');
    header("Location: index.php?error=captcha_failed");
    exit;
}

// Get and sanitize input
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$two_factor_code = $_POST['two_factor_code'] ?? '';

// Validate input
if (empty($username) || empty($password)) {
    $rateLimiter->recordAttempt($ip, false);
    logSecurityEvent($username, 'unknown', 'failed', 'Empty username or password');
    header("Location: index.php?error=invalid_input");
    exit;
}

// Function to check account lockout
function isAccountLocked($koneksi, $username, $table, $id_field) {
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

// Function to update failed login attempts
function updateFailedAttempts($koneksi, $username, $table, $id_field, $increment = true) {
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

// Function to handle successful login
function handleSuccessfulLogin($user_data, $user_type) {
    global $rateLimiter, $ip, $koneksi;
    
    // Clear rate limiting for this IP
    $rateLimiter->recordAttempt($ip, true);
    
    // Regenerate session ID for security
    regenerateSessionId();
    
    // Store IP address for session validation
    $_SESSION['ip_address'] = $ip;
    $_SESSION['last_activity'] = time();
    
    if ($user_type === 'admin') {
        $_SESSION['username'] = $user_data['username'];
        $_SESSION['is_admin'] = true;
        updateFailedAttempts($koneksi, $user_data['username'], 'admin', 'username', false);
        logSecurityEvent($user_data['username'], 'admin', 'success');
        
        // Check if 2FA is required
        if ($user_data['two_factor_enabled'] && empty($_POST['two_factor_code'])) {
            $_SESSION['temp_user'] = $user_data;
            $_SESSION['temp_user_type'] = 'admin';
            header("Location: two_factor_auth.php");
            exit;
        }
        
        header("Location: admin_dashboard.php");
    } else {
        $_SESSION['nim'] = $user_data['nim'];
        $_SESSION['nama'] = $user_data['nama'];
        $_SESSION['email'] = $user_data['email'];
        $_SESSION['alamat'] = $user_data['alamat'];
        $_SESSION['status'] = $user_data['status'];
        $_SESSION['foto'] = $user_data['foto'];
        $_SESSION['is_admin'] = false;
        updateFailedAttempts($koneksi, $user_data['nim'], 'mahasiswa', 'nim', false);
        logSecurityEvent($user_data['nim'], 'mahasiswa', 'success');
        
        // Check if 2FA is required
        if ($user_data['two_factor_enabled'] && empty($_POST['two_factor_code'])) {
            $_SESSION['temp_user'] = $user_data;
            $_SESSION['temp_user_type'] = 'mahasiswa';
            header("Location: two_factor_auth.php");
            exit;
        }
        
        header("Location: dashboard.php");
    }
    exit;
}

// Try admin login first
$stmt = $koneksi->prepare("SELECT * FROM admin WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $admin = $result->fetch_assoc();
    
    // Check if account is locked
    if (isAccountLocked($koneksi, $username, 'admin', 'username')) {
        $rateLimiter->recordAttempt($ip, false);
        logSecurityEvent($username, 'admin', 'failed', 'Account locked');
        header("Location: index.php?error=account_locked");
        exit;
    }
    
    // Verify password
    if (password_verify($password, $admin['password'])) {
        // Check 2FA if enabled
        if ($admin['two_factor_enabled']) {
            if (empty($two_factor_code)) {
                // Redirect to 2FA page
                $_SESSION['temp_user'] = $admin;
                $_SESSION['temp_user_type'] = 'admin';
                header("Location: two_factor_auth.php");
                exit;
            } else {
                // Verify 2FA code
                if (!verifyTwoFactorCode($admin['two_factor_secret'], $two_factor_code)) {
                    $attempt_result = updateFailedAttempts($koneksi, $username, 'admin', 'username', true);
                    $rateLimiter->recordAttempt($ip, false);
                    logSecurityEvent($username, 'admin', 'failed', 'Invalid 2FA code');
                    
                    if ($attempt_result === 'locked') {
                        header("Location: index.php?error=account_locked");
                    } elseif (strpos($attempt_result, 'warning_') === 0) {
                        $remaining = substr($attempt_result, 8);
                        header("Location: index.php?error=login_warning&remaining=" . $remaining);
                    } else {
                        header("Location: index.php?error=invalid_2fa");
                    }
                    exit;
                }
            }
        }
        
        handleSuccessfulLogin($admin, 'admin');
    } else {
        $attempt_result = updateFailedAttempts($koneksi, $username, 'admin', 'username', true);
        $rateLimiter->recordAttempt($ip, false);
        logSecurityEvent($username, 'admin', 'failed', 'Invalid password');
        
        if ($attempt_result === 'locked') {
            header("Location: index.php?error=account_locked");
        } elseif (strpos($attempt_result, 'warning_') === 0) {
            $remaining = substr($attempt_result, 8); // Extract remaining attempts
            header("Location: index.php?error=login_warning&remaining=" . $remaining);
        } else {
            header("Location: index.php?error=login_failed");
        }
        exit;
    }
} else {
    // Try mahasiswa login only if no admin user found
    $stmt = $koneksi->prepare("SELECT * FROM mahasiswa WHERE nim = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $mahasiswa = $result->fetch_assoc();
        
        // Check if account is locked
        if (isAccountLocked($koneksi, $username, 'mahasiswa', 'nim')) {
            $rateLimiter->recordAttempt($ip, false);
            logSecurityEvent($username, 'mahasiswa', 'failed', 'Account locked');
            header("Location: index.php?error=account_locked");
            exit;
        }
        
        // Verify password
        if (password_verify($password, $mahasiswa['password'])) {
            // Check 2FA if enabled
            if ($mahasiswa['two_factor_enabled']) {
                if (empty($two_factor_code)) {
                    // Redirect to 2FA page
                    $_SESSION['temp_user'] = $mahasiswa;
                    $_SESSION['temp_user_type'] = 'mahasiswa';
                    header("Location: two_factor_auth.php");
                    exit;
                } else {
                    // Verify 2FA code
                    if (!verifyTwoFactorCode($mahasiswa['two_factor_secret'], $two_factor_code)) {
                        $attempt_result = updateFailedAttempts($koneksi, $username, 'mahasiswa', 'nim', true);
                        $rateLimiter->recordAttempt($ip, false);
                        logSecurityEvent($username, 'mahasiswa', 'failed', 'Invalid 2FA code');
                        
                        if ($attempt_result === 'locked') {
                            header("Location: index.php?error=account_locked");
                        } elseif (strpos($attempt_result, 'warning_') === 0) {
                            $remaining = substr($attempt_result, 8);
                            header("Location: index.php?error=login_warning&remaining=" . $remaining);
                        } else {
                            header("Location: index.php?error=invalid_2fa");
                        }
                        exit;
                    }
                }
            }
            
            handleSuccessfulLogin($mahasiswa, 'mahasiswa');
        } else {
            $attempt_result = updateFailedAttempts($koneksi, $username, 'mahasiswa', 'nim', true);
            $rateLimiter->recordAttempt($ip, false);
            logSecurityEvent($username, 'mahasiswa', 'failed', 'Invalid password');
            
            if ($attempt_result === 'locked') {
                header("Location: index.php?error=account_locked");
            } elseif (strpos($attempt_result, 'warning_') === 0) {
                $remaining = substr($attempt_result, 8);
                header("Location: index.php?error=login_warning&remaining=" . $remaining);
            } else {
                header("Location: index.php?error=login_failed");
            }
            exit;
        }
    }
}

// If we reach here, no user found
$rateLimiter->recordAttempt($ip, false);
logSecurityEvent($username, 'unknown', 'failed', 'User not found');
header("Location: index.php?error=login_failed");
exit;
?>