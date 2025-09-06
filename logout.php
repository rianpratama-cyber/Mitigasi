<?php
include 'config.php';

// Log the logout event if user was logged in
if (isset($_SESSION['username'])) {
    logSecurityEvent($_SESSION['username'], 'admin', 'success', 'User logged out');
} elseif (isset($_SESSION['nim'])) {
    logSecurityEvent($_SESSION['nim'], 'mahasiswa', 'success', 'User logged out');
}

// Clear all session data
$_SESSION = array();

// Delete the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Start a new session for flash message
session_start();
regenerateSessionId();

// Redirect to login with success message
header("Location: index.php?success=logout");
exit;
?>
