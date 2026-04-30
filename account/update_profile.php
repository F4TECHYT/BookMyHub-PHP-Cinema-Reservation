<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';
requireLogin();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    verifyCsrfOrFail();
    
    $userId = $_SESSION['user_id'];
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    
    // Validation
    if (empty($name) || empty($email)) {
        $_SESSION['error_message'] = "Name and email are required.";
        header("Location: profile_settings.php");
        exit;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error_message'] = "Please enter a valid email address.";
        header("Location: profile_settings.php");
        exit;
    }
    
    // Check if email is already taken by another user
    $checkStmt = $conn->prepare("SELECT user_id AS id FROM tableuser WHERE email_id = ? AND user_id != ?");
    $checkStmt->bind_param('si', $email, $userId);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows > 0) {
        $_SESSION['error_message'] = "This email is already registered to another account.";
        header("Location: profile_settings.php");
        exit;
    }
    $checkStmt->close();
    
    // Validate phone number if provided
    if (!empty($phone)) {
        // Remove any non-digit characters except +
        $phone = preg_replace('/[^\d+]/', '', $phone);
        if (strlen($phone) < 10) {
            $_SESSION['error_message'] = "Please enter a valid phone number.";
            header("Location: profile_settings.php");
            exit;
        }
    }
    
    // Update user profile
    $stmt = $conn->prepare("UPDATE tableuser SET user_name = ?, email_id = ?, phone = ?, address = ? WHERE user_id = ?");
    $stmt->bind_param('ssssi', $name, $email, $phone, $address, $userId);
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Profile updated successfully!";
        
        // Update session data if email changed
        if ($_SESSION['user_email'] ?? '' !== $email) {
            $_SESSION['user_email'] = $email;
        }
    } else {
        $_SESSION['error_message'] = "Error updating profile. Please try again.";
    }
    
    $stmt->close();
}

header("Location: profile_settings.php");
exit;
?>
