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

// Check if images were uploaded
if (!isset($_FILES['gallery_images']) || empty($_FILES['gallery_images']['name'][0])) {
    $_SESSION['error_message'] = 'Please select at least one image to upload.';
    header('Location: admin.php');
    exit;
}

$uploadDir = __DIR__ . '/../public/uploads/auditorium_gallery/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$uploadedCount = 0;
$files = $_FILES['gallery_images'];

// Process multiple files
for ($i = 0; $i < count($files['name']); $i++) {
    if ($files['error'][$i] !== UPLOAD_ERR_OK) {
        continue;
    }
    
    // Validate file size (max 5MB)
    if ($files['size'][$i] > 5242880) {
        continue;
    }
    
    $fileExt = strtolower(pathinfo($files['name'][$i], PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    // Validate MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $files['tmp_name'][$i]);
    finfo_close($finfo);
    $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    
    if (!in_array($fileExt, $allowedExts) || !in_array($mimeType, $allowedMimes)) {
        continue;
    }
    
    $fileName = 'gallery_' . $auditorium_id . '_' . time() . '_' . uniqid() . '.' . $fileExt;
    $targetPath = $uploadDir . $fileName;
    
    if (move_uploaded_file($files['tmp_name'][$i], $targetPath)) {
        // Insert into database
        $imagePath = 'uploads/auditorium_gallery/' . $fileName;
        $stmt = $conn->prepare("INSERT INTO auditorium_gallery (auditorium_id, image_path) VALUES (?, ?)");
        $stmt->bind_param('is', $auditorium_id, $imagePath);
        if ($stmt->execute()) {
            $uploadedCount++;
        }
        $stmt->close();
    }
}

if ($uploadedCount > 0) {
    $_SESSION['success_message'] = "$uploadedCount image(s) uploaded successfully!";
} else {
    $_SESSION['error_message'] = 'No images were uploaded. Please check file formats and sizes.';
}

header('Location: admin.php');
exit;
?>

