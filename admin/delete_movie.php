<?php
session_start();
require_once __DIR__ . '/../app/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    die("Access denied.");
}

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Get movie poster to delete file
    $getStmt = $conn->prepare("SELECT event_image FROM tableevent WHERE event_id = ?");
    if ($getStmt) {
        $getStmt->bind_param('i', $id);
        $getStmt->execute();
        $result = $getStmt->get_result();
        $movie = $result->fetch_assoc();
        $getStmt->close();
        
        // Delete poster file if exists
        if ($movie && !empty($movie['event_image'])) {
            $posterPath = __DIR__ . '/../public/' . $movie['event_image'];
            if (file_exists($posterPath)) {
                unlink($posterPath);
            }
        }
    }
    
    $stmt = $conn->prepare("DELETE FROM tableevent WHERE event_id = ?");
    if ($stmt) {
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $_SESSION['success_message'] = 'Movie deleted successfully!';
        } else {
            $_SESSION['error_message'] = 'Failed to delete movie.';
        }
        $stmt->close();
    }
} else {
    $_SESSION['error_message'] = 'Invalid movie ID.';
}
header("Location: admin.php");
?>
