<?php
session_start();
require_once __DIR__ . '/../app/db.php';

// Check if user is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Access denied. Admins only.");
}

$imageId = intval($_GET['id'] ?? 0);

if ($imageId <= 0) {
    $_SESSION['error_message'] = 'Invalid image ID.';
    header('Location: admin.php');
    exit;
}

// Get image path before deleting
$stmt = $conn->prepare("SELECT image_path FROM auditorium_gallery WHERE id = ?");
$stmt->bind_param('i', $imageId);
$stmt->execute();
$result = $stmt->get_result();
$image = $result->fetch_assoc();
$stmt->close();

if ($image) {
    // Delete file from filesystem
    $filePath = __DIR__ . '/../public/' . $image['image_path'];
    if (file_exists($filePath)) {
        unlink($filePath);
    }
    
    // Delete from database
    $stmt = $conn->prepare("DELETE FROM auditorium_gallery WHERE id = ?");
    $stmt->bind_param('i', $imageId);
    if ($stmt->execute()) {
        $_SESSION['success_message'] = 'Gallery image deleted successfully!';
    } else {
        $_SESSION['error_message'] = 'Failed to delete gallery image.';
    }
    $stmt->close();
} else {
    $_SESSION['error_message'] = 'Gallery image not found.';
}

header('Location: admin.php');
exit;
?>

