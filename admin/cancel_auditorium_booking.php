<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { die('Access denied'); }

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) { die('Invalid booking id'); }

$stmt = $conn->prepare("SELECT a.id, a.user_id, a.hall_name, a.price, a.status, u.email_id as email, u.user_name as name FROM auditorium_bookings a JOIN tableuser u ON a.user_id=u.user_id WHERE a.id = ? LIMIT 1");
if (!$stmt) {
    die('Database error: ' . $conn->error);
}
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$bk = $res ? $res->fetch_assoc() : null;
$stmt->close();
if (!$bk) { die('Booking not found'); }
if ($bk['status'] === 'cancelled') { header('Location: admin.php'); exit; }

$upd = $conn->prepare("UPDATE auditorium_bookings SET status='cancelled' WHERE id=?");
if (!$upd) {
    die('Database error: ' . $conn->error);
}
$upd->bind_param('i', $id);
$upd->execute();
$upd->close();

// Email
$email = $bk['email'];
$name  = $bk['name'];
$subject = 'Your auditorium booking has been cancelled - Refund initiated';
$body = "Hello {$name},\n\n"
      . "We are writing to inform you that your auditorium booking ('{$bk['hall_name']}') has been cancelled by the administrator.\n"
      . "A refund of ₹{$bk['price']} has been initiated to your original payment method. It may take 5-7 business days to reflect.\n\n"
      . "If you have any questions, please reply to this email.\n\n"
      . "— BookMyHub";
$headers = 'From: no-reply@bookmyhub.local';
@mail($email, $subject, $body, $headers);

// Notification
$stmtN = $conn->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, 'cancellation', ?, ?)");
if ($stmtN) {
  $nt = 'Auditorium booking cancelled';
  $nm = "Your auditorium booking ('{$bk['hall_name']}') was cancelled by admin. Refund initiated (₹{$bk['price']}).";
  $stmtN->bind_param('iss', $bk['user_id'], $nt, $nm);
  $stmtN->execute();
  $stmtN->close();
}

header('Location: admin.php');
exit;
