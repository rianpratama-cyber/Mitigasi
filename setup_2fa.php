<?php
include 'config.php';

// Validate session
validateSession();

// Get user info
$user_type = isset($_SESSION['username']) ? 'admin' : 'mahasiswa';
$user_id = $_SESSION['username'] ?? $_SESSION['nim'] ?? '';

if (empty($user_id)) {
    header("Location: index.php");
    exit;
}

// Get current 2FA status
$current_2fa_enabled = false;
$current_2fa_secret = '';

if ($user_type === 'admin') {
    $stmt = $koneksi->prepare("SELECT two_factor_enabled, two_factor_secret FROM admin WHERE username = ?");
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $current_2fa_enabled = $row['two_factor_enabled'];
        $current_2fa_secret = $row['two_factor_secret'];
    }
} else {
    $stmt = $koneksi->prepare("SELECT two_factor_enabled, two_factor_secret FROM mahasiswa WHERE nim = ?");
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $current_2fa_enabled = $row['two_factor_enabled'];
        $current_2fa_secret = $row['two_factor_secret'];
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'enable_2fa') {
        // Generate new secret
        $new_secret = generateTwoFactorSecret();
        
        // Update database
        if ($user_type === 'admin') {
            $stmt = $koneksi->prepare("UPDATE admin SET two_factor_enabled = TRUE, two_factor_secret = ? WHERE username = ?");
        } else {
            $stmt = $koneksi->prepare("UPDATE mahasiswa SET two_factor_enabled = TRUE, two_factor_secret = ? WHERE nim = ?");
        }
        $stmt->bind_param("ss", $new_secret, $user_id);
        
        if ($stmt->execute()) {
            $success = "2FA has been enabled successfully!";
            $current_2fa_enabled = true;
            $current_2fa_secret = $new_secret;
        } else {
            $error = "Failed to enable 2FA. Please try again.";
        }
    } elseif ($action === 'disable_2fa') {
        // Disable 2FA
        if ($user_type === 'admin') {
            $stmt = $koneksi->prepare("UPDATE admin SET two_factor_enabled = FALSE, two_factor_secret = NULL WHERE username = ?");
        } else {
            $stmt = $koneksi->prepare("UPDATE mahasiswa SET two_factor_enabled = FALSE, two_factor_secret = NULL WHERE nim = ?");
        }
        $stmt->bind_param("s", $user_id);
        
        if ($stmt->execute()) {
            $success = "2FA has been disabled successfully!";
            $current_2fa_enabled = false;
            $current_2fa_secret = '';
        } else {
            $error = "Failed to disable 2FA. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>2FA Setup - VulnTest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body class="bg-light">
    <?php include 'sidebar.php'; ?>
    
    <div class="content p-4">
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card shadow">
                        <div class="card-header bg-primary text-white">
                            <h4 class="mb-0">
                                <i class="bi bi-shield-lock"></i> 
                                Two-Factor Authentication Setup
                            </h4>
                        </div>
                        <div class="card-body">
                            <!-- Status Display -->
                            <div class="alert <?php echo $current_2fa_enabled ? 'alert-success' : 'alert-warning'; ?>">
                                <h5>
                                    <i class="bi bi-<?php echo $current_2fa_enabled ? 'check-circle-fill' : 'exclamation-triangle-fill'; ?>"></i>
                                    2FA Status: <?php echo $current_2fa_enabled ? 'Enabled' : 'Disabled'; ?>
                                </h5>
                                <p class="mb-0">
                                    <?php if ($current_2fa_enabled): ?>
                                        Your account is protected with two-factor authentication.
                                    <?php else: ?>
                                        Your account is not protected with two-factor authentication.
                                    <?php endif; ?>
                                </p>
                            </div>

                            <?php if (isset($success)): ?>
                                <div class="alert alert-success">
                                    <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                                </div>
                            <?php endif; ?>

                            <?php if (isset($error)): ?>
                                <div class="alert alert-danger">
                                    <i class="bi bi-x-circle"></i> <?php echo htmlspecialchars($error); ?>
                                </div>
                            <?php endif; ?>

                            <!-- Security Warning -->
                            <div class="alert alert-info">
                                <h6><i class="bi bi-info-circle"></i> Important Security Information</h6>
                                <ul class="mb-0">
                                    <li>Our 2FA system generates codes internally - no external app required</li>
                                    <li>You can access your codes through a secure link in the sidebar</li>
                                    <li><strong>Never share your 2FA access link with anyone</strong></li>
                                    <li><strong>Only click on 2FA links from trusted sources</strong></li>
                                    <li>2FA access links expire after 5 minutes for security</li>
                                </ul>
                            </div>

                            <?php if ($current_2fa_enabled): ?>
                                <!-- 2FA Enabled - Show management options -->
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="card bg-light">
                                            <div class="card-body text-center">
                                                <h5><i class="bi bi-key-fill text-primary"></i> View Current Code</h5>
                                                <p>Get your current 2FA code</p>
                                                <a href="<?php echo generate2FAAccessLink(); ?>" 
                                                   class="btn btn-primary" target="_blank">
                                                    <i class="bi bi-eye"></i> View 2FA Code
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="card bg-light">
                                            <div class="card-body text-center">
                                                <h5><i class="bi bi-shield-x text-danger"></i> Disable 2FA</h5>
                                                <p>Turn off two-factor authentication</p>
                                                <form method="post" onsubmit="return confirm('Are you sure you want to disable 2FA? This will make your account less secure.')">
                                                    <input type="hidden" name="action" value="disable_2fa">
                                                    <button type="submit" class="btn btn-danger">
                                                        <i class="bi bi-shield-x"></i> Disable 2FA
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- How it works -->
                                <div class="mt-4">
                                    <h6><i class="bi bi-question-circle"></i> How to use 2FA:</h6>
                                    <ol>
                                        <li>When logging in, you'll be prompted for a 2FA code</li>
                                        <li>Click "View 2FA Code" button on the 2FA verification page</li>
                                        <li>Enter the 6-digit code shown on the secure page</li>
                                        <li>The code changes every 30 seconds for security</li>
                                    </ol>
                                </div>
                            <?php else: ?>
                                <!-- 2FA Disabled - Show enable option -->
                                <div class="text-center">
                                    <div class="card bg-light mb-4">
                                        <div class="card-body">
                                            <h5><i class="bi bi-shield-plus text-success"></i> Enable Two-Factor Authentication</h5>
                                            <p>Add an extra layer of security to your account by enabling 2FA.</p>
                                            <p><strong>Benefits:</strong></p>
                                            <ul class="text-start">
                                                <li>Protects your account even if your password is compromised</li>
                                                <li>No external app required - codes generated internally</li>
                                                <li>Secure access through time-limited links</li>
                                                <li>Easy to use with automatic code refresh</li>
                                            </ul>
                                            
                                            <form method="post" onsubmit="return confirm('Enable two-factor authentication for your account?')">
                                                <input type="hidden" name="action" value="enable_2fa">
                                                <button type="submit" class="btn btn-success btn-lg">
                                                    <i class="bi bi-shield-plus"></i> Enable 2FA
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Back to dashboard -->
                            <div class="text-center mt-4">
                                <a href="<?php echo isset($_SESSION['username']) ? 'admin_dashboard.php' : 'dashboard.php'; ?>" class="btn btn-secondary">
                                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
