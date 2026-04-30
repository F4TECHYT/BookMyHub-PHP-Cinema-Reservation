<?php
/**
 * BookMyHub Configuration File
 * 
 * IMPORTANT: Update these settings for production deployment
 */

// ============================================================
// ENVIRONMENT
// ============================================================
define('APP_ENV', 'development'); // Options: 'development', 'production'
define('APP_NAME', 'BookMyHub');
define('APP_URL', 'http://localhost/Project'); // Update for production

// ============================================================
// DATABASE CONFIGURATION
// ============================================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'bookmyhub');

// ============================================================
// SECURITY
// ============================================================
define('SESSION_LIFETIME', 7200); // 2 hours in seconds
define('CSRF_TOKEN_NAME', '_csrf_token');
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes in seconds

// ============================================================
// FILE UPLOADS
// ============================================================
define('UPLOAD_DIR', __DIR__ . '/public/uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB in bytes
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/jpg', 'image/webp']);

// ============================================================
// PAGINATION
// ============================================================
define('MOVIES_PER_PAGE', 20);
define('BOOKINGS_PER_PAGE', 20);
define('ADMIN_ITEMS_PER_PAGE', 50);

// ============================================================
// PRICING
// ============================================================
define('DEFAULT_MOVIE_PRICE', 150);
define('DEFAULT_AUDITORIUM_PRICE', 5000);

// Seat class pricing add-ons
define('PREMIUM_CLASS_ADDON', 200);
define('GOLD_CLASS_ADDON', 150);
define('SILVER_CLASS_ADDON', 100);
define('ORDINARY_CLASS_ADDON', 50);

// Seat Row Constants (for pricing calculation)
define('SEAT_ROW_PREMIUM', 'A');
define('SEAT_ROWS_GOLD', ['B', 'C', 'D']);
define('SEAT_ROWS_SILVER', ['E', 'F', 'G']);
define('SEAT_ROWS_ORDINARY', ['H', 'I', 'J', 'K', 'L', 'M', 'N']);

// ============================================================
// BOOKING
// ============================================================
define('MAX_SEATS_PER_BOOKING', 10);
define('BOOKING_CANCELLATION_HOURS', 2); // Hours before show time
define('REFUND_PROCESSING_DAYS', '3-5 business days');

// ============================================================
// ERROR HANDLING (Production Settings)
// ============================================================
if (APP_ENV === 'production') {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/logs/error.log');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

// ============================================================
// TIMEZONE
// ============================================================
date_default_timezone_set('Asia/Kolkata'); // Update for your timezone

// ============================================================
// HELPER FUNCTIONS
// ============================================================

/**
 * Get application URL (dynamic, not hard-coded)
 * 
 * @param string $path Optional path to append
 * @return string Application URL
 */
function appUrl($path = '') {
    if (defined('APP_URL') && APP_URL) {
        $baseUrl = APP_URL;
    } else {
        // Auto-detect URL from server
        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $scriptName = dirname($_SERVER['SCRIPT_NAME'] ?? '');
        $baseUrl = $protocol . '://' . $host . rtrim($scriptName, '/');
    }
    return $baseUrl . ($path ? '/' . ltrim($path, '/') : '');
}

/**
 * Get asset URL (dynamic)
 * 
 * @param string $path Asset path
 * @return string Full asset URL
 */
function assetUrl($path) {
    return appUrl('/public/assets/' . ltrim($path, '/'));
}

/**
 * Get upload URL (dynamic)
 * 
 * @param string $path Upload path
 * @return string Full upload URL
 */
function uploadUrl($path) {
    return appUrl('/public/uploads/' . ltrim($path, '/'));
}

/**
 * Check if in production
 */
function isProduction() {
    return APP_ENV === 'production';
}

/**
 * Check if in development
 */
function isDevelopment() {
    return APP_ENV === 'development';
}

/**
 * Log error message
 */
function logError($message, $context = []) {
    $logMessage = date('Y-m-d H:i:s') . ' - ' . $message;
    if (!empty($context)) {
        $logMessage .= ' - Context: ' . json_encode($context);
    }
    error_log($logMessage . PHP_EOL, 3, __DIR__ . '/logs/error.log');
}

/**
 * Log activity
 */
function logActivity($userId, $action, $details = '') {
    $logMessage = date('Y-m-d H:i:s') . " - User $userId - $action";
    if ($details) {
        $logMessage .= " - $details";
    }
    error_log($logMessage . PHP_EOL, 3, __DIR__ . '/logs/activity.log');
}

// ============================================================
// AUTO-CREATE LOGS DIRECTORY
// ============================================================
if (!file_exists(__DIR__ . '/logs')) {
    mkdir(__DIR__ . '/logs', 0755, true);
    file_put_contents(__DIR__ . '/logs/.htaccess', "Deny from all");
}
?>

