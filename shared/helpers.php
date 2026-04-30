<?php
/**
 * Helper Functions
 * 
 * Common utility functions used throughout the application
 */

if (session_status() !== PHP_SESSION_ACTIVE) { 
    session_start(); 
}

/**
 * Ensure CSRF token exists in session
 * 
 * @return string CSRF token
 */
function ensureCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token from request
 * 
 * @throws Exception If token is invalid
 * @return void
 */
function verifyCsrfOrFail(): void {
    $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', (string)$token)) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(["status" => "error", "message" => "Invalid CSRF token."]);
        exit;
    }
}

/**
 * Require user to be logged in
 * 
 * @throws Exception If user is not logged in
 * @return void
 */
function requireLogin(): void {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(["status" => "error", "message" => "Please login first."]);
        exit;
    }
}

/**
 * Check if current user is admin
 * 
 * @return bool True if user is admin
 */
function isAdmin(): bool { 
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin'; 
}

/**
 * Get asset URL path
 * 
 * @param string $path Asset path
 * @return string Full asset URL
 */
function asset(string $path): string { 
    return '../public/' . ltrim($path, '/'); 
}


