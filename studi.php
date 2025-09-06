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
<html>

<head>
  <title>Transkrip Nilai</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>

<body class="bg-light">
  <?php include 'sidebar.php'; ?>
  <div class="content p-4">
    <div class="card shadow p-4">
      <h4 class="mb-4">Transkrip Nilai</h4>
      <div class="table-responsive">
        <table class="table table-bordered table-striped">
          <thead class="table-primary">
            <tr>
              <th>Kode</th>
              <th>Mata Kuliah</th>
              <th>SKS</th>
              <th>Nilai</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $nim = $_SESSION['nim'];
            $stmt = $koneksi->prepare("SELECT * FROM transkrip WHERE nim = ? ORDER BY kode_matkul");
            $stmt->bind_param("s", $nim);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
              while ($row = $result->fetch_assoc()) {
                echo "<tr>
                      <td>" . htmlspecialchars($row['kode_matkul']) . "</td>
                      <td>" . htmlspecialchars($row['matkul']) . "</td>
                      <td>" . htmlspecialchars($row['sks']) . "</td>
                      <td>" . htmlspecialchars($row['nilai']) . "</td>
                    </tr>";
              }
            } else {
              echo "<tr><td colspan='4' class='text-center'>Belum ada data transkrip.</td></tr>";
            }
            $stmt->close();
            ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</body>

</html>