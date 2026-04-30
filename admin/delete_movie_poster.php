<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    die('Access denied');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    
    $movieId = intval($_POST['movie_id'] ?? 0);
    if ($movieId <= 0) {
        $_SESSION['error_message'] = 'Invalid movie ID.';
        header('Location: admin.php');
        exit;
    }

    // Get current poster path from database
    $getStmt = $conn->prepare("SELECT event_image FROM tableevent WHERE event_id = ?");
    if (!$getStmt) {
        $_SESSION['error_message'] = 'Database error: ' . $conn->error;
        header('Location: admin.php');
        exit;
    }
    
    $getStmt->bind_param('i', $movieId);
    $getStmt->execute();
    $result = $getStmt->get_result();
    $movie = $result->fetch_assoc();
    $getStmt->close();
    
    if (!$movie) {
        $_SESSION['error_message'] = 'Movie not found.';
        header('Location: admin.php');
        exit;
    }
    
    // Delete the physical poster file if it exists
    if (!empty($movie['event_image'])) {
        $posterPath = __DIR__ . '/../public/' . $movie['event_image'];
        if (file_exists($posterPath) && is_file($posterPath)) {
            // Only delete if it's in the uploads directory (not a default image)
            if (strpos($movie['event_image'], 'uploads/') === 0) {
                @unlink($posterPath);
            }
        }
    }
    
    // Update database to clear the poster path
    $updStmt = $conn->prepare("UPDATE tableevent SET event_image = NULL WHERE event_id = ?");
    if (!$updStmt) {
        $_SESSION['error_message'] = 'Database error: ' . $conn->error;
        header('Location: admin.php');
        exit;
    }
    
    $updStmt->bind_param('i', $movieId);
    if ($updStmt->execute()) {
        $_SESSION['success_message'] = 'Movie poster deleted successfully!';
    } else {
        $_SESSION['error_message'] = 'Failed to delete movie poster.';
    }
    $updStmt->close();
    
    header('Location: admin.php');
    exit;
} else {
    $_SESSION['error_message'] = 'Invalid request method.';
    header('Location: admin.php');
    exit;
}
?>

