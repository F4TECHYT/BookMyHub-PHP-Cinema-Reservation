<?php
session_start();
require_once __DIR__ . '/../app/db.php';
header('Content-Type: application/json');

$movieId = intval($_GET['id'] ?? 0);

if ($movieId <= 0) {
  echo json_encode(["status" => "error", "message" => "Invalid movie ID"]);
  exit;
}

// Fetch movie details including poster
$stmt = $conn->prepare("SELECT event_id AS id, event_name AS title, category AS language, event_image AS poster FROM tableevent WHERE event_id = ? LIMIT 1");
$stmt->bind_param('i', $movieId);
$stmt->execute();
$result = $stmt->get_result();
$movie = $result->fetch_assoc();
$stmt->close();

if ($movie) {
  echo json_encode(["status" => "success", "movie" => $movie]);
} else {
  echo json_encode(["status" => "error", "message" => "Movie not found"]);
}
?>

