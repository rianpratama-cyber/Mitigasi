<?php
include 'config.php';

// Validate session
validateSession();

// Check if user is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
  header("Location: index.php?error=security_violation");
  exit;
}

$nim = '';
$kode_matkul = '';
$matkul = '';
$sks = '';
$nilai = '';
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Validate CSRF token
  if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
    $error = 'Token keamanan tidak valid.';
  } else {
    $nim = trim($_POST['nim'] ?? '');
    $kode_matkul = trim($_POST['kode_matkul'] ?? '');
    $matkul = trim($_POST['matkul'] ?? '');
    $sks = (int)($_POST['sks'] ?? 0);
    $nilai = trim($_POST['nilai'] ?? '');

    // Validate input
    if (empty($nim) || empty($kode_matkul) || empty($matkul) || $sks <= 0 || empty($nilai)) {
      $error = 'Semua field harus diisi dengan benar.';
    } else {
      $check_nim = $koneksi->prepare("SELECT nim FROM mahasiswa WHERE nim = ?");
      $check_nim->bind_param("s", $nim);
      $check_nim->execute();
      $check_nim->store_result();

      if ($check_nim->num_rows === 0) {
        $error = "NIM tidak ditemukan.";
      } else {
        $check_record = $koneksi->prepare("SELECT id FROM transkrip WHERE nim = ? AND kode_matkul = ?");
        $check_record->bind_param("ss", $nim, $kode_matkul);
        $check_record->execute();
        $check_record->store_result();

        if ($check_record->num_rows > 0) {
          $update = $koneksi->prepare("UPDATE transkrip SET matkul=?, sks=?, nilai=? WHERE nim=? AND kode_matkul=?");
          $update->bind_param("sisss", $matkul, $sks, $nilai, $nim, $kode_matkul);
          if ($update->execute()) {
            $message = "Nilai berhasil diperbarui.";
            logSecurityEvent($_SESSION['username'], 'admin', 'success', "Updated grade for NIM: $nim, Course: $kode_matkul");
          } else {
            $error = "Gagal memperbarui nilai.";
          }
          $update->close();
        } else {
          $insert = $koneksi->prepare("INSERT INTO transkrip (nim, kode_matkul, matkul, sks, nilai) VALUES (?, ?, ?, ?, ?)");
          $insert->bind_param("sssis", $nim, $kode_matkul, $matkul, $sks, $nilai);
          if ($insert->execute()) {
            $message = "Nilai berhasil ditambahkan.";
            logSecurityEvent($_SESSION['username'], 'admin', 'success', "Added grade for NIM: $nim, Course: $kode_matkul");
          } else {
            $error = "Gagal menambahkan nilai.";
          }
          $insert->close();
        }
        $check_record->close();
      }
      $check_nim->close();
    }
  }
}

$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <title>Upload Nilai</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>

<body class="bg-light">
  <?php include 'sidebar.php'; ?>
  <div class="content p-4">
    <div class="card shadow p-4">
      <h3 class="mb-3">Upload Nilai Mahasiswa</h3>
      
      <?php if (!empty($message)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
      <?php endif; ?>
      
      <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>
      
      <form method="post" action="">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
        
        <div class="mb-3">
          <label for="nim" class="form-label">NIM</label>
          <input type="text" class="form-control" id="nim" name="nim" value="<?php echo htmlspecialchars($nim); ?>" required maxlength="20" />
        </div>
        <div class="mb-3">
          <label for="kode_matkul" class="form-label">Kode Mata Kuliah</label>
          <input type="text" class="form-control" id="kode_matkul" name="kode_matkul" value="<?= htmlspecialchars($kode_matkul) ?>" required />
        </div>
        <div class="mb-3">
          <label for="matkul" class="form-label">Mata Kuliah</label>
          <input type="text" class="form-control" id="matkul" name="matkul" value="<?= htmlspecialchars($matkul) ?>" required />
        </div>
        <div class="mb-3">
          <label for="sks" class="form-label">SKS</label>
          <input type="number" class="form-control" id="sks" name="sks" value="<?= htmlspecialchars($sks) ?>" required />
        </div>
        <div class="mb-3">
          <label for="nilai" class="form-label">Nilai</label>
          <input type="text" class="form-control" id="nilai" name="nilai" value="<?= htmlspecialchars($nilai) ?>" required />
        </div>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </form>
    </div>
  </div>
</body>
</html>