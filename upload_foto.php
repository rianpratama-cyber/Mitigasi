<?php
include 'config.php';

// Validate session
validateSession();

if (!isset($_SESSION['nim'])) {
  header("Location: index.php");
  exit;
}

$nim = $_SESSION['nim'];
$message = '';
$error = '';

// Get user data first
$stmt = $koneksi->prepare("SELECT * FROM mahasiswa WHERE nim = ?");
$stmt->bind_param("s", $nim);
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
    $upload_dir = 'uploads/';
    
    // Create uploads directory if it doesn't exist
    if (!is_dir($upload_dir)) {
      mkdir($upload_dir, 0755, true);
    }
    
    // File validation
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $max_file_size = 5 * 1024 * 1024; // 5MB
    
    $file_type = $_FILES['foto']['type'];
    $file_size = $_FILES['foto']['size'];
    $original_name = basename($_FILES['foto']['name']); // Prevent directory traversal
    $file_extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
    
    // Validate file type using MIME type
    if (!in_array($file_type, $allowed_types)) {
      $error = "Format file tidak diizinkan. Hanya file gambar (JPG, PNG, GIF, WebP) yang diperbolehkan.";
    }
    // Validate file extension
    elseif (!in_array($file_extension, $allowed_extensions)) {
      $error = "Ekstensi file tidak diizinkan. Hanya .jpg, .jpeg, .png, .gif, .webp yang diperbolehkan.";
    }
    // Validate file size
    elseif ($file_size > $max_file_size) {
      $error = "File terlalu besar. Maksimal ukuran file adalah 5MB.";
    }
    // Additional security: Check if it's actually an image using getimagesize
    elseif (!getimagesize($_FILES['foto']['tmp_name'])) {
      $error = "File yang diupload bukan file gambar yang valid.";
    }
    else {
      // Generate secure filename with user NIM prefix
      $new_filename = $nim . '_' . uniqid() . '.' . $file_extension;
      $upload_path = $upload_dir . $new_filename;
      
      // Delete old profile photo if exists and is not default
      $old_photo = $user_data['foto'] ?? '';
      if ($old_photo && $old_photo !== 'img/user.png' && file_exists($old_photo)) {
        unlink($old_photo);
      }
      
      if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path)) {
        $stmt = $koneksi->prepare("UPDATE mahasiswa SET foto = ? WHERE nim = ?");
        $stmt->bind_param("ss", $upload_path, $nim);
        $stmt->execute();
        
        if ($stmt->affected_rows > 0) {
          $message = "Foto profil berhasil diperbarui.";
          $_SESSION['foto'] = $upload_path; // Update session
        } else {
          $error = "Gagal memperbarui database.";
        }
        $stmt->close();
      } else {
        $error = "Gagal mengupload file.";
      }
    }
  } else {
    switch ($_FILES['foto']['error']) {
      case UPLOAD_ERR_INI_SIZE:
      case UPLOAD_ERR_FORM_SIZE:
        $error = "File terlalu besar untuk diupload.";
        break;
      case UPLOAD_ERR_PARTIAL:
        $error = "File hanya terupload sebagian.";
        break;
      case UPLOAD_ERR_NO_FILE:
        $error = "Silakan pilih file untuk diupload.";
        break;
      default:
        $error = "Terjadi kesalahan saat mengupload file.";
    }
  }
}

?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <title>Upload Foto</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>

<body class="bg-light">
  <?php include 'sidebar.php'; ?>
  <div class="content p-4">
    <div class="card shadow p-4">
      <h3 class="mb-3">Upload Foto Profil</h3>
      
      <?php if ($message): ?>
        <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
      <?php endif; ?>
      
      <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      
      <div class="row mb-4">
        <div class="col-md-4">
          <div class="text-center">
            <img src="<?= htmlspecialchars($user_data['foto']) ?>" class="img-fluid rounded" style="max-height: 200px;" alt="Foto Profil">
            <p class="mt-2">Foto Profil Saat Ini</p>
          </div>
        </div>
        <div class="col-md-8">
          <form method="post" action="" enctype="multipart/form-data">
            <div class="mb-3">
              <label for="foto" class="form-label">Pilih Foto Baru</label>
              <input type="file" class="form-control" id="foto" name="foto" 
                     accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" required>
              <div class="form-text">
                <i class="bi bi-info-circle"></i> 
                Format yang diizinkan: JPG, JPEG, PNG, GIF, WebP | Maksimal: 5MB
              </div>
            </div>
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-upload"></i> Upload Foto
            </button>
          </form>
        </div>
      </div>
      
      <a href="pengguna.php" class="btn btn-secondary">Kembali</a>
    </div>
  </div>

  <script>
    // File validation and preview
    document.getElementById('foto').addEventListener('change', function(e) {
      const file = e.target.files[0];
      if (file) {
        // Check file size (5MB = 5 * 1024 * 1024 bytes)
        if (file.size > 5 * 1024 * 1024) {
          alert('File terlalu besar! Maksimal ukuran file adalah 5MB.');
          e.target.value = '';
          return;
        }
        
        // Check file type
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
          alert('Format file tidak diizinkan! Hanya file gambar (JPG, PNG, GIF, WebP) yang diperbolehkan.');
          e.target.value = '';
          return;
        }
        
        // Preview image
        const reader = new FileReader();
        reader.onload = function(e) {
          const preview = document.querySelector('img');
          preview.src = e.target.result;
        };
        reader.readAsDataURL(file);
      }
    });
  </script>
</body>

</html>
