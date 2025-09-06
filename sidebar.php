<div class="sidebar text-white p-3 position-fixed h-100">
  <h5 class="text-warning">SIA Akademik</h5>
  <hr class="border-light">
  <div class="mb-2">
    Halo, <strong>
      <?php
      if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true) {
        echo htmlspecialchars($_SESSION['username']);
      } else {
        echo htmlspecialchars($_SESSION['nama']);
      }
      ?>
    </strong><br>
    <small>
      <?php
      if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true) {
        echo "Admin";
      } else {
        echo htmlspecialchars($_SESSION['nim']);
      }
      ?>
    </small>
  </div>
  <ul class="nav flex-column">
    <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true) : ?>
      <li class="nav-item">
        <a class="nav-link" href="admin_dashboard.php">
          <i class="bi bi-speedometer2"></i> Dashboard Admin
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="list_mahasiswa.php">
          <i class="bi bi-people-fill"></i> List Mahasiswa
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="upload_nilai.php">
          <i class="bi bi-upload"></i> Upload Nilai
        </a>
      </li>
    <?php else : ?>
      <li class="nav-item">
        <a class="nav-link" href="dashboard.php">
          <i class="bi bi-house-door-fill"></i> Beranda
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="pengguna.php">
          <i class="bi bi-person-circle"></i> Pengguna
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="studi.php">
          <i class="bi bi-journal-bookmark-fill"></i> Studi
        </a>
      </li>
    <?php endif; ?>
    <li class="nav-item">
      <a class="nav-link" href="security_settings.php">
        <i class="bi bi-shield-check"></i> Keamanan
      </a>
    </li>
    <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true) : ?>
    <li class="nav-item">
      <a class="nav-link" href="xss_attack_logs.php">
        <i class="bi bi-shield-exclamation"></i> XSS Monitor
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link" href="xss_attack_simulator.php">
        <i class="bi bi-bug"></i> XSS Simulator
      </a>
    </li>
    <?php endif; ?>
    <li class="nav-item">
      <a class="nav-link" href="setup_2fa.php">
        <i class="bi bi-shield-plus"></i> Setup 2FA
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link" href="<?php echo generate2FAAccessLink(); ?>" target="_blank">
        <i class="bi bi-key-fill"></i> Kode 2FA
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link" href="logout.php">
        <i class="bi bi-box-arrow-right"></i> Keluar
      </a>
    </li>
  </ul>
</div>

<style>
  .sidebar {
    width: 220px;
    background-image: url('img/background-image.jpg');
    background-size: cover;
    background-position: center;
  }

  .nav-link {
    color: white;
    transition: background-color 0.3s;
  }

  .nav-link:hover {
    background-color: rgba(255, 210, 29, 1);
  }

  .content {
    margin-left: 240px;
  }
</style>