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

$action = $_POST['action'] ?? '';

if ($action === 'add') {
    // Add new auditorium
    $auditorium_name = trim($_POST['auditorium_name'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $capacity = intval($_POST['capacity'] ?? 0);
    $price_per_hour = floatval($_POST['price_per_hour'] ?? 0);
    
    if (empty($auditorium_name) || empty($location) || $capacity <= 0 || $price_per_hour < 0) {
        $_SESSION['error_message'] = 'Please fill all required fields with valid data.';
        header('Location: admin.php');
        exit;
    }
    
    // Handle image upload
    $imagePath = 'default.jpg';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        // Validate file size (max 5MB)
        if ($_FILES['image']['size'] > 5242880) {
            $_SESSION['error_message'] = 'File size too large. Maximum 5MB allowed.';
            header('Location: admin.php');
            exit;
        }
        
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
        
        if (in_array($fileExt, $allowedExts) && in_array($mimeType, $allowedMimes)) {
            $fileName = 'auditorium_' . time() . '_' . uniqid() . '.' . $fileExt;
            $targetPath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                $imagePath = 'uploads/auditoriums/' . $fileName;
            }
        } else {
            $_SESSION['error_message'] = 'Invalid file type. Only JPG, PNG, GIF, and WebP images allowed.';
            header('Location: admin.php');
            exit;
        }
    }
    
    // Insert into database
    $stmt = $conn->prepare("INSERT INTO tableauditorium (auditorium_name, location, capacity, price_per_hour, image) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('ssids', $auditorium_name, $location, $capacity, $price_per_hour, $imagePath);
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = 'Auditorium added successfully!';
    } else {
        $_SESSION['error_message'] = 'Failed to add auditorium: ' . $conn->error;
    }
    
    $stmt->close();
}

header('Location: admin.php');
exit;
?>

