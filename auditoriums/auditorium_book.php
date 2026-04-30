<?php 
session_start();
require_once __DIR__ . '/../app/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
  echo json_encode(["status"=>"error","message"=>"Please login first."]); exit;
}

$payload = json_decode(file_get_contents('php://input'), true);
$hallId = trim($payload['hall_id'] ?? '');
$hallName = trim($payload['hall_name'] ?? '');
$date = trim($payload['date'] ?? '');
$hours = intval($payload['hours'] ?? 0);
$price = intval($payload['price'] ?? 0);

if ($hallId === '' || $date === '' || $hours <= 0 || $price <= 0) {
  echo json_encode(["status"=>"error","message"=>"Invalid request. Please fill all fields."]); exit;
}

$stmt = $conn->prepare("SELECT id FROM auditorium_bookings WHERE user_id = ? AND hall_id = ? AND booking_date = ? LIMIT 1");
$stmt->bind_param('iss', $_SESSION['user_id'], $hallId, $date);
$stmt->execute();
$dup = $stmt->get_result();
if ($dup && $dup->num_rows > 0) {
  echo json_encode(["status"=>"error","message"=>"You already booked this auditorium for that date."]); exit;
}

$stmt = $conn->prepare("INSERT INTO auditorium_bookings (user_id, hall_id, hall_name, booking_date, price, status) VALUES (?, ?, ?, ?, ?, 'pending')");
$stmt->bind_param('isssi', $_SESSION['user_id'], $hallId, $hallName, $date, $price);
if ($stmt->execute()) {
  $bookingId = $conn->insert_id;
  echo json_encode([
    "status" => "success",
    "message" => "Auditorium reserved successfully.",
    "redirect" => "../movies/payment.php?type=auditorium&id=$bookingId&amount=$price&description=Booking - $hallName"
  ]);
} else {
  echo json_encode(["status"=>"error","message"=>"Booking failed."]);
}
?>
