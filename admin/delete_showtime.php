<?php
session_start();
require_once __DIR__ . '/../app/db.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { die('Access denied'); }
$id = intval($_GET['id'] ?? 0);
if ($id > 0) {
  $stmt = $conn->prepare('DELETE FROM movie_shows WHERE id = ?');
  $stmt->bind_param('i', $id);
  if ($stmt->execute()) {
    $_SESSION['success_message'] = 'Showtime deleted successfully!';
  } else {
    $_SESSION['error_message'] = 'Failed to delete showtime.';
  }
  $stmt->close();
} else {
  $_SESSION['error_message'] = 'Invalid showtime ID.';
}
header('Location: admin.php');
exit;

