<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { die('Access denied'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  verifyCsrfOrFail();
  $movieId = intval($_POST['movie_id'] ?? 0);
  $showDate = trim($_POST['show_date'] ?? '');
  $showTime = trim($_POST['show_time'] ?? '');
  if ($movieId > 0 && $showDate !== '' && $showTime !== '') {
    $stmt = $conn->prepare('INSERT INTO movie_shows (event_id, show_date, show_time) VALUES (?, ?, ?)');
    $stmt->bind_param('iss', $movieId, $showDate, $showTime);
    $stmt->execute();
    $stmt->close();
    $_SESSION['success_message'] = 'Showtime added successfully!';
  } else {
    $_SESSION['error_message'] = 'Please fill all required fields.';
  }
}
header('Location: admin.php');
exit;

