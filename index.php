<?php 
include 'config.php';
include_once 'xss_monitoring_config.php';

// If user is already logged in, redirect to appropriate dashboard
if (isset($_SESSION['is_admin'])) {
    if ($_SESSION['is_admin']) {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: dashboard.php");
    }
    exit;
}

// Generate CSRF token
$csrf_token = generateCSRFToken();

// Handle error messages
$error_messages = [
    '1' => 'Login gagal! Username/NIM atau password salah.',
    'login_failed' => 'Login gagal! Username/NIM atau password salah.',
    'login_warning' => 'PERINGATAN: Login gagal! Anda memiliki 2 percobaan lagi sebelum akun dikunci.',
    'rate_limit' => 'Terlalu banyak percobaan login. Silakan coba lagi dalam 15 menit.',
    'account_locked' => 'Akun terkunci karena terlalu banyak percobaan login gagal. Silakan coba lagi dalam 15 menit.',
    'session_expired' => 'Sesi telah berakhir. Silakan login kembali.',
    'security_violation' => 'Pelanggaran keamanan terdeteksi. Silakan login kembali.',
    'csrf' => 'Token keamanan tidak valid. Silakan refresh halaman.',
    'invalid_input' => 'Input tidak valid. Silakan isi semua field.',
    'invalid_2fa' => 'Kode 2FA tidak valid. Silakan coba lagi.',
    'captcha_failed' => 'Verifikasi hCaptcha gagal. Silakan coba lagi.',
    'logout' => 'Anda telah berhasil logout.'
];

$error_message = '';
if (isset($_GET['error']) && isset($error_messages[$_GET['error']])) {
    $error_message = $error_messages[$_GET['error']];
    
    // Handle dynamic warning message with remaining attempts
    if ($_GET['error'] === 'login_warning' && isset($_GET['remaining'])) {
        $remaining = intval($_GET['remaining']);
        $error_message = "PERINGATAN: Login gagal! Anda memiliki {$remaining} percobaan lagi sebelum akun dikunci.";
    }
}

$success_message = '';
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'logout') {
        $success_message = 'Anda telah berhasil logout.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <title>Login - SIA</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <script src="https://js.hcaptcha.com/1/api.js" async defer></script>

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
      <h5 class="mt-2 text-white">SISTEM INFORMASI AKADEMIK</h5>
    </div>
    
    <?php if (!empty($error_message)): ?>
      <?php if (isset($_GET['error']) && $_GET['error'] === 'login_warning'): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
          <i class="bi bi-exclamation-triangle-fill"></i>
          <strong>PERINGATAN KEAMANAN!</strong><br>
          <?php echo htmlspecialchars($error_message); ?>
          <br><small><i class="bi bi-info-circle"></i> Akun akan dikunci selama 15 menit setelah 5 percobaan gagal.</small>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php elseif (isset($_GET['error']) && $_GET['error'] === 'account_locked'): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <i class="bi bi-lock-fill"></i>
          <strong>AKUN TERKUNCI!</strong><br>
          <?php echo htmlspecialchars($error_message); ?>
          <br><small><i class="bi bi-clock"></i> Waktu tunggu: 15 menit dari percobaan terakhir.</small>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php else: ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
      <?php endif; ?>
    <?php endif; ?>
    
    <?php if (!empty($success_message)): ?>
      <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>
    
    <form action="proses_login.php" method="post">
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
      
      <div class="mb-3">
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-person"></i></span>
          <input type="text" class="form-control" name="username" placeholder="Username Admin / NIM Mahasiswa" 
                 required maxlength="50" autocomplete="username">
        </div>
      </div>
      
      <div class="mb-3">
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
          <input type="password" class="form-control" name="password" placeholder="Password" 
                 required autocomplete="current-password">
        </div>
      </div>
      
      <!-- hCaptcha -->
      <div class="mb-3 d-flex justify-content-center">
        <div class="h-captcha" 
             data-sitekey="61e85caa-87c0-4578-8f5c-99e638f2813e"
             data-callback="onCaptchaSuccess"
             data-error-callback="onCaptchaError"
             data-expired-callback="onCaptchaExpired">
        </div>
      </div>
      
      <button type="submit" class="text-blue-dark btn btn-warning w-100 fw-bold" id="submitBtn">
        <i class="bi bi-shield-check"></i> Masuk
      </button>
    </form>
    
    <div class="text-center mt-3">
      <small class="text-light">
        <i class="bi bi-shield-check"></i> Sistem dilindungi dengan keamanan berlapis
      </small>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Auto-remove alerts after 10 seconds (except warning and locked messages)
    setTimeout(function() {
      const alerts = document.querySelectorAll('.alert:not(.alert-warning):not(.alert-danger)');
      alerts.forEach(function(alert) {
        if (!alert.querySelector('.btn-close')) {
          alert.style.transition = 'opacity 0.5s';
          alert.style.opacity = '0';
          setTimeout(function() {
            alert.remove();
          }, 500);
        }
      });
    }, 10000);

    // Form validation with hCaptcha check
    document.querySelector('form').addEventListener('submit', function(e) {
      const hcaptchaResponse = document.querySelector('[name="h-captcha-response"]');
      
      if (!hcaptchaResponse || !hcaptchaResponse.value) {
        e.preventDefault();
        alert('Silakan selesaikan verifikasi hCaptcha terlebih dahulu.');
        return false;
      }
    });

    // hCaptcha callback functions
    function onCaptchaSuccess() {
      const submitBtn = document.querySelector('#submitBtn');
      submitBtn.disabled = false;
      submitBtn.innerHTML = '<i class="bi bi-check-circle"></i> Masuk';
      submitBtn.classList.remove('btn-secondary');
      submitBtn.classList.add('btn-warning');
    }

    function onCaptchaError() {
      const submitBtn = document.querySelector('#submitBtn');
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<i class="bi bi-x-circle"></i> Error Captcha';
      submitBtn.classList.remove('btn-warning');
      submitBtn.classList.add('btn-danger');
      alert('Terjadi kesalahan pada verifikasi hCaptcha. Silakan refresh halaman.');
    }

    function onCaptchaExpired() {
      const submitBtn = document.querySelector('#submitBtn');
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<i class="bi bi-clock"></i> Captcha Kedaluwarsa';
      submitBtn.classList.remove('btn-warning');
      submitBtn.classList.add('btn-secondary');
      alert('Verifikasi hCaptcha telah kedaluwarsa. Silakan verifikasi ulang.');
    }

    // Initially disable submit button until captcha is completed
    document.addEventListener('DOMContentLoaded', function() {
      const submitBtn = document.querySelector('#submitBtn');
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Selesaikan Captcha';
      submitBtn.classList.remove('btn-warning');
      submitBtn.classList.add('btn-secondary');
    });
  </script>
</body>

</html>