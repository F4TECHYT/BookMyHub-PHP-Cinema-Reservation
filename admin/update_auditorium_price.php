<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';

// Check if user is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Access denied. Admins only.");
}

// Verify CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ensureCsrfToken()) {
    $_SESSION['error_message'] = 'Invalid security token.';
    header('Location: admin.php');
    exit;
}

$auditorium_id = intval($_POST['auditorium_id'] ?? 0);
$price_per_hour = floatval($_POST['price_per_hour'] ?? 0);

if ($auditorium_id <= 0) {
    $_SESSION['error_message'] = 'Invalid auditorium ID.';
    header('Location: admin.php');
    exit;
}

if ($price_per_hour < 0) {
    $_SESSION['error_message'] = 'Price cannot be negative.';
    header('Location: admin.php');
    exit;
}

// Update database
$stmt = $conn->prepare("UPDATE tableauditorium SET price_per_hour = ? WHERE auditorium_id = ?");
$stmt->bind_param('di', $price_per_hour, $auditorium_id);

if ($stmt->execute()) {
    $_SESSION['success_message'] = 'Auditorium price updated successfully!';
} else {
    $_SESSION['error_message'] = 'Failed to update price: ' . $conn->error;
}

$stmt->close();
header('Location: admin.php');
exit;
?>

