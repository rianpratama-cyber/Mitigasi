<?php
// Fix password hashing issue
include 'config.php';

echo "Fixing password hashes...\n";

// Hash admin password properly
$admin_password = password_hash('admin123', PASSWORD_DEFAULT);
$stmt = $koneksi->prepare("UPDATE admin SET password = ? WHERE username = 'admin'");
$stmt->bind_param("s", $admin_password);
$stmt->execute();
echo "Admin password updated. New hash: $admin_password\n";

// Hash mahasiswa password properly  
$mahasiswa_password = password_hash('123456', PASSWORD_DEFAULT);
$stmt = $koneksi->prepare("UPDATE mahasiswa SET password = ? WHERE nim = '21024109'");
$stmt->bind_param("s", $mahasiswa_password);
$stmt->execute();
echo "Mahasiswa password updated. New hash: $mahasiswa_password\n";

// Test verification
echo "\nTesting verification:\n";
echo "Admin verification: " . (password_verify('admin123', $admin_password) ? 'SUCCESS' : 'FAILED') . "\n";
echo "Mahasiswa verification: " . (password_verify('123456', $mahasiswa_password) ? 'SUCCESS' : 'FAILED') . "\n";

echo "\nPassword update complete!\n";
echo "You can now login with:\n";
echo "Admin: admin / admin123\n";
echo "Mahasiswa: 21024109 / 123456\n";
?>
