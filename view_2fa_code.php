<?php
include 'config.php';

// Security check - ensure user is authenticated
if (!isset($_SESSION['username']) && !isset($_SESSION['nim']) && 
    !(isset($_SESSION['temp_user']) && isset($_SESSION['temp_user_type']))) {
    header("Location: index.php");
    exit;
}

// Generate secure token for this session if not exists
if (!isset($_SESSION['2fa_access_token'])) {
    $_SESSION['2fa_access_token'] = bin2hex(random_bytes(32));
    $_SESSION['2fa_token_created'] = time();
}

// Check if token is expired (valid for 5 minutes)
$token_age = time() - ($_SESSION['2fa_token_created'] ?? 0);
if ($token_age > 300) { // 5 minutes
    unset($_SESSION['2fa_access_token'], $_SESSION['2fa_token_created']);
    $_SESSION['2fa_access_token'] = bin2hex(random_bytes(32));
    $_SESSION['2fa_token_created'] = time();
}

// Check if valid token is provided in URL and validate against database
$requested_token = $_GET['token'] ?? '';
$is_valid_token = false;

if (!empty($requested_token)) {
    // Validate token against database
    $stmt = $koneksi->prepare("SELECT user_id, user_type, expires_at FROM two_factor_access_tokens WHERE access_token = ? AND is_active = TRUE");
    $stmt->bind_param("s", $requested_token);
    $stmt->execute();
    $token_result = $stmt->get_result();
    
    if ($token_row = $token_result->fetch_assoc()) {
        $token_expires = strtotime($token_row['expires_at']);
        if ($token_expires > time()) {
            // Check if token belongs to current user
            $current_user_id = '';
            $current_user_type = '';
            
            if (isset($_SESSION['username'])) {
                $current_user_id = $_SESSION['username'];
                $current_user_type = 'admin';
            } elseif (isset($_SESSION['nim'])) {
                $current_user_id = $_SESSION['nim'];
                $current_user_type = 'mahasiswa';
            } elseif (isset($_SESSION['temp_user']) && isset($_SESSION['temp_user_type'])) {
                $temp_user = $_SESSION['temp_user'];
                $temp_user_type = $_SESSION['temp_user_type'];
                $current_user_id = $temp_user[$temp_user_type === 'admin' ? 'username' : 'nim'];
                $current_user_type = $temp_user_type;
            }
            
            if ($token_row['user_id'] === $current_user_id && $token_row['user_type'] === $current_user_type) {
                $is_valid_token = true;
                
                // Mark token as used
                $stmt = $koneksi->prepare("UPDATE two_factor_access_tokens SET used_at = NOW() WHERE access_token = ?");
                $stmt->bind_param("s", $requested_token);
                $stmt->execute();
            }
        }
    }
}

if (!$is_valid_token && !hash_equals($_SESSION['2fa_access_token'] ?? '', $requested_token)) {
    $error = "Invalid or expired access token. Please request a new link from your dashboard.";
}

// Get user's 2FA secret
$user_secret = null;
$user_identifier = '';

if (isset($_SESSION['username'])) {
    // Admin user
    $stmt = $koneksi->prepare("SELECT two_factor_secret FROM admin WHERE username = ?");
    $stmt->bind_param("s", $_SESSION['username']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $user_secret = $row['two_factor_secret'];
        $user_identifier = $_SESSION['username'];
    }
} elseif (isset($_SESSION['nim'])) {
    // Student user
    $stmt = $koneksi->prepare("SELECT two_factor_secret FROM mahasiswa WHERE nim = ?");
    $stmt->bind_param("s", $_SESSION['nim']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $user_secret = $row['two_factor_secret'];
        $user_identifier = $_SESSION['nim'];
    }
} elseif (isset($_SESSION['temp_user']) && isset($_SESSION['temp_user_type'])) {
    // Temporary user during login process
    $temp_user = $_SESSION['temp_user'];
    $temp_user_type = $_SESSION['temp_user_type'];
    $user_secret = $temp_user['two_factor_secret'];
    $user_identifier = $temp_user[$temp_user_type === 'admin' ? 'username' : 'nim'];
}

// Generate current 2FA code
$current_code = '';
$next_code = '';
$time_remaining = 0;

if ($user_secret && empty($error)) {
    $current_code = generateTwoFactorCode($user_secret);
    
    // Calculate time remaining until next code
    $current_time = time();
    $time_remaining = 30 - ($current_time % 30);
    
    // Generate next code (for next 30-second window)
    $next_time = floor($current_time / 30) + 1;
    $next_hash = hash_hmac('sha1', pack('N*', 0) . pack('N*', $next_time), $user_secret, true);
    $next_offset = ord($next_hash[19]) & 0xf;
    $next_code_num = (
        ((ord($next_hash[$next_offset+0]) & 0x7f) << 24) |
        ((ord($next_hash[$next_offset+1]) & 0xff) << 16) |
        ((ord($next_hash[$next_offset+2]) & 0xff) << 8) |
        (ord($next_hash[$next_offset+3]) & 0xff)
    ) % 1000000;
    $next_code = sprintf('%06d', $next_code_num);
}

