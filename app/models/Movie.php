<?php
/**
 * Movie Model
 * 
 * Handles movie-related database operations
 */

class Movie {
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
     * Get movie by ID
     * 
     * @param int $movieId Movie ID
     * @return array|null Movie data or null if not found
     */
    public function findById($movieId) {
        $stmt = $this->conn->prepare("
            SELECT event_id AS id, event_name AS name, category AS language, 
                   event_image AS poster, price, created_at, updated_at 
            FROM tableevent 
            WHERE event_id = ? 
            LIMIT 1
        ");
        
        if (!$stmt) {
            return null;
        }
        
        $stmt->bind_param('i', $movieId);
        $stmt->execute();
        $result = $stmt->get_result();
        $movie = $result->fetch_assoc();
        $stmt->close();
        
        return $movie;
    }
    
    /**
     * Get movies by language
     * 
     * @param string $language Movie language
     * @param int $limit Limit results
     * @param int $offset Offset for pagination
     * @return array Array of movies
     */
    public function findByLanguage($language, $limit = null, $offset = 0) {
        $sql = "SELECT event_id AS id, event_name AS name, category AS language, 
                       event_image AS poster, price, created_at 
                FROM tableevent 
                WHERE category = ? 
                ORDER BY created_at DESC";
        
        if ($limit !== null) {
            $sql .= " LIMIT ? OFFSET ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('sii', $language, $limit, $offset);
        } else {
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('s', $language);
        }
        
        if (!$stmt) {
            return [];
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $movies = [];
        
        while ($row = $result->fetch_assoc()) {
            $movies[] = $row;
        }
        
        $stmt->close();
        return $movies;
    }
    
    /**
     * Create new movie
     * 
     * @param array $data Movie data (name, language, poster, price)
     * @return int|null Movie ID or null on failure
     */
    public function create($data) {
        $stmt = $this->conn->prepare("
            INSERT INTO tableevent (event_name, category, event_image, price) 
            VALUES (?, ?, ?, ?)
        ");
        
        if (!$stmt) {
            return null;
        }
        
        $stmt->bind_param(
            'sssd',
            $data['name'],
            $data['language'],
            $data['poster'] ?? null,
            $data['price'] ?? 0
        );
        
        if ($stmt->execute()) {
            $movieId = $this->conn->insert_id;
            $stmt->close();
            return $movieId;
        }
        
        $stmt->close();
        return null;
    }
    
    /**
     * Update movie
     * 
     * @param int $movieId Movie ID
     * @param array $data Movie data to update
     * @return bool Success status
     */
    public function update($movieId, $data) {
        $updates = [];
        $params = [];
        $types = '';
        
        if (isset($data['name'])) {
            $updates[] = "event_name = ?";
            $params[] = $data['name'];
            $types .= 's';
        }
        
        if (isset($data['language'])) {
            $updates[] = "category = ?";
            $params[] = $data['language'];
            $types .= 's';
        }
        
        if (isset($data['poster'])) {
            $updates[] = "event_image = ?";
            $params[] = $data['poster'];
            $types .= 's';
        }
        
        if (isset($data['price'])) {
            $updates[] = "price = ?";
            $params[] = $data['price'];
            $types .= 'd';
        }
        
        if (empty($updates)) {
            return false;
        }
        
        $params[] = $movieId;
        $types .= 'i';
        
        $sql = "UPDATE tableevent SET " . implode(', ', $updates) . " WHERE event_id = ?";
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
     * Delete movie
     * 
     * @param int $movieId Movie ID
     * @return bool Success status
     */
    public function delete($movieId) {
        $stmt = $this->conn->prepare("DELETE FROM tableevent WHERE event_id = ?");
        
        if (!$stmt) {
            return false;
        }
        
        $stmt->bind_param('i', $movieId);
        $result = $stmt->execute();
        $stmt->close();
        
        return $result;
    }
    
    /**
     * Get movie price
     * 
     * @param int $movieId Movie ID
     * @return float Movie price or 0 if not found
     */
    public function getPrice($movieId) {
        $movie = $this->findById($movieId);
        return $movie ? floatval($movie['price']) : 0;
    }
}

