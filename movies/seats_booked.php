<?php
require_once __DIR__ . '/../app/db.php';

$movie_id = intval($_GET['movie_id']);
$show_id = intval($_GET['show_id'] ?? 0);
$timesOnly = isset($_GET['times']) ? intval($_GET['times']) : 0;
$date = isset($_GET['date']) ? $_GET['date'] : null;

// If client requests times for a date, return available shows list
if ($timesOnly === 1 && $date) {
  header('Content-Type: application/json');
  $stmt = $conn->prepare("SELECT id, show_time FROM movie_shows WHERE event_id = ? AND show_date = ? ORDER BY show_time ASC");
  if ($stmt) {
    $stmt->bind_param('is', $movie_id, $date);
    $stmt->execute();
    $res = $stmt->get_result();
    $shows = [];
    while ($row = $res->fetch_assoc()) { $shows[] = ['id'=>(int)$row['id'], 'time'=>$row['show_time']]; }
    $stmt->close();
    echo json_encode(['shows' => $shows]);
  } else {
    echo json_encode(['shows' => []]);
  }
  exit;
}

// Get booked seats for the specific movie and show
if ($show_id > 0) {
  $stmt = $conn->prepare("SELECT seat_number FROM tablebooking WHERE event_id = ? AND show_id = ?");
  $stmt->bind_param('ii', $movie_id, $show_id);
} else {
  // Fallback to all seats for the movie if no show_id provided
  $stmt = $conn->prepare("SELECT seat_number FROM tablebooking WHERE event_id = ?");
  $stmt->bind_param('i', $movie_id);
}
$stmt->execute();
$res = $stmt->get_result();
$booked = [];

while ($row = $res->fetch_assoc()) {
  $booked[] = $row['seat_number'];
}

if (isset($stmt)) { $stmt->close(); }

// Debug: Log what seats are being returned as booked
error_log("Booked seats for movie $movie_id: " . json_encode($booked));

header('Content-Type: application/json');
echo json_encode($booked);
