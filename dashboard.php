<?php
include 'config.php';

// Validate session
validateSession();

// Check if user is logged in as student
if (!isset($_SESSION['nim']) || isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true) {
  header("Location: index.php?error=security_violation");
  exit;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <title>Dashboard</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
  <?php include 'sidebar.php'; ?>
  <div class="content p-4">
    <div class="card shadow p-4">
      <h3 class="mb-3">Selamat Datang di Sistem Informasi Akademik</h3>
      <p class="text-muted">Website ini digunakan untuk mengelola data mahasiswa.</p>
      <div class="alert alert-info mt-4" role="alert">
        Informasi akademik terbaru akan ditampilkan di sini.
      </div>
      
      <div class="row mt-4">
        <div class="col-md-6">
          <div class="card border-primary">
            <div class="card-body">
              <h5 class="card-title"><i class="bi bi-person-badge"></i> Profil Saya</h5>
              <p class="card-text">NIM: <?php echo htmlspecialchars($_SESSION['nim']); ?></p>
              <p class="card-text">Nama: <?php echo htmlspecialchars($_SESSION['nama']); ?></p>
              <p class="card-text">Status: <?php echo htmlspecialchars($_SESSION['status']); ?></p>
            </div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="card border-success">
            <div class="card-body">
              <h5 class="card-title"><i class="bi bi-shield-check"></i> Keamanan</h5>
              <p class="card-text">Sesi terakhir: <?php echo date('d/m/Y H:i:s', $_SESSION['last_activity']); ?></p>
              <p class="card-text">IP Address: <?php echo htmlspecialchars($_SESSION['ip_address']); ?></p>
              <a href="security_settings.php" class="btn btn-sm btn-outline-success">Pengaturan Keamanan</a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>

</html>