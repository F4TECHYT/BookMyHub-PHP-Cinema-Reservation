<?php
/**
 * User Model
 * 
 * Handles user-related database operations
 */

class User {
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
     * Find user by email
     * 
     * @param string $email User email
     * @return array|null User data or null if not found
     */
    public function findByEmail($email) {
        $stmt = $this->conn->prepare("
            SELECT user_id AS id, user_name AS name, email_id AS email, 
                   password, role, phone, address, created_at 
            FROM tableuser 
            WHERE email_id = ? 
            LIMIT 1
        ");
        
        if (!$stmt) {
            return null;
        }
        
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
        
        return $user;
    }
    
    /**
     * Find user by ID
     * 
     * @param int $userId User ID
     * @return array|null User data or null if not found
     */
    public function findById($userId) {
        $stmt = $this->conn->prepare("
            SELECT user_id AS id, user_name AS name, email_id AS email, 
                   role, phone, address, created_at 
            FROM tableuser 
            WHERE user_id = ? 
            LIMIT 1
        ");
        
        if (!$stmt) {
            return null;
        }
        
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
        
        return $user;
    }
    
    /**
     * Create new user
     * 
     * @param array $data User data (name, email, password, phone, address)
     * @return int|null User ID or null on failure
     */
    public function create($data) {
        $stmt = $this->conn->prepare("
            INSERT INTO tableuser (user_name, email_id, password, phone, address) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        if (!$stmt) {
            return null;
        }
        
        $stmt->bind_param(
            'sssss',
            $data['name'],
            $data['email'],
            $data['password'],
            $data['phone'] ?? null,
            $data['address'] ?? null
        );
        
        if ($stmt->execute()) {
            $userId = $this->conn->insert_id;
            $stmt->close();
            return $userId;
        }
        
        $stmt->close();
        return null;
    }
    
    /**
     * Update user profile
     * 
     * @param int $userId User ID
     * @param array $data User data to update
     * @return bool Success status
     */
    public function update($userId, $data) {
        $updates = [];
        $params = [];
        $types = '';
        
        if (isset($data['name'])) {
            $updates[] = "user_name = ?";
            $params[] = $data['name'];
            $types .= 's';
        }
        
        if (isset($data['email'])) {
            $updates[] = "email_id = ?";
            $params[] = $data['email'];
            $types .= 's';
        }
        
        if (isset($data['phone'])) {
            $updates[] = "phone = ?";
            $params[] = $data['phone'];
            $types .= 's';
        }
        
        if (isset($data['address'])) {
            $updates[] = "address = ?";
            $params[] = $data['address'];
            $types .= 's';
        }
        
        if (isset($data['password'])) {
            $updates[] = "password = ?";
            $params[] = $data['password'];
            $types .= 's';
        }
        
        if (empty($updates)) {
            return false;
        }
        
        $params[] = $userId;
        $types .= 'i';
        
        $sql = "UPDATE tableuser SET " . implode(', ', $updates) . " WHERE user_id = ?";
        $stmt = $this->conn->prepare($sql);
        
        if (!$stmt) {
            return false;
        }
        
        $stmt->bind_param($types, ...$params);
        $result = $stmt->execute();
        $stmt->close();
        
        return $result;
    }
    
    /**
     * Check if email exists
     * 
     * @param string $email Email to check
     * @param int|null $excludeUserId User ID to exclude from check
     * @return bool True if email exists
     */
    public function emailExists($email, $excludeUserId = null) {
        if ($excludeUserId) {
            $stmt = $this->conn->prepare("
                SELECT COUNT(*) as count 
                FROM tableuser 
                WHERE email_id = ? AND user_id != ?
            ");
            $stmt->bind_param('si', $email, $excludeUserId);
        } else {
            $stmt = $this->conn->prepare("
                SELECT COUNT(*) as count 
                FROM tableuser 
                WHERE email_id = ?
            ");
            $stmt->bind_param('s', $email);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        $stmt->close();
        
        return (int)$data['count'] > 0;
    }
}

