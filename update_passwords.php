<?php
// This is a temporary script to hash existing passwords
// It will be deleted after use as requested

include 'config.php';

echo "Updating passwords...\n";

// Hash admin password
$admin_password = password_hash('admin123', PASSWORD_DEFAULT);
$stmt = $koneksi->prepare("UPDATE admin SET password = ? WHERE username = 'admin'");
$stmt->bind_param("s", $admin_password);
$stmt->execute();
echo "Admin password updated.\n";

// Hash mahasiswa password
$mahasiswa_password = password_hash('123456', PASSWORD_DEFAULT);
$stmt = $koneksi->prepare("UPDATE mahasiswa SET password = ? WHERE nim = '21024109'");
$stmt->bind_param("s", $mahasiswa_password);
$stmt->execute();
echo "Mahasiswa password updated.\n";

echo "Password update complete!\n";
echo "You can now login with:\n";
echo "Admin: admin / admin123\n";
echo "Mahasiswa: 21024109 / 123456\n";
?>
