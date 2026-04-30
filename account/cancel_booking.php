<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Please login to cancel bookings']);
    exit;
}

$userId = $_SESSION['user_id'];

// Get JSON input
$input = file_get_contents('php://input');
$data = json_decode($input, true);

$bookingId = intval($data['booking_id'] ?? 0);
$type = $data['type'] ?? '';

if ($bookingId <= 0 || !in_array($type, ['movie', 'auditorium'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid booking information']);
    exit;
}

try {
    if ($type === 'movie') {
        // Cancel movie booking
        // First verify the booking belongs to the user
        $stmt = $conn->prepare("SELECT booking_id, status FROM tablebooking WHERE booking_id = ? AND user_id = ?");
        $stmt->bind_param('ii', $bookingId, $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $booking = $result->fetch_assoc();
        $stmt->close();
        
        if (!$booking) {
            echo json_encode(['status' => 'error', 'message' => 'Booking not found']);
            exit;
        }
        
        if ($booking['status'] === 'cancelled') {
            echo json_encode(['status' => 'error', 'message' => 'Booking is already cancelled']);
            exit;
        }
        
        // Update booking status to cancelled
        $stmt = $conn->prepare("UPDATE tablebooking SET status = 'cancelled' WHERE booking_id = ? AND user_id = ?");
        $stmt->bind_param('ii', $bookingId, $userId);
        $stmt->execute();
        $stmt->close();
        
        echo json_encode([
            'status' => 'success',
            'message' => 'Movie booking cancelled successfully. Refund will be processed within 3-5 business days.'
        ]);
        
    } else if ($type === 'auditorium') {
        // Cancel auditorium booking
        // First verify the booking belongs to the user
        $stmt = $conn->prepare("SELECT id, status FROM auditorium_bookings WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ii', $bookingId, $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $booking = $result->fetch_assoc();
        $stmt->close();
        
        if (!$booking) {
            echo json_encode(['status' => 'error', 'message' => 'Booking not found']);
            exit;
        }
        
        if ($booking['status'] === 'cancelled') {
            echo json_encode(['status' => 'error', 'message' => 'Booking is already cancelled']);
            exit;
        }
        
        // Update booking status to cancelled
        $stmt = $conn->prepare("UPDATE auditorium_bookings SET status = 'cancelled' WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ii', $bookingId, $userId);
        $stmt->execute();
        $stmt->close();
        
        echo json_encode([
            'status' => 'success',
            'message' => 'Auditorium booking cancelled successfully. Refund will be processed within 3-5 business days.'
        ]);
    }
    
} catch (Exception $e) {
    error_log('Cancel booking error: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'An error occurred while cancelling the booking']);
}
?>