// Auto-refresh page every 30 seconds
$refresh_time = $time_remaining > 0 ? $time_remaining : 30;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>2FA Code Viewer - VulnTest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <?php if (!empty($current_code) && empty($error)): ?>
    <meta http-equiv="refresh" content="<?php echo $refresh_time; ?>">
    <?php endif; ?>
    <style>
        .code-display {
            font-family: 'Courier New', monospace;
            font-size: 2.5rem;
            font-weight: bold;
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            border: 2px solid #dee2e6;
            border-radius: 10px;
            margin: 20px 0;
        }
        .warning-box {
            background: #fff3cd;
            border: 1px solid #ffecb5;
            border-radius: 8px;
            padding: 15px;
            margin: 20px 0;
        }
        .security-notice {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            border-radius: 8px;
            padding: 15px;
            margin: 20px 0;
        }
        .countdown {
            font-size: 1.2rem;
            color: #dc3545;
            font-weight: bold;
        }
        .next-code {
            color: #6c757d;
            font-size: 1.5rem;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">
                            <i class="bi bi-shield-lock"></i> 
                            Two-Factor Authentication Code Viewer
                        </h4>
                    </div>
                    <div class="card-body">
                        <!-- Security Warning -->
                        <div class="warning-box">
                            <h5 class="text-warning">
                                <i class="bi bi-exclamation-triangle-fill"></i> 
                                SECURITY WARNING
                            </h5>
                            <ul class="mb-0">
                                <li><strong>NEVER share this link with anyone</strong></li>
                                <li><strong>DO NOT click on random 2FA links</strong> sent via email, SMS, or other sources</li>
                                <li>Only access this page from trusted devices and networks</li>
                                <li>This link expires after 5 minutes for your security</li>
                                <li>Log out when finished to invalidate the access token</li>
                            </ul>
                        </div>

                        <!-- User Info -->
                        <div class="security-notice">
                            <h6><i class="bi bi-person-circle"></i> Authenticated User: <?php echo htmlspecialchars($user_identifier); ?></h6>
                            <small class="text-muted">
                                Token created: <?php echo date('Y-m-d H:i:s', $_SESSION['2fa_token_created'] ?? time()); ?> | 
                                Expires in: <?php echo max(0, 300 - $token_age); ?> seconds
                            </small>
                        </div>

                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger">
                                <i class="bi bi-x-circle"></i> <?php echo htmlspecialchars($error); ?>
                            </div>
                            <div class="text-center">
                                <a href="<?php echo isset($_SESSION['username']) ? 'admin_dashboard.php' : 'dashboard.php'; ?>" class="btn btn-primary">
                                    <i class="bi bi-arrow-left"></i> Go Back to Dashboard
                                </a>
                            </div>
                        <?php else: ?>
                            <!-- Current 2FA Code -->
                            <div class="text-center">
                                <h5>Current 2FA Code:</h5>
                                <div class="code-display text-primary">
                                    <?php echo htmlspecialchars($current_code); ?>
                                </div>
                                
                                <div class="countdown">
                                    <i class="bi bi-clock"></i> 
                                    Code expires in: <span id="countdown"><?php echo $time_remaining; ?></span> seconds
                                </div>

                                <div class="mt-3">
                                    <small class="text-muted">Next code will be: </small>
                                    <div class="next-code"><?php echo htmlspecialchars($next_code); ?></div>
                                </small>
                            </div>

                            <!-- Instructions -->
                            <div class="mt-4">
                                <h6><i class="bi bi-info-circle"></i> How to use:</h6>
                                <ol>
                                    <li>Copy the 6-digit code above</li>
                                    <li>Enter it in the 2FA verification form</li>
                                    <li>The code changes every 30 seconds</li>
                                    <li>Use only the current code (highlighted in blue)</li>
                                </ol>
                            </div>

                            <!-- Actions -->
                            <div class="text-center mt-4">
                                <button onclick="location.reload()" class="btn btn-success me-2">
                                    <i class="bi bi-arrow-clockwise"></i> Refresh Code
                                </button>
                                <a href="<?php echo isset($_SESSION['username']) ? 'admin_dashboard.php' : 'dashboard.php'; ?>" class="btn btn-secondary me-2">
                                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                                </a>
                                <a href="logout.php" class="btn btn-danger">
                                    <i class="bi bi-box-arrow-right"></i> Logout (Invalidate Token)
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php if (!empty($current_code) && empty($error)): ?>
    <script>
        // Countdown timer
        let timeLeft = <?php echo $time_remaining; ?>;
        const countdownElement = document.getElementById('countdown');
        
        const timer = setInterval(function() {
            timeLeft--;
            countdownElement.textContent = timeLeft;
            
            if (timeLeft <= 0) {
                clearInterval(timer);
                location.reload(); // Auto-refresh when code expires
            }
        }, 1000);
        
        // Auto-copy code to clipboard when clicked
        document.querySelector('.code-display').addEventListener('click', function() {
            const code = this.textContent.trim();
            navigator.clipboard.writeText(code).then(function() {
                // Show feedback
                const original = this.innerHTML;
                this.innerHTML = '<i class="bi bi-check-circle text-success"></i> Copied!';
                setTimeout(() => {
                    this.innerHTML = original;
                }, 1000);
            }.bind(this));
        });
    </script>
    <?php endif; ?>
</body>
</html>
