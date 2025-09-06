<?php
// Test script to demonstrate the new login warning system
// This file should be deleted after testing

echo "<h2>Login Warning System Demo</h2>\n";
echo "<p><strong>New Features Added:</strong></p>\n";
echo "<ul>\n";
echo "<li>✅ Warning alerts after 3+ failed login attempts</li>\n";
echo "<li>✅ Shows exact number of remaining attempts</li>\n";
echo "<li>✅ Enhanced visual styling for warnings and lockouts</li>\n";
echo "<li>✅ Dismissible alerts with close buttons</li>\n";
echo "<li>✅ Different styling for warnings vs lockouts</li>\n";
echo "</ul>\n";

echo "<p><strong>How it works:</strong></p>\n";
echo "<ol>\n";
echo "<li>Normal failed login: Standard error message</li>\n";
echo "<li>After 3rd failed attempt: <span style='color: orange; font-weight: bold;'>WARNING alert</span> with remaining attempts</li>\n";
echo "<li>After 4th failed attempt: <span style='color: orange; font-weight: bold;'>WARNING alert</span> - \"1 percobaan lagi\"</li>\n";
echo "<li>After 5th failed attempt: <span style='color: red; font-weight: bold;'>ACCOUNT LOCKED</span> for 15 minutes</li>\n";
echo "</ol>\n";

echo "<p><strong>Alert Types:</strong></p>\n";
echo "<ul>\n";
echo "<li><strong>Standard Error:</strong> Red alert for normal failed logins</li>\n";
echo "<li><strong>Warning Alert:</strong> Orange alert with warning triangle icon</li>\n";
echo "<li><strong>Lockout Alert:</strong> Red alert with lock icon and timer info</li>\n";
echo "</ul>\n";

echo "<p><strong>Test Steps:</strong></p>\n";
echo "<ol>\n";
echo "<li>Try logging in with wrong password 3 times</li>\n";
echo "<li>On 3rd failure, you'll see WARNING message</li>\n";
echo "<li>Try 2 more times to trigger account lockout</li>\n";
echo "<li>Wait 15 minutes or reset attempts in database to unlock</li>\n";
echo "</ol>\n";

echo "<p><strong>Database Reset (for testing):</strong></p>\n";
echo "<pre>UPDATE admin SET failed_login_attempts = 0, locked_until = NULL WHERE username = 'admin';\n";
echo "UPDATE mahasiswa SET failed_login_attempts = 0, locked_until = NULL WHERE nim = '21024109';</pre>\n";

echo "<hr>\n";
echo "<p><em>This demo file should be deleted for security.</em></p>\n";
?>
