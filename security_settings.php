<?php
include 'config.php';

// Validate session
validateSession();

// Determine user type and get user data
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
$user_id = $is_admin ? $_SESSION['username'] : $_SESSION['nim'];
$table = $is_admin ? 'admin' : 'mahasiswa';
$id_field = $is_admin ? 'username' : 'nim';

// Get user's current 2FA status
$stmt = $koneksi->prepare("SELECT two_factor_enabled, two_factor_secret FROM $table WHERE $id_field = ?");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc();

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Token keamanan tidak valid.';
    } elseif (isset($_POST['enable_2fa'])) {
        // Enable 2FA
        $secret = generateTwoFactorSecret();
        $stmt = $koneksi->prepare("UPDATE $table SET two_factor_secret = ?, two_factor_enabled = 1 WHERE $id_field = ?");
        $stmt->bind_param("ss", $secret, $user_id);
        
        if ($stmt->execute()) {
            $user_data['two_factor_secret'] = $secret;
            $user_data['two_factor_enabled'] = 1;
            $message = '2FA berhasil diaktifkan! Scan QR code dengan aplikasi authenticator Anda.';
            logSecurityEvent($user_id, $is_admin ? 'admin' : 'mahasiswa', 'success', '2FA enabled');
        } else {
            $error = 'Gagal mengaktifkan 2FA.';
        }
    } elseif (isset($_POST['disable_2fa'])) {
        // Disable 2FA
        $stmt = $koneksi->prepare("UPDATE $table SET two_factor_secret = NULL, two_factor_enabled = 0 WHERE $id_field = ?");
        $stmt->bind_param("s", $user_id);
        
        if ($stmt->execute()) {
            $user_data['two_factor_secret'] = null;
            $user_data['two_factor_enabled'] = 0;
            $message = '2FA berhasil dinonaktifkan.';
            logSecurityEvent($user_id, $is_admin ? 'admin' : 'mahasiswa', 'success', '2FA disabled');
        } else {
            $error = 'Gagal menonaktifkan 2FA.';
        }
    } elseif (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = 'Semua field password harus diisi.';
        } elseif ($new_password !== $confirm_password) {
            $error = 'Konfirmasi password tidak cocok.';
        } elseif (strlen($new_password) < 6) {
            $error = 'Password minimal 6 karakter.';
        } else {
            // Verify current password
            $stmt = $koneksi->prepare("SELECT password FROM $table WHERE $id_field = ?");
            $stmt->bind_param("s", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $current_hash = $result->fetch_assoc()['password'];
            
            if (password_verify($current_password, $current_hash)) {
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $koneksi->prepare("UPDATE $table SET password = ? WHERE $id_field = ?");
                $stmt->bind_param("ss", $new_hash, $user_id);
                
                if ($stmt->execute()) {
                    $message = 'Password berhasil diubah.';
                    logSecurityEvent($user_id, $is_admin ? 'admin' : 'mahasiswa', 'success', 'Password changed');
                } else {
                    $error = 'Gagal mengubah password.';
                }
            } else {
                $error = 'Password saat ini salah.';
                logSecurityEvent($user_id, $is_admin ? 'admin' : 'mahasiswa', 'failed', 'Failed password change attempt');
            }
        }
    }
}

// Generate QR code data for 2FA if enabled
$qr_data = '';
if ($user_data['two_factor_enabled'] && $user_data['two_factor_secret']) {
    $issuer = 'SIA';
    $account = $user_id;
    $qr_data = "otpauth://totp/{$issuer}:{$account}?secret={$user_data['two_factor_secret']}&issuer={$issuer}";
}

$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Pengaturan Keamanan - SIA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>

