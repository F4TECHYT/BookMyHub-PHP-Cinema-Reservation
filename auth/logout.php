<?php
session_start();
require_once __DIR__ . '/../app/db.php';

// Get session ID before destroying session
$sid = session_id();

// Delete session from database
if ($sid) {
    $stmt = $conn->prepare("DELETE FROM user_sessions WHERE session_id = ?");
    if ($stmt) {
        $stmt->bind_param('s', $sid);
        $stmt->execute();
        $stmt->close();
    }
}

// Clear all session variables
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

// Redirect to home page
header("Location: ../home/index.php");
exit();
?>
