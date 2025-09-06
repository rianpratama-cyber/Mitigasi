<?php
// Simple XSS test page
include 'config.php';

// This should trigger XSS detection
if (isset($_GET['test'])) {
    echo "Test parameter: " . htmlspecialchars($_GET['test']);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>XSS Test Page</title>
</head>
<body>
    <h1>XSS Detection Test</h1>
    <p>Try accessing this page with XSS payloads in the URL parameter 'test':</p>
    <ul>
        <li><a href="?test=<script>alert('XSS')</script>">Basic Script Tag</a></li>
        <li><a href="?test=<img src=x onerror=alert('XSS')>">Image with Event Handler</a></li>
        <li><a href="?test=javascript:alert('XSS')">JavaScript Protocol</a></li>
    </ul>
    
    <p>Check the XSS Monitor to see if attacks are detected and logged.</p>
    <a href="xss_attack_logs.php" class="btn btn-primary">View XSS Logs</a>
</body>
</html>
