<?php
/**
 * Booking Model
 * 
 * Handles booking-related database operations
 */

class Booking {
    private $conn;
    
    /**
     * Constructor
     * 
     * @param mysqli $conn Database connection
     */
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    /**
     * Create booking
     * 
     * @param array $data Booking data (event_id, show_id, user_id, seat_number, amount)
     * @return int|null Booking ID or null on failure
     */
    public function create($data) {
        $stmt = $this->conn->prepare("
            INSERT INTO tablebooking (event_id, show_id, user_id, seat_number, amount, status) 
            VALUES (?, ?, ?, ?, ?, 'confirmed')
        ");
        
        if (!$stmt) {
            return null;
        }
        
        $stmt->bind_param(
            'iiisd',
            $data['event_id'],
            $data['show_id'] ?? null,
            $data['user_id'],
            $data['seat_number'],
            $data['amount']
        );
        
        if ($stmt->execute()) {
            $bookingId = $this->conn->insert_id;
            $stmt->close();
            return $bookingId;
        }
        
        $stmt->close();
        return null;
    }
    
    /**
     * Check if seat is available
     * 
     * @param int $eventId Event ID
     * @param int $showId Show ID
     * @param string $seatNumber Seat number
     * @return bool True if available
     */
    public function isSeatAvailable($eventId, $showId, $seatNumber) {
        $stmt = $this->conn->prepare("
            SELECT COUNT(*) as count 
            FROM tablebooking 
            WHERE event_id = ? AND show_id = ? AND seat_number = ? AND status = 'confirmed'
        ");
        
        if (!$stmt) {
            return false;
        }
        
        $stmt->bind_param('iis', $eventId, $showId, $seatNumber);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        $stmt->close();
        
        return (int)$data['count'] === 0;
    }
    
    /**
     * Check multiple seats availability (batch)
     * 
     * @param int $eventId Event ID
     * @param int $showId Show ID
     * @param array $seatNumbers Array of seat numbers
     * @return array Array of booked seat numbers
     */
    public function checkSeatsAvailability($eventId, $showId, $seatNumbers) {
        if (empty($seatNumbers)) {
            return [];
        }
        
        $placeholders = str_repeat('?,', count($seatNumbers) - 1) . '?';
        $stmt = $this->conn->prepare("
            SELECT seat_number 
            FROM tablebooking 
            WHERE event_id = ? AND show_id = ? AND seat_number IN ($placeholders) AND status = 'confirmed'
        ");
        
        if (!$stmt) {
            return [];
        }
        
        $params = array_merge([$eventId, $showId], $seatNumbers);
        $types = 'ii' . str_repeat('s', count($seatNumbers));
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $bookedSeats = [];
        while ($row = $result->fetch_assoc()) {
            $bookedSeats[] = $row['seat_number'];
        }
        
        $stmt->close();
        return $bookedSeats;
    }
    
    /**
     * Get bookings by user ID
     * 
     * @param int $userId User ID
     * @param int $limit Limit results
     * @param int $offset Offset for pagination
     * @return array Array of bookings
     */
    public function getByUserId($userId, $limit = null, $offset = 0) {
        $sql = "SELECT b.*, e.event_name AS movie_name, e.event_image AS poster,
                       ms.show_date, ms.show_time
                FROM tablebooking b
                LEFT JOIN tableevent e ON b.event_id = e.event_id
                LEFT JOIN movie_shows ms ON b.show_id = ms.id
                WHERE b.user_id = ?
                ORDER BY b.booked_date DESC";
        
        if ($limit !== null) {
            $sql .= " LIMIT ? OFFSET ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('iii', $userId, $limit, $offset);
        } else {
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('i', $userId);
        }
        
        if (!$stmt) {
            return [];
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $bookings = [];
        
        while ($row = $result->fetch_assoc()) {
            $bookings[] = $row;
        }
        
        $stmt->close();
        return $bookings;
    }
    
    /**
     * Cancel booking
     * 
     * @param int $bookingId Booking ID
     * @param int $userId User ID (for authorization)
     * @return bool Success status
     */
    public function cancel($bookingId, $userId) {
        $stmt = $this->conn->prepare("
            UPDATE tablebooking 
            SET status = 'cancelled' 
            WHERE booking_id = ? AND user_id = ? AND status = 'confirmed'
        ");
        
        if (!$stmt) {
            return false;
        }
        
        $stmt->bind_param('ii', $bookingId, $userId);
        $result = $stmt->execute();
        $stmt->close();
        
        return $result;
    }
}

