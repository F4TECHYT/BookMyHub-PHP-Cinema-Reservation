<?php
/**
 * BookMyHub Database Connection & Schema
 * 
 * This file establishes database connection and ensures all required tables exist.
 * Tables are created automatically if they don't exist.
 */

// Load configuration
require_once __DIR__ . '/../config.php';

// Database Configuration from config.php
$host = DB_HOST;
$user = DB_USER;
$pass = DB_PASS;
$db   = DB_NAME;

mysqli_report(MYSQLI_REPORT_OFF);

// ============================================================
// CREATE DATABASE IF NOT EXISTS
// ============================================================
$serverConn = @new mysqli($host, $user, $pass);
if ($serverConn->connect_error) {
    die("Database server connection failed: " . $serverConn->connect_error);
}
$serverConn->query("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$serverConn->close();

// ============================================================
// CONNECT TO DATABASE
// ============================================================
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// ============================================================
// CORE TABLES - Essential for application functionality
// ============================================================

// ------------------------------------------------------------
// 1. USERS TABLE
// ------------------------------------------------------------
$conn->query("
CREATE TABLE IF NOT EXISTS tableuser (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  user_name VARCHAR(100) NOT NULL,
  email_id VARCHAR(100) NOT NULL UNIQUE,
  phone VARCHAR(20) DEFAULT NULL,
  address TEXT DEFAULT NULL,
  password VARCHAR(255) NOT NULL,
  otp VARCHAR(10) DEFAULT NULL,
  role ENUM('user','admin') DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX(email_id), INDEX(role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// ------------------------------------------------------------
// 2. MOVIES/EVENTS TABLE
// ------------------------------------------------------------
$conn->query("
CREATE TABLE IF NOT EXISTS tableevent (
  event_id INT AUTO_INCREMENT PRIMARY KEY,
  event_name VARCHAR(255) NOT NULL,
  category VARCHAR(100) DEFAULT NULL,
  event_image VARCHAR(255) DEFAULT NULL,
  price DECIMAL(10,2) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX(category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// ------------------------------------------------------------
// 3. MOVIE SHOWS TABLE (Showtimes for movies)
// ------------------------------------------------------------
$conn->query("
CREATE TABLE IF NOT EXISTS movie_shows (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  show_date DATE NOT NULL,
  show_time TIME NOT NULL,
  available_seats INT DEFAULT 100,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX(event_id), INDEX(show_date),
  FOREIGN KEY (event_id) REFERENCES tableevent(event_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// ------------------------------------------------------------
// 4. MOVIE BOOKINGS TABLE
// ------------------------------------------------------------
$conn->query("
CREATE TABLE IF NOT EXISTS tablebooking (
  booking_id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  show_id INT DEFAULT NULL,
  user_id INT NOT NULL,
  seat_number VARCHAR(10) NOT NULL,
  amount DECIMAL(10,2) DEFAULT 0,
  booked_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  comments TEXT NULL,
  status ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  viewed_at TIMESTAMP NULL DEFAULT NULL,
  INDEX(event_id), INDEX(user_id), INDEX(show_id), INDEX(status),
  FOREIGN KEY (event_id) REFERENCES tableevent(event_id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES tableuser(user_id) ON DELETE CASCADE,
  FOREIGN KEY (show_id) REFERENCES movie_shows(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// ------------------------------------------------------------
// 5. AUDITORIUM TABLE
// ------------------------------------------------------------
$conn->query("
CREATE TABLE IF NOT EXISTS tableauditorium (
  auditorium_id INT AUTO_INCREMENT PRIMARY KEY,
  auditorium_name VARCHAR(150) NOT NULL,
  location VARCHAR(150) NOT NULL,
  capacity INT NOT NULL DEFAULT 100,
  price_per_hour DECIMAL(10,2) DEFAULT 0,
  image VARCHAR(255) DEFAULT 'default.jpg',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX(location)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// ------------------------------------------------------------
// 5a. AUDITORIUM GALLERY TABLE
// ------------------------------------------------------------
$conn->query("
CREATE TABLE IF NOT EXISTS auditorium_gallery (
  id INT AUTO_INCREMENT PRIMARY KEY,
  auditorium_id INT NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_auditorium_id (auditorium_id),
  FOREIGN KEY (auditorium_id) REFERENCES tableauditorium(auditorium_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// ------------------------------------------------------------
// 6. AUDITORIUM BOOKINGS TABLE
// ------------------------------------------------------------
$conn->query("
CREATE TABLE IF NOT EXISTS auditorium_bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  hall_id VARCHAR(64) NOT NULL,
  hall_name VARCHAR(128) NOT NULL,
  booking_date DATE NOT NULL,
  price INT NOT NULL DEFAULT 0,
  status ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  viewed_at TIMESTAMP NULL DEFAULT NULL,
  INDEX(user_id), INDEX(booking_date), INDEX(status),
  FOREIGN KEY (user_id) REFERENCES tableuser(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// ------------------------------------------------------------
// 7. LANGUAGES TABLE
// ------------------------------------------------------------
$conn->query("
CREATE TABLE IF NOT EXISTS languages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// Insert default languages if table is empty
$langCount = $conn->query("SELECT COUNT(*) as cnt FROM languages")->fetch_assoc()['cnt'];
if ($langCount == 0) {
    $conn->query("INSERT INTO languages (name) VALUES 
        ('English'), ('Hindi'), ('Malayalam'), ('Telugu'), ('Tamil'), 
        ('Kannada'), ('Bengali'), ('Gujarati'), ('Marathi'), ('Punjabi')
    ");
}

// ============================================================
// SUPPORTING TABLES - Additional functionality
// ============================================================

// ------------------------------------------------------------
// 8. WISHLIST TABLE
// ------------------------------------------------------------
$conn->query("
CREATE TABLE IF NOT EXISTS tablewishlist (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  event_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  viewed_at TIMESTAMP NULL DEFAULT NULL,
  INDEX(user_id), INDEX(event_id),
  UNIQUE KEY unique_wishlist (user_id, event_id),
  FOREIGN KEY (user_id) REFERENCES tableuser(user_id) ON DELETE CASCADE,
  FOREIGN KEY (event_id) REFERENCES tableevent(event_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// ------------------------------------------------------------
// 9. NOTIFICATIONS TABLE
// ------------------------------------------------------------
$conn->query("
CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  type VARCHAR(50) DEFAULT 'info',
  title VARCHAR(255),
  message TEXT,
  is_read TINYINT(1) DEFAULT 0,
  read_at TIMESTAMP NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX(user_id), INDEX(is_read),
  FOREIGN KEY (user_id) REFERENCES tableuser(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// ------------------------------------------------------------
// 10. PAYMENT TABLE
// ------------------------------------------------------------
$conn->query("
CREATE TABLE IF NOT EXISTS tablepayment (
  payment_id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  user_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX(booking_id), INDEX(user_id),
  FOREIGN KEY (booking_id) REFERENCES tablebooking(booking_id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES tableuser(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// ------------------------------------------------------------
// 11. REVIEW TABLE
// ------------------------------------------------------------
$conn->query("
CREATE TABLE IF NOT EXISTS tablereview (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  event_id INT NOT NULL,
  rating INT DEFAULT 0,
  comments TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX(user_id), INDEX(event_id),
  FOREIGN KEY (user_id) REFERENCES tableuser(user_id) ON DELETE CASCADE,
  FOREIGN KEY (event_id) REFERENCES tableevent(event_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// ------------------------------------------------------------
// 12. USER SESSIONS TABLE (for tracking active sessions)
// ------------------------------------------------------------
$conn->query("
CREATE TABLE IF NOT EXISTS user_sessions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  session_id VARCHAR(128) NOT NULL,
  user_agent VARCHAR(250) DEFAULT NULL,
  ip VARCHAR(45) DEFAULT NULL,
  last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX(user_id), INDEX(session_id),
  UNIQUE KEY unique_session (user_id, session_id),
  FOREIGN KEY (user_id) REFERENCES tableuser(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// ============================================================
// COMPATIBILITY CHECKS - Ensure columns exist
// ============================================================

// Ensure price_per_hour exists in auditorium table
$checkCol = $conn->query("SHOW COLUMNS FROM tableauditorium LIKE 'price_per_hour'");
if ($checkCol && $checkCol->num_rows === 0) {
    $conn->query("ALTER TABLE tableauditorium ADD COLUMN price_per_hour DECIMAL(10,2) DEFAULT 0 AFTER capacity");
}

// Ensure otp column exists in user table
$checkCol = $conn->query("SHOW COLUMNS FROM tableuser LIKE 'otp'");
if ($checkCol && $checkCol->num_rows === 0) {
    $conn->query("ALTER TABLE tableuser ADD COLUMN otp VARCHAR(10) DEFAULT NULL AFTER password");
}

// Ensure address column exists in user table
$checkCol = $conn->query("SHOW COLUMNS FROM tableuser LIKE 'address'");
if ($checkCol && $checkCol->num_rows === 0) {
    $conn->query("ALTER TABLE tableuser ADD COLUMN address TEXT DEFAULT NULL AFTER phone");
}

// Add viewed_at column for badge tracking (for existing databases)
$checkCol = $conn->query("SHOW COLUMNS FROM tablebooking LIKE 'viewed_at'");
if ($checkCol && $checkCol->num_rows === 0) {
    $conn->query("ALTER TABLE tablebooking ADD COLUMN viewed_at TIMESTAMP NULL DEFAULT NULL");
}

$checkCol = $conn->query("SHOW COLUMNS FROM auditorium_bookings LIKE 'viewed_at'");
if ($checkCol && $checkCol->num_rows === 0) {
    $conn->query("ALTER TABLE auditorium_bookings ADD COLUMN viewed_at TIMESTAMP NULL DEFAULT NULL");
}

$checkCol = $conn->query("SHOW COLUMNS FROM tablewishlist LIKE 'viewed_at'");
if ($checkCol && $checkCol->num_rows === 0) {
    $conn->query("ALTER TABLE tablewishlist ADD COLUMN viewed_at TIMESTAMP NULL DEFAULT NULL");
}

// Ensure unique constraint on user_sessions (for existing databases)
$tableExists = $conn->query("SHOW TABLES LIKE 'user_sessions'");
if ($tableExists && $tableExists->num_rows > 0) {
    $checkIndex = $conn->query("SHOW INDEX FROM user_sessions WHERE Key_name = 'unique_session'");
    if ($checkIndex && $checkIndex->num_rows === 0) {
        // Remove duplicate sessions first to avoid constraint violation
        $conn->query("DELETE t1 FROM user_sessions t1 INNER JOIN user_sessions t2 WHERE t1.id > t2.id AND t1.user_id = t2.user_id AND t1.session_id = t2.session_id");
        // Add unique constraint
        @$conn->query("ALTER TABLE user_sessions ADD UNIQUE KEY unique_session (user_id, session_id)");
    }
}

// ============================================================
// SESSION INITIALIZATION
// ============================================================
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
?>
