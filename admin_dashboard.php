<?php
include 'config.php';

// Validate session
validateSession();

// Check if user is logged in as admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
  header("Location: index.php?error=security_violation");
  exit;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>

<body class="bg-light">
  <?php include 'sidebar.php'; ?>
  <div class="content p-4">
    <div class="card shadow p-4">
      <h3 class="mb-3">Selamat Datang di Admin Dashboard</h3>
      <p class="text-muted">Kelola data mahasiswa dan nilai di sini.</p>
      
      <div class="row mb-4">
        <div class="col-md-4">
          <div class="card border-primary">
            <div class="card-body text-center">
              <h5 class="card-title"><i class="bi bi-person-badge"></i> Admin</h5>
              <p class="card-text">Username: <?php echo htmlspecialchars($_SESSION['username']); ?></p>
              <p class="card-text">Sesi: <?php echo date('d/m/Y H:i:s', $_SESSION['last_activity']); ?></p>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card border-success">
            <div class="card-body text-center">
              <h5 class="card-title"><i class="bi bi-shield-check"></i> Keamanan</h5>
              <p class="card-text">IP: <?php echo htmlspecialchars($_SESSION['ip_address']); ?></p>
              <a href="security_settings.php" class="btn btn-sm btn-outline-success">Pengaturan</a>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card border-warning">
            <div class="card-body text-center">
              <h5 class="card-title"><i class="bi bi-graph-up"></i> Statistik</h5>
              <p class="card-text">Login hari ini: 
                <?php
                $stmt = $koneksi->prepare("SELECT COUNT(*) as count FROM login_logs WHERE DATE(created_at) = CURDATE() AND login_status = 'success'");
                $stmt->execute();
                $result = $stmt->get_result();
                echo $result->fetch_assoc()['count'];
                ?>
              </p>
            </div>
          </div>
        </div>
      </div>
      
      <div class="list-group mt-4">
        <a href="list_mahasiswa.php" class="list-group-item list-group-item-action">
          <i class="bi bi-people-fill"></i> List Mahasiswa
        </a>
        <a href="upload_nilai.php" class="list-group-item list-group-item-action">
          <i class="bi bi-upload"></i> Upload Nilai
        </a>
        <a href="security_logs.php" class="list-group-item list-group-item-action">
          <i class="bi bi-shield-exclamation"></i> Log Keamanan
        </a>
      </div>
    </div>
  </div>
</body>

</html>