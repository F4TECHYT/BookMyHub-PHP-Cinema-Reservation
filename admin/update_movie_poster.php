<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { http_response_code(403); die('Access denied'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  verifyCsrfOrFail();
  $movieId = intval($_POST['movie_id'] ?? 0);
  if ($movieId <= 0) { die('Invalid movie'); }

  $posterPath = null;
  if (!empty($_FILES['poster']['name']) && $_FILES['poster']['error'] === UPLOAD_ERR_OK) {
    // Validate file size (max 5MB)
    if ($_FILES['poster']['size'] > 5242880) {
      die('File size too large. Maximum 5MB allowed.');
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
      die('Invalid file type. Only JPG, PNG, and WebP images are allowed.');
    }
  }

  if ($posterPath) {
    $stmt = $conn->prepare('UPDATE tableevent SET event_image=? WHERE event_id=?');
    if ($stmt) { $stmt->bind_param('si', $posterPath, $movieId); $stmt->execute(); $stmt->close(); }
  }

  header('Location: admin.php');
  exit;
}

echo 'Invalid request';
