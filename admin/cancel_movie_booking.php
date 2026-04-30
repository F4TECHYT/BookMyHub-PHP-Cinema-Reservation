<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    die('Access denied');
}

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    $_SESSION['error_message'] = 'Invalid booking ID.';
    header('Location: admin.php');
    exit;
}

// Get booking info
$stmt = $conn->prepare("SELECT b.booking_id, b.user_id, b.status, u.email_id as email, u.user_name as name, m.event_name AS movie_title
                        FROM tablebooking b 
                        JOIN tableuser u ON b.user_id=u.user_id 
                        JOIN tableevent m ON b.event_id=m.event_id 
                        WHERE b.booking_id = ? LIMIT 1");
if (!$stmt) {
    $_SESSION['error_message'] = 'Database error: ' . $conn->error;
    header('Location: admin.php');
    exit;
}

$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$bk = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (!$bk) {
    $_SESSION['error_message'] = 'Booking not found.';
    header('Location: admin.php');
    exit;
}

if ($bk['status'] === 'cancelled') {
    $_SESSION['error_message'] = 'Booking is already cancelled.';
    header('Location: admin.php');
    exit;
}

// Update booking status to cancelled
$upd = $conn->prepare("UPDATE tablebooking SET status='cancelled' WHERE booking_id=?");
if (!$upd) {
    $_SESSION['error_message'] = 'Database error: ' . $conn->error;
    header('Location: admin.php');
    exit;
}

$upd->bind_param('i', $id);
if ($upd->execute()) {
    // Send email notification
    $email = $bk['email'];
    $name = $bk['name'];
    $subject = 'Your movie booking has been cancelled - Refund initiated';
    $body = "Hello {$name},\n\n"
          . "We are writing to inform you that your movie booking for '{$bk['movie_title']}' has been cancelled by the administrator.\n"
          . "A refund has been initiated to your original payment method. It may take 5-7 business days to reflect.\n\n"
          . "If you have any questions, please reply to this email.\n\n"
          . "— BookMyHub";
    $headers = 'From: no-reply@bookmyhub.local';
    @mail($email, $subject, $body, $headers);

    // Insert notification
    $stmtN = $conn->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, 'cancellation', ?, ?)");
    if ($stmtN) {
        $nt = 'Movie booking cancelled';
        $nm = "Your movie booking for '{$bk['movie_title']}' was cancelled by admin. Refund initiated.";
        $stmtN->bind_param('iss', $bk['user_id'], $nt, $nm);
        $stmtN->execute();
        $stmtN->close();
    }

    $_SESSION['success_message'] = 'Movie booking cancelled successfully and user notified.';
} else {
    $_SESSION['error_message'] = 'Failed to cancel booking.';
}
$upd->close();

header('Location: admin.php');
exit;
?>

