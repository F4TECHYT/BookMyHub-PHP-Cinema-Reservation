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

if ($auditorium_id <= 0) {
    $_SESSION['error_message'] = 'Invalid auditorium ID.';
    header('Location: admin.php');
    exit;
}

// Check if image was uploaded
if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['error_message'] = 'Please select an image to upload.';
    header('Location: admin.php');
    exit;
}

// Validate file size (max 5MB)
if ($_FILES['image']['size'] > 5242880) {
    $_SESSION['error_message'] = 'File size too large. Maximum 5MB allowed.';
    header('Location: admin.php');
    exit;
}

// Get old image to delete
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

// Handle image upload
$uploadDir = __DIR__ . '/../public/uploads/auditoriums/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$fileExt = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
$allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

// Validate MIME type
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $_FILES['image']['tmp_name']);
finfo_close($finfo);
$allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

if (!in_array($fileExt, $allowedExts) || !in_array($mimeType, $allowedMimes)) {
    $_SESSION['error_message'] = 'Invalid file type. Please upload JPG, PNG, GIF, or WebP images only.';
    header('Location: admin.php');
    exit;
}

$fileName = 'auditorium_' . time() . '_' . uniqid() . '.' . $fileExt;
$targetPath = $uploadDir . $fileName;

if (!move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
    $_SESSION['error_message'] = 'Failed to upload image.';
    header('Location: admin.php');
    exit;
}

$imagePath = 'uploads/auditoriums/' . $fileName;

// Update database
$stmt = $conn->prepare("UPDATE tableauditorium SET image = ? WHERE auditorium_id = ?");
$stmt->bind_param('si', $imagePath, $auditorium_id);

if ($stmt->execute()) {
    // Delete old image if it exists and is not default
    if (!empty($auditorium['image']) && $auditorium['image'] !== 'default.jpg') {
        $oldImagePath = __DIR__ . '/../public/' . $auditorium['image'];
        if (file_exists($oldImagePath)) {
            unlink($oldImagePath);
        }
    }
    
    $_SESSION['success_message'] = 'Auditorium image updated successfully!';
} else {
    $_SESSION['error_message'] = 'Failed to update image: ' . $conn->error;
}

$stmt->close();
header('Location: admin.php');
exit;
?>

