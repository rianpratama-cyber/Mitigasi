<?php
include 'config.php';

// Check if user is in 2FA process
if (!isset($_SESSION['temp_user']) || !isset($_SESSION['temp_user_type'])) {
    header("Location: index.php");
    exit;
}

$user = $_SESSION['temp_user'];
$user_type = $_SESSION['temp_user_type'];

// Handle 2FA verification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $two_factor_code = $_POST['two_factor_code'] ?? '';
    
    if (empty($two_factor_code)) {
        $error = "Please enter the 2FA code.";
    } elseif (!verifyTwoFactorCode($user['two_factor_secret'], $two_factor_code)) {
        $error = "Invalid 2FA code. Please try again.";
        logSecurityEvent($user[$user_type === 'admin' ? 'username' : 'nim'], $user_type, 'failed', 'Invalid 2FA code');
    } else {
        // 2FA successful, complete login
        regenerateSessionId();
        $_SESSION['ip_address'] = getUserIP();
        $_SESSION['last_activity'] = time();
        
        if ($user_type === 'admin') {
            $_SESSION['username'] = $user['username'];
            $_SESSION['is_admin'] = true;
            logSecurityEvent($user['username'], 'admin', 'success', '2FA completed');
            unset($_SESSION['temp_user'], $_SESSION['temp_user_type']);
            header("Location: admin_dashboard.php");
        } else {
            $_SESSION['nim'] = $user['nim'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['alamat'] = $user['alamat'];
            $_SESSION['status'] = $user['status'];
            $_SESSION['foto'] = $user['foto'];
            $_SESSION['is_admin'] = false;
            logSecurityEvent($user['nim'], 'mahasiswa', 'success', '2FA completed');
            unset($_SESSION['temp_user'], $_SESSION['temp_user_type']);
            header("Location: dashboard.php");
        }
        exit;
    }
}

// Generate secure access link for viewing 2FA code
$code_view_link = generate2FAAccessLink();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Two-Factor Authentication - SIA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

    <style>
        body {
            background-image: url('img/background-image.jpg');
            background-size: cover;
            background-position: center;
        }

        .login-card {
            background-color: rgba(11, 9, 54, 0.8);
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        }

        .icon {
            font-size: 48px;
        }

        .text-blue-dark {
            color: rgba(2, 6, 24, 0.8);
        }
    </style>
</head>

<body class="d-flex align-items-center justify-content-center vh-100">
    <div class="login-card">
        <div class="text-center mb-4">
            <h5 class="mt-2 text-white">TWO-FACTOR AUTHENTICATION</h5>
            <p class="text-light">Enter the 6-digit code to complete your login</p>
        </div>
        
        <!-- Security Warning -->
        <div class="alert alert-warning mb-3">
            <small>
                <i class="bi bi-exclamation-triangle-fill"></i> 
                <strong>Security Notice:</strong> Never click on 2FA links from unknown sources. 
                Only use the official link provided below.
            </small>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <!-- 2FA Code Access Link -->
        <div class="text-center mb-3">
            <div class="alert alert-info">
                <h6 class="text-dark"><i class="bi bi-key-fill"></i> Get Your 2FA Code</h6>
                <p class="mb-2 text-dark">Click the secure link below to view your current 2FA code:</p>
                <a href="<?php echo htmlspecialchars($code_view_link); ?>" 
                   class="btn btn-primary btn-sm" target="_blank">
                    <i class="bi bi-eye"></i> View 2FA Code
                </a>
                <br><small class="text-muted">Link expires in 5 minutes for security</small>
            </div>
        </div>
        
        <form method="post">
            <div class="mb-3">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
                    <input type="text" class="form-control text-center" name="two_factor_code" 
                           placeholder="000000" maxlength="6" pattern="[0-9]{6}" required autocomplete="off">
                </div>
            </div>
            <button type="submit" class="text-blue-dark btn btn-warning w-100 fw-bold">Verify</button>
        </form>
        
        <div class="text-center mt-3">
            <a href="logout.php" class="text-light text-decoration-none">
                <i class="bi bi-arrow-left"></i> Cancel and logout
            </a>
        </div>
    </div>

    <script>
        // Auto-submit when 6 digits are entered
        document.querySelector('input[name="two_factor_code"]').addEventListener('input', function(e) {
            if (e.target.value.length === 6) {
                e.target.form.submit();
            }
        });
    </script>
</body>

</html>
