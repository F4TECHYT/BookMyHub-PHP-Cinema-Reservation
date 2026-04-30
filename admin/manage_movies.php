<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        http_response_code(403);
        die("Access denied.");
    }
    verifyCsrfOrFail();

    $title = trim($_POST['title']);
    $lang = trim($_POST['language']);
    
    // Handle custom language
    if ($lang === '__custom__' && !empty($_POST['custom_language'])) {
        $customLang = trim($_POST['custom_language']);
        if (!empty($customLang)) {
            // Check if language already exists
            $checkStmt = $conn->prepare("SELECT id FROM languages WHERE name = ?");
            $checkStmt->bind_param('s', $customLang);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            
            if ($result->num_rows === 0) {
                // Add new language to languages table
                $insertLangStmt = $conn->prepare("INSERT INTO languages (name) VALUES (?)");
                $insertLangStmt->bind_param('s', $customLang);
                $insertLangStmt->execute();
                $insertLangStmt->close();
            }
            $checkStmt->close();
            $lang = $customLang;
        }
    }
    
    $posterPath = null;

    if (!empty($_FILES['poster']['name']) && $_FILES['poster']['error'] === UPLOAD_ERR_OK) {
        // Validate file size (max 5MB)
        if ($_FILES['poster']['size'] > 5242880) {
            $_SESSION['error_message'] = 'File size too large. Maximum 5MB allowed.';
            header('Location: admin.php');
            exit;
        }
        
        $uploadDir = __DIR__ . '/../public/uploads/';
        if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }
        $tmp = $_FILES['poster']['tmp_name'];
        $orig = basename($_FILES['poster']['name']);
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        
        // Validate MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $tmp);
        finfo_close($finfo);
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        
        if (in_array($ext, ['jpg','jpeg','png','webp']) && in_array($mimeType, $allowedMimes)) {
            $name = 'movie_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $dest = $uploadDir . $name;
            if (move_uploaded_file($tmp, $dest)) {
                $posterPath = 'uploads/' . $name;
            }
        } else {
            $_SESSION['error_message'] = 'Invalid file type. Only JPG, PNG, and WebP images allowed.';
            header('Location: admin.php');
            exit;
        }
    }

    if ($posterPath) {
        $stmt = $conn->prepare("INSERT INTO tableevent (event_name, category, event_image, price) VALUES (?, ?, ?, 0)");
        if ($stmt) { 
            $stmt->bind_param('sss', $title, $lang, $posterPath); 
            if ($stmt->execute()) {
                $_SESSION['success_message'] = 'Movie added successfully!';
            } else {
                $_SESSION['error_message'] = 'Failed to add movie.';
            }
            $stmt->close(); 
        }
    } else {
        $stmt = $conn->prepare("INSERT INTO tableevent (event_name, category, price) VALUES (?, ?, 0)");
        if ($stmt) { 
            $stmt->bind_param('ss', $title, $lang); 
            if ($stmt->execute()) {
                $_SESSION['success_message'] = 'Movie added successfully!';
            } else {
                $_SESSION['error_message'] = 'Failed to add movie.';
            }
            $stmt->close(); 
        }
    }
    header("Location: admin.php");
}
?>
