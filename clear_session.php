<?php
session_start();

// Clear all session data
$_SESSION = array();

// Destroy the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

echo "<!DOCTYPE html>";
echo "<html>";
echo "<head><title>Session Cleared</title></head>";
echo "<body>";
echo "<h2>Session has been cleared successfully!</h2>";
echo "<p>All session data has been removed.</p>";
echo "<p><a href='/capstoneProject/auth/login.php'>Go to Login Page</a></p>";
echo "</body>";
echo "</html>";
?>
