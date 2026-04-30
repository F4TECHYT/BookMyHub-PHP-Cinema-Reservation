<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';

// Only admins can access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die('Access denied');
}

// Validate booking ID
$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    die('Invalid booking id');
}

// Fetch booking and user info
$stmt = $conn->prepare("
    SELECT a.id, a.user_id, a.hall_name, a.booking_date, a.price, a.status, u.email_id as email, u.user_name as name 
    FROM auditorium_bookings a 
    JOIN tableuser u ON a.user_id = u.user_id 
    WHERE a.id = ? 
    LIMIT 1
");
if (!$stmt) {
    die('Database error: ' . $conn->error);
}
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$bk = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (!$bk) {
    die('Booking not found');
}

if ($bk['status'] === 'confirmed') {
    header('Location: admin.php');
    exit;
}

// Update booking status to confirmed
$upd = $conn->prepare("UPDATE auditorium_bookings SET status='confirmed' WHERE id=?");
if (!$upd) {
    die('Database error: ' . $conn->error);
}
$upd->bind_param('i', $id);
$upd->execute();
$upd->close();

// Send confirmation email
$email = $bk['email'];
$name  = $bk['name'];
$subject = 'Your auditorium booking has been confirmed';
$body = "Hello {$name},\n\n"
      . "Good news! Your auditorium booking ('{$bk['hall_name']}') scheduled for {$bk['booking_date']} has been confirmed by the administrator.\n"
      . "We look forward to hosting your event.\n\n"
      . "If you have any questions, feel free to reply to this email.\n\n"
      . "— BookMyHub Team";
$headers = 'From: no-reply@bookmyhub.local';
@mail($email, $subject, $body, $headers);

// Insert notification for the user
$stmtN = $conn->prepare("
    INSERT INTO notifications (user_id, type, title, message) 
    VALUES (?, 'confirmation', ?, ?)
");
if ($stmtN) {
    $nt = 'Auditorium booking confirmed';
    $nm = "Your auditorium booking ('{$bk['hall_name']}') for {$bk['booking_date']} has been confirmed.";
    $stmtN->bind_param('iss', $bk['user_id'], $nt, $nm);
    $stmtN->execute();
    $stmtN->close();
}

// Success message + redirect
$_SESSION['success_message'] = "Booking confirmed successfully and user notified.";
header('Location: admin.php');
exit;
?>
