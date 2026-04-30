<?php
session_start();
require_once __DIR__ . '/../app/db.php';

// Only admins can access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied']);
    exit;
}

header('Content-Type: application/json');

// Get all stats
$totalMovies = $conn->query("SELECT COUNT(*) as count FROM tableevent")->fetch_assoc()['count'];
$movieBookings = $conn->query("SELECT COUNT(*) as count FROM tablebooking")->fetch_assoc()['count'];
$auditoriumBookings = $conn->query("SELECT COUNT(*) as count FROM auditorium_bookings")->fetch_assoc()['count'];
$totalBookings = (int)$movieBookings + (int)$auditoriumBookings;
$totalUsers = $conn->query("SELECT COUNT(*) as count FROM tableuser WHERE role='user'")->fetch_assoc()['count'];
$totalShowtimes = $conn->query("SELECT COUNT(*) as count FROM movie_shows")->fetch_assoc()['count'];

echo json_encode([
    'totalMovies' => (int)$totalMovies,
    'totalBookings' => (int)$totalBookings,
    'totalUsers' => (int)$totalUsers,
    'totalShowtimes' => (int)$totalShowtimes
]);
?>

