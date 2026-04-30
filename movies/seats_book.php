<?php
/**
 * Seat Booking Handler
 * 
 * Processes movie seat bookings with optimized batch operations
 */

session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Please login first."]);
    exit;
}

try {
    $data = json_decode(file_get_contents("php://input"), true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Invalid JSON data");
    }
    
    $movie_id = intval($data['movie_id'] ?? 0);
    $seats = is_array($data['seats'] ?? null) ? $data['seats'] : [];
    $show_id = intval($data['show_id'] ?? 0);
    $user_id = $_SESSION['user_id'];
    
    // Validation
    if ($movie_id <= 0 || $show_id <= 0) {
        throw new Exception("Invalid movie or show ID");
    }
    
    if (empty($seats)) {
        throw new Exception("No seats selected");
    }
    
    if (count($seats) > MAX_SEATS_PER_BOOKING) {
        throw new Exception("Maximum " . MAX_SEATS_PER_BOOKING . " seats per booking allowed");
    }
    
    // Get base price from movie (admin-managed show price)
    $stmt = $conn->prepare("SELECT price FROM tableevent WHERE event_id = ? LIMIT 1");
    if (!$stmt) {
        throw new Exception("Database error: " . $conn->error);
    }
    $stmt->bind_param('i', $movie_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $movieData = $result->fetch_assoc();
    $stmt->close();
    
    if (!$movieData) {
        throw new Exception("Movie not found");
    }
    
    $basePrice = floatval($movieData['price'] ?? DEFAULT_MOVIE_PRICE);
    
    // Calculate pricing using constants
    $priceByRow = [];
    // Premium Class
    $priceByRow[SEAT_ROW_PREMIUM] = $basePrice + PREMIUM_CLASS_ADDON;
    // Gold Class
    foreach (SEAT_ROWS_GOLD as $row) {
        $priceByRow[$row] = $basePrice + GOLD_CLASS_ADDON;
    }
    // Silver Class
    foreach (SEAT_ROWS_SILVER as $row) {
        $priceByRow[$row] = $basePrice + SILVER_CLASS_ADDON;
    }
    // Ordinary Class
    foreach (SEAT_ROWS_ORDINARY as $row) {
        $priceByRow[$row] = $basePrice + ORDINARY_CLASS_ADDON;
    }
    
    // Sanitize and validate seat numbers
    $validSeats = [];
    foreach ($seats as $seat) {
        $seatNum = preg_replace('/[^A-Z0-9]/', '', strtoupper((string)$seat));
        if ($seatNum !== '') {
            $validSeats[] = $seatNum;
        }
    }
    
    if (empty($validSeats)) {
        throw new Exception("No valid seat numbers provided");
    }
    
    // OPTIMIZED: Batch check for all seats at once instead of N queries
    $placeholders = str_repeat('?,', count($validSeats) - 1) . '?';
    $stmtCheck = $conn->prepare("
        SELECT seat_number 
        FROM tablebooking 
        WHERE event_id = ? AND show_id = ? AND seat_number IN ($placeholders)
    ");
    
    $params = array_merge([$movie_id, $show_id], $validSeats);
    $types = 'ii' . str_repeat('s', count($validSeats));
    $stmtCheck->bind_param($types, ...$params);
    $stmtCheck->execute();
    $result = $stmtCheck->get_result();
    
    $bookedSeats = [];
    while ($row = $result->fetch_assoc()) {
        $bookedSeats[] = $row['seat_number'];
    }
    $stmtCheck->close();
    
    // Filter out already booked seats
    $availableSeats = array_diff($validSeats, $bookedSeats);
    
    if (empty($availableSeats)) {
        echo json_encode([
            "status" => "error",
            "message" => "All selected seats are already booked."
        ]);
        exit;
    }
    
    // OPTIMIZED: Batch insert all available seats
    $stmtInsert = $conn->prepare("INSERT INTO tablebooking (event_id, show_id, user_id, seat_number, amount) VALUES (?, ?, ?, ?, ?)");
    
    $inserted = 0;
    $totalAmount = 0;
    
    foreach ($availableSeats as $seatNum) {
        $row = substr($seatNum, 0, 1);
        $price = $priceByRow[$row] ?? ($basePrice + ORDINARY_CLASS_ADDON);
        
        $stmtInsert->bind_param('iiisd', $movie_id, $show_id, $user_id, $seatNum, $price);
        if ($stmtInsert->execute()) {
            $inserted++;
            $totalAmount += $price;
        }
    }
    $stmtInsert->close();

    if ($inserted > 0) {
        $message = "Seats reserved! Proceeding to payment...";
        if (!empty($bookedSeats)) {
            $message .= " Note: " . count($bookedSeats) . " seat(s) were already booked and skipped.";
        }
        
        echo json_encode([
            "status" => "success",
            "message" => $message,
            "redirect" => "payment.php?type=movie&id=" . $movie_id . "&amount=" . $totalAmount . "&description=Movie Booking"
        ]);
        
        // Create a notification for the user (best-effort, non-blocking)
        try {
            $stmtN = $conn->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, 'booking', ?, ?)");
            if ($stmtN) {
                $title = 'Booking initiated';
                $msg = 'Your seat selection has been reserved. Complete payment to confirm.';
                $stmtN->bind_param('iss', $user_id, $title, $msg);
                $stmtN->execute();
                $stmtN->close();
            }
        } catch (Exception $e) {
            // Log but don't fail the booking
            error_log("Notification creation failed: " . $e->getMessage());
        }
    } else {
        throw new Exception("No seats could be booked. Please try again.");
    }
    
} catch (Exception $e) {
    error_log("Seat booking error: " . $e->getMessage());
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
?>
