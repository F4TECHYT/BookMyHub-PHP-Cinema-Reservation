<?php
/**
 * Rate Limiting Utility
 * 
 * Prevents brute force attacks and API abuse
 */

class RateLimiter {
    private $conn;
    private $maxAttempts;
    private $lockoutTime;
    
    /**
     * Constructor
     * 
     * @param mysqli $conn Database connection
     * @param int $maxAttempts Maximum attempts allowed
     * @param int $lockoutTime Lockout time in seconds
     */
    public function __construct($conn, $maxAttempts = null, $lockoutTime = null) {
        $this->conn = $conn;
        $this->maxAttempts = $maxAttempts ?? MAX_LOGIN_ATTEMPTS;
        $this->lockoutTime = $lockoutTime ?? LOGIN_LOCKOUT_TIME;
        
        // Create login_attempts table if it doesn't exist
        $this->createTableIfNotExists();
    }
    
    /**
     * Create login_attempts table
     */
    private function createTableIfNotExists() {
        $this->conn->query("
            CREATE TABLE IF NOT EXISTS login_attempts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                identifier VARCHAR(255) NOT NULL,
                attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                ip_address VARCHAR(45),
                INDEX idx_identifier_time (identifier, attempt_time),
                INDEX idx_ip_time (ip_address, attempt_time)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }
    
    /**
     * Check if action is rate limited
     * 
     * @param string $identifier Unique identifier (email, IP, etc.)
     * @param string $action Action type (default: 'login')
     * @return array ['allowed' => bool, 'remaining' => int, 'resetTime' => int]
     */
    public function checkLimit($identifier, $action = 'login') {
        $key = $action . ':' . $identifier;
        $timeWindow = time() - $this->lockoutTime;
        
        // Count attempts in the time window
        $stmt = $this->conn->prepare("
            SELECT COUNT(*) as attempts 
            FROM login_attempts 
            WHERE identifier = ? AND attempt_time > FROM_UNIXTIME(?)
        ");
        $stmt->bind_param('si', $key, $timeWindow);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        $attempts = (int)$data['attempts'];
        $stmt->close();
        
        $remaining = max(0, $this->maxAttempts - $attempts);
        $allowed = $attempts < $this->maxAttempts;
        
        // Get oldest attempt to calculate reset time
        $stmt = $this->conn->prepare("
            SELECT UNIX_TIMESTAMP(attempt_time) as oldest_time 
            FROM login_attempts 
            WHERE identifier = ? AND attempt_time > FROM_UNIXTIME(?)
            ORDER BY attempt_time ASC 
            LIMIT 1
        ");
        $stmt->bind_param('si', $key, $timeWindow);
        $stmt->execute();
        $result = $stmt->get_result();
        $oldest = $result->fetch_assoc();
        $resetTime = $oldest ? ($oldest['oldest_time'] + $this->lockoutTime) : time();
        $stmt->close();
        
        return [
            'allowed' => $allowed,
            'remaining' => $remaining,
            'resetTime' => $resetTime
        ];
    }
    
    /**
     * Record an attempt
     * 
     * @param string $identifier Unique identifier
     * @param string $action Action type
     */
    public function recordAttempt($identifier, $action = 'login') {
        $key = $action . ':' . $identifier;
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
        
        $stmt = $this->conn->prepare("
            INSERT INTO login_attempts (identifier, ip_address) VALUES (?, ?)
        ");
        $stmt->bind_param('ss', $key, $ipAddress);
        $stmt->execute();
        $stmt->close();
        
        // Clean up old records (older than lockout time)
        $this->cleanup();
    }
    
    /**
     * Clear attempts for an identifier
     * 
     * @param string $identifier Unique identifier
     * @param string $action Action type
     */
    public function clearAttempts($identifier, $action = 'login') {
        $key = $action . ':' . $identifier;
        $stmt = $this->conn->prepare("DELETE FROM login_attempts WHERE identifier = ?");
        $stmt->bind_param('s', $key);
        $stmt->execute();
        $stmt->close();
    }
    
    /**
     * Clean up old records
     */
    private function cleanup() {
        // Only cleanup occasionally (1% chance to avoid overhead)
        if (rand(1, 100) === 1) {
            $timeWindow = time() - ($this->lockoutTime * 2);
            $this->conn->query("DELETE FROM login_attempts WHERE attempt_time < FROM_UNIXTIME($timeWindow)");
        }
    }
}

