<?php
session_start();
require_once __DIR__ . '/../app/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  die('Access denied.');
}

$sid = $_GET['sid'] ?? '';
if ($sid !== '') {
  $stmt = $conn->prepare("DELETE FROM user_sessions WHERE session_id = ?");
  if ($stmt) { $stmt->bind_param('s', $sid); $stmt->execute(); $stmt->close(); }
}

header('Location: admin.php');
exit;

