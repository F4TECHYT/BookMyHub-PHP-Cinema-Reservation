<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';
requireLogin();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    verifyCsrfOrFail();
    
    $userId = $_SESSION['user_id'];
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        $_SESSION['error_message'] = "All password fields are required.";
        header("Location: profile_settings.php");
        exit;
    }
    
    if ($newPassword !== $confirmPassword) {
        $_SESSION['error_message'] = "New passwords do not match.";
        header("Location: profile_settings.php");
        exit;
    }
    
    if (strlen($newPassword) < 6) {
        $_SESSION['error_message'] = "New password must be at least 6 characters long.";
        header("Location: profile_settings.php");
        exit;
    }
    
    if ($currentPassword === $newPassword) {
        $_SESSION['error_message'] = "New password must be different from current password.";
        header("Location: profile_settings.php");
        exit;
    }
    
    // Verify current password
    $stmt = $conn->prepare("SELECT password FROM tableuser WHERE user_id = ?");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    if (!$user || !password_verify($currentPassword, $user['password'])) {
        $_SESSION['error_message'] = "Current password is incorrect.";
        header("Location: profile_settings.php");
        exit;
    }
    
    // Update password
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE tableuser SET password = ? WHERE user_id = ?");
    $stmt->bind_param('si', $hashedPassword, $userId);
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Password changed successfully!";
        
        // Logout all other sessions for security
        $stmt2 = $conn->prepare("DELETE FROM user_sessions WHERE user_id = ? AND session_id != ?");
        $currentSessionId = session_id();
        $stmt2->bind_param('is', $userId, $currentSessionId);
        $stmt2->execute();
        $stmt2->close();
    } else {
        $_SESSION['error_message'] = "Error changing password. Please try again.";
    }
    
    $stmt->close();
}

header("Location: profile_settings.php");
exit;
?>
