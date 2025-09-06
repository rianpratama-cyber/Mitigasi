<?php
include 'config.php';

// Validate session
validateSession();

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
  header("Location: index.php?error=security_violation");
  exit;
}

if (!isset($_GET['nim'])) {
  header("Location: list_mahasiswa.php");
  exit;
}

$nim = $_GET['nim'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Validate CSRF token
  if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
    header("Location: edit_mahasiswa.php?nim=" . urlencode($nim) . "&error=csrf");
    exit;
  }
  
  $nama = trim($_POST['nama'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $alamat = trim($_POST['alamat'] ?? '');
  $status = trim($_POST['status'] ?? '');

  $stmt = $koneksi->prepare("UPDATE mahasiswa SET nama=?, email=?, alamat=?, status=? WHERE nim=?");
  $stmt->bind_param("sssss", $nama, $email, $alamat, $status, $nim);
  $stmt->execute();
  $stmt->close();

  header("Location: list_mahasiswa.php?success=updated");
  exit;
}

// Use prepared statement for getting mahasiswa data
$stmt = $koneksi->prepare("SELECT * FROM mahasiswa WHERE nim = ?");
$stmt->bind_param("s", $nim);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
  header("Location: list_mahasiswa.php?error=not_found");
  exit;
}
$data = $result->fetch_assoc();
$stmt->close();

$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <title>Edit Mahasiswa</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>

<body class="bg-light">
  <?php include 'sidebar.php'; ?>
  <div class="content p-4">
    <div class="card shadow p-4">
      <h3 class="mb-3">Edit Data Mahasiswa</h3>
      
      <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger">
          <?php
          $errors = [
            'csrf' => 'Token keamanan tidak valid.',
            'not_found' => 'Data mahasiswa tidak ditemukan.'
          ];
          echo $errors[$_GET['error']] ?? 'Terjadi kesalahan.';
          ?>
        </div>
      <?php endif; ?>
      
      <form method="post" action="">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
        
        <div class="mb-3">
          <label for="nim" class="form-label">NIM</label>
          <input type="text" class="form-control" id="nim" value="<?php echo htmlspecialchars($data['nim']); ?>" disabled />
        </div>
        <div class="mb-3">
          <label for="nama" class="form-label">Nama</label>
          <input type="text" class="form-control" id="nama" name="nama" value="<?php echo htmlspecialchars($data['nama']); ?>" required />
        </div>
        <div class="mb-3">
          <label for="email" class="form-label">Email</label>
          <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($data['email']); ?>" required />
        </div>
        <div class="mb-3">
          <label for="alamat" class="form-label">Alamat</label>
          <input type="text" class="form-control" id="alamat" name="alamat" value="<?php echo htmlspecialchars($data['alamat']); ?>" required />
        </div>
        <div class="mb-3">
          <label for="status" class="form-label">Status</label>
          <input type="text" class="form-control" id="status" name="status" value="<?php echo htmlspecialchars($data['status']); ?>" required />
        </div>
        <button type="submit" class="btn btn-primary">Simpan</button>
        <a href="list_mahasiswa.php" class="btn btn-secondary">Batal</a>
      </form>
    </div>
  </div>
</body>

</html>