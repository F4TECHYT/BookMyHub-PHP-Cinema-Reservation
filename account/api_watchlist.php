<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$userId = $_SESSION['user_id'] ?? 0;

if (!$userId) {
  echo json_encode(["status"=>"error","message"=>"Not logged in"]); exit;
}

if ($method === 'GET') {
  // List watchlist items for user (join to get titles and posters)
  $sql = "SELECT w.event_id AS id, m.event_name AS title, m.category AS language, m.event_image AS poster
          FROM tablewishlist w LEFT JOIN tableevent m ON w.event_id=m.event_id
          WHERE w.user_id = ? ORDER BY w.id DESC";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('i', $userId);
  $stmt->execute();
  $res = $stmt->get_result();
  $items = [];
  while ($row = $res->fetch_assoc()) { $items[] = $row; }
  $stmt->close();
  echo json_encode(["status"=>"success","items"=>$items]);
  exit;
}

// POST modifications
$raw = file_get_contents('php://input');
$data = json_decode($raw, true) ?: [];
$action = $data['action'] ?? '';
$movieId = intval($data['movie_id'] ?? 0);

if ($action === 'add' && $movieId > 0) {
  $stmt = $conn->prepare('INSERT IGNORE INTO tablewishlist (user_id, event_id) VALUES (?, ?)');
  if ($stmt) { $stmt->bind_param('ii', $userId, $movieId); $stmt->execute(); $stmt->close(); }
  echo json_encode(["status"=>"success","message"=>"Added to watchlist"]); exit;
}

if ($action === 'remove' && $movieId > 0) {
  $stmt = $conn->prepare('DELETE FROM tablewishlist WHERE user_id = ? AND event_id = ?');
  if ($stmt) { $stmt->bind_param('ii', $userId, $movieId); $stmt->execute(); $stmt->close(); }
  echo json_encode(["status"=>"success","message"=>"Removed from watchlist"]); exit;
}

echo json_encode(["status"=>"error","message"=>"Invalid request"]);
?>