<body class="bg-light">
    <?php include 'sidebar.php'; ?>
    <div class="content p-4">
        <div class="card shadow p-4">
            <h3 class="mb-3"><i class="bi bi-shield-check"></i> Pengaturan Keamanan</h3>
            
            <?php if (!empty($message)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <!-- Two-Factor Authentication Section -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5><i class="bi bi-shield-lock"></i> Two-Factor Authentication (2FA)</h5>
                </div>
                <div class="card-body">
                    <?php if ($user_data['two_factor_enabled']): ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle"></i> 2FA aktif - Akun Anda terlindungi dengan baik!
                        </div>
                        
                        <?php if (!empty($qr_data)): ?>
                            <div class="text-center mb-3">
                                <p>Scan QR code ini dengan aplikasi authenticator Anda:</p>
                                <div id="qrcode"></div>
                                <small class="text-muted">Secret Key: <?php echo htmlspecialchars($user_data['two_factor_secret']); ?></small>
                            </div>
                        <?php endif; ?>
                        
                        <form method="post" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            <button type="submit" name="disable_2fa" class="btn btn-danger" 
                                    onclick="return confirm('Yakin ingin menonaktifkan 2FA?')">
                                <i class="bi bi-shield-x"></i> Nonaktifkan 2FA
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i> 2FA tidak aktif - Aktifkan untuk keamanan tambahan!
                        </div>
                        <p>Two-Factor Authentication menambah lapisan keamanan ekstra untuk akun Anda.</p>
                        <form method="post" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            <button type="submit" name="enable_2fa" class="btn btn-success">
                                <i class="bi bi-shield-plus"></i> Aktifkan 2FA
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Change Password Section -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5><i class="bi bi-key"></i> Ubah Password</h5>
                </div>
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                        
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Password Saat Ini</label>
                            <input type="password" class="form-control" id="current_password" 
                                   name="current_password" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="new_password" class="form-label">Password Baru</label>
                            <input type="password" class="form-control" id="new_password" 
                                   name="new_password" required minlength="6">
                            <div class="form-text">Minimal 6 karakter</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Konfirmasi Password Baru</label>
                            <input type="password" class="form-control" id="confirm_password" 
                                   name="confirm_password" required minlength="6">
                        </div>
                        
                        <button type="submit" name="change_password" class="btn btn-primary">
                            <i class="bi bi-key"></i> Ubah Password
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Security Warning Section -->
            <div class="card border-warning">
                <div class="card-header bg-warning text-dark">
                    <h5><i class="bi bi-exclamation-triangle-fill"></i> Peringatan Keamanan 2FA</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-warning mb-3">
                        <h6><strong>PENTING - Sistem 2FA Internal</strong></h6>
                        <ul class="mb-0">
                            <li><strong>Sistem kami tidak menggunakan aplikasi pihak ketiga</strong> - kode 2FA dibuat secara internal</li>
                            <li><strong>JANGAN PERNAH</strong> memberikan link 2FA Anda kepada siapa pun</li>
                            <li><strong>JANGAN KLIK</strong> link 2FA random yang dikirim melalui email/SMS</li>
                            <li>Hanya gunakan link 2FA dari dashboard resmi atau halaman login</li>
                            <li>Link 2FA kadaluarsa setelah 5 menit untuk keamanan</li>
                        </ul>
                    </div>
                    <div class="text-center">
                        <a href="setup_2fa.php" class="btn btn-primary me-2">
                            <i class="bi bi-shield-plus"></i> Kelola 2FA
                        </a>
                        <a href="<?php echo generate2FAAccessLink(); ?>" target="_blank" class="btn btn-success">
                            <i class="bi bi-key-fill"></i> Lihat Kode 2FA
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Security Info Section -->
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-info-circle"></i> Informasi Keamanan</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Login Terakhir:</strong><br>
                            <?php
                            $stmt = $koneksi->prepare("SELECT created_at FROM login_logs WHERE user_id = ? AND user_type = ? AND login_status = 'success' ORDER BY created_at DESC LIMIT 1");
                            $user_type = $is_admin ? 'admin' : 'mahasiswa';
                            $stmt->bind_param("ss", $user_id, $user_type);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            if ($result->num_rows > 0) {
                                $last_login = $result->fetch_assoc()['created_at'];
                                echo date('d/m/Y H:i:s', strtotime($last_login));
                            } else {
                                echo 'Tidak ada data';
                            }
                            ?>
                        </div>
                        <div class="col-md-6">
                            <strong>IP Address:</strong><br>
                            <?php echo htmlspecialchars($_SESSION['ip_address']); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
    <script>
        // Generate QR code if 2FA is enabled
        <?php if (!empty($qr_data)): ?>
        QRCode.toCanvas(document.getElementById('qrcode'), '<?php echo $qr_data; ?>', function (error) {
            if (error) console.error(error);
        });
        <?php endif; ?>
        
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (newPassword !== confirmPassword) {
                this.setCustomValidity('Password tidak cocok');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>

</html>
