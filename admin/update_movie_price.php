<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { http_response_code(403); die('Access denied'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  verifyCsrfOrFail();
  $movieId = intval($_POST['movie_id'] ?? 0);
  $price = isset($_POST['price']) ? floatval($_POST['price']) : 0;
  if ($movieId > 0 && $price >= 0) {
    $stmt = $conn->prepare('UPDATE tableevent SET price = ? WHERE event_id = ?');
    if ($stmt) { $stmt->bind_param('di', $price, $movieId); $stmt->execute(); $stmt->close(); }
    $_SESSION['success_message'] = 'Price updated.';
  } else {
    $_SESSION['error_message'] = 'Invalid input.';
  }
}
header('Location: admin.php');
exit;
?>


