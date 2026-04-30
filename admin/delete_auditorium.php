<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';

// Check if user is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Access denied. Admins only.");
}

$auditorium_id = intval($_GET['id'] ?? 0);

if ($auditorium_id <= 0) {
    $_SESSION['error_message'] = 'Invalid auditorium ID.';
    header('Location: admin.php');
    exit;
}

// Get auditorium details to delete image file
$stmt = $conn->prepare("SELECT image FROM tableauditorium WHERE auditorium_id = ?");
$stmt->bind_param('i', $auditorium_id);
$stmt->execute();
$result = $stmt->get_result();
$auditorium = $result->fetch_assoc();
$stmt->close();

if (!$auditorium) {
    $_SESSION['error_message'] = 'Auditorium not found.';
    header('Location: admin.php');
    exit;
}

// Delete image file if exists
if (!empty($auditorium['image']) && $auditorium['image'] !== 'default.jpg') {
    $imagePath = __DIR__ . '/../public/' . $auditorium['image'];
    if (file_exists($imagePath)) {
        unlink($imagePath);
    }
}

// Delete auditorium from database
$stmt = $conn->prepare("DELETE FROM tableauditorium WHERE auditorium_id = ?");
$stmt->bind_param('i', $auditorium_id);

if ($stmt->execute()) {
    $_SESSION['success_message'] = 'Auditorium deleted successfully!';
} else {
    $_SESSION['error_message'] = 'Failed to delete auditorium: ' . $conn->error;
}

$stmt->close();
header('Location: admin.php');
exit;
?>

