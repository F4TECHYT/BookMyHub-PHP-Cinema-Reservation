<?php
session_start();
require_once __DIR__ . '/../app/db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Please login first."]);
    exit;
}

$booking_type = $_POST['type'] ?? '';
$booking_id = $_POST['id'] ?? '';
$payment_method = $_POST['payment_method'] ?? '';

if (!in_array($booking_type, ['movie', 'auditorium']) || empty($booking_id)) {
    echo json_encode(["status" => "error", "message" => "Invalid booking details."]);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    if ($booking_type === 'auditorium') {
        // Update auditorium booking status to confirmed
        $stmt = $conn->prepare("UPDATE auditorium_bookings SET status = 'confirmed' WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ii', $booking_id, $user_id);
        
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            // Get booking details for confirmation
            $stmt = $conn->prepare("SELECT hall_name, booking_date, price FROM auditorium_bookings WHERE id = ? AND user_id = ?");
            $stmt->bind_param('ii', $booking_id, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $booking = $result->fetch_assoc();
            
            echo json_encode([
                "status" => "success",
                "message" => "Payment successful! Your auditorium booking has been confirmed.",
                "redirect" => "payment_success.php?type=auditorium&id=" . $booking_id . "&amount=" . $booking['price'],
                "booking_details" => $booking
            ]);
        } else {
            echo json_encode(["status" => "error", "message" => "Booking not found or already processed."]);
        }
    } else {
        // For movie bookings, they are already confirmed in seats_book.php
        // Just return success message with redirect
        echo json_encode([
            "status" => "success",
            "message" => "Payment successful! Your movie booking has been confirmed.",
            "redirect" => "payment_success.php?type=movie&id=" . $booking_id . "&amount=" . $_POST['amount']
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => "Payment processing failed. Please try again."]);
}

if (isset($stmt)) { $stmt->close(); }
?>
