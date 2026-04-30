-- ============================================================
-- BookMyHub Database Setup Script
-- ============================================================
-- This script creates the complete database schema for BookMyHub
-- Execute this file to set up the database from scratch
-- ============================================================

-- Create Database
CREATE DATABASE IF NOT EXISTS `bookmyhub` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `bookmyhub`;

-- ============================================================
-- CORE TABLES
-- ============================================================

-- ------------------------------------------------------------
-- 1. USERS TABLE
-- Stores user account information
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tableuser` (
  `user_id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_name` VARCHAR(100) NOT NULL,
  `email_id` VARCHAR(100) NOT NULL UNIQUE,
  `phone` VARCHAR(20) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `otp` VARCHAR(10) DEFAULT NULL,
  `role` ENUM('user','admin') DEFAULT 'user',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_email` (`email_id`),
  INDEX `idx_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. MOVIES/EVENTS TABLE
-- Stores movies and events information
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tableevent` (
  `event_id` INT AUTO_INCREMENT PRIMARY KEY,
  `event_name` VARCHAR(255) NOT NULL,
  `category` VARCHAR(100) DEFAULT NULL,
  `event_image` VARCHAR(255) DEFAULT NULL,
  `price` DECIMAL(10,2) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. MOVIE SHOWS TABLE
-- Stores showtimes for movies/events
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `movie_shows` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `event_id` INT NOT NULL,
  `show_date` DATE NOT NULL,
  `show_time` TIME NOT NULL,
  `available_seats` INT DEFAULT 100,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_event_id` (`event_id`),
  INDEX `idx_show_date` (`show_date`),
  FOREIGN KEY (`event_id`) REFERENCES `tableevent`(`event_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. MOVIE BOOKINGS TABLE
-- Stores movie ticket bookings
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tablebooking` (
  `booking_id` INT AUTO_INCREMENT PRIMARY KEY,
  `event_id` INT NOT NULL,
  `show_id` INT DEFAULT NULL,
  `user_id` INT NOT NULL,
  `seat_number` VARCHAR(10) NOT NULL,
  `amount` DECIMAL(10,2) DEFAULT 0,
  `booked_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `comments` TEXT NULL,
  `status` ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  `viewed_at` TIMESTAMP NULL DEFAULT NULL,
  INDEX `idx_event_id` (`event_id`),
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_show_id` (`show_id`),
  INDEX `idx_status` (`status`),
  FOREIGN KEY (`event_id`) REFERENCES `tableevent`(`event_id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `tableuser`(`user_id`) ON DELETE CASCADE,
  FOREIGN KEY (`show_id`) REFERENCES `movie_shows`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. AUDITORIUM TABLE
-- Stores auditorium/hall information
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tableauditorium` (
  `auditorium_id` INT AUTO_INCREMENT PRIMARY KEY,
  `auditorium_name` VARCHAR(150) NOT NULL,
  `location` VARCHAR(150) NOT NULL,
  `capacity` INT NOT NULL DEFAULT 100,
  `price_per_hour` DECIMAL(10,2) DEFAULT 0,
  `image` VARCHAR(255) DEFAULT 'default.jpg',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_location` (`location`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. AUDITORIUM GALLERY TABLE
-- Stores gallery images for auditoriums
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `auditorium_gallery` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `auditorium_id` INT NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_auditorium_id` (`auditorium_id`),
  FOREIGN KEY (`auditorium_id`) REFERENCES `tableauditorium`(`auditorium_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. AUDITORIUM BOOKINGS TABLE
-- Stores auditorium/hall bookings
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `auditorium_bookings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `hall_id` VARCHAR(64) NOT NULL,
  `hall_name` VARCHAR(128) NOT NULL,
  `booking_date` DATE NOT NULL,
  `price` INT NOT NULL DEFAULT 0,
  `status` ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `viewed_at` TIMESTAMP NULL DEFAULT NULL,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_booking_date` (`booking_date`),
  INDEX `idx_status` (`status`),
  FOREIGN KEY (`user_id`) REFERENCES `tableuser`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 8. LANGUAGES TABLE
-- Stores available languages for movies
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `languages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 9. WISHLIST TABLE
-- Stores user wishlists for movies/events
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tablewishlist` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `event_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `viewed_at` TIMESTAMP NULL DEFAULT NULL,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_event_id` (`event_id`),
  UNIQUE KEY `unique_wishlist` (`user_id`, `event_id`),
  FOREIGN KEY (`user_id`) REFERENCES `tableuser`(`user_id`) ON DELETE CASCADE,
  FOREIGN KEY (`event_id`) REFERENCES `tableevent`(`event_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 10. NOTIFICATIONS TABLE
-- Stores user notifications
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `type` VARCHAR(50) DEFAULT 'info',
  `title` VARCHAR(255),
  `message` TEXT,
  `is_read` TINYINT(1) DEFAULT 0,
  `read_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_is_read` (`is_read`),
  FOREIGN KEY (`user_id`) REFERENCES `tableuser`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 11. PAYMENT TABLE
-- Stores payment information for bookings
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tablepayment` (
  `payment_id` INT AUTO_INCREMENT PRIMARY KEY,
  `booking_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_booking_id` (`booking_id`),
  INDEX `idx_user_id` (`user_id`),
  FOREIGN KEY (`booking_id`) REFERENCES `tablebooking`(`booking_id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `tableuser`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 12. REVIEW TABLE
-- Stores user reviews for movies/events
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tablereview` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `event_id` INT NOT NULL,
  `rating` INT DEFAULT 0,
  `comments` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_event_id` (`event_id`),
  FOREIGN KEY (`user_id`) REFERENCES `tableuser`(`user_id`) ON DELETE CASCADE,
  FOREIGN KEY (`event_id`) REFERENCES `tableevent`(`event_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 13. USER SESSIONS TABLE
-- Tracks active user sessions for security
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `user_sessions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `session_id` VARCHAR(128) NOT NULL,
  `user_agent` VARCHAR(250) DEFAULT NULL,
  `ip` VARCHAR(45) DEFAULT NULL,
  `last_activity` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_session_id` (`session_id`),
  FOREIGN KEY (`user_id`) REFERENCES `tableuser`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DEFAULT DATA
-- ============================================================

-- Insert default languages
INSERT INTO `languages` (`name`) VALUES 
  ('English'),
  ('Hindi'),
  ('Malayalam'),
  ('Telugu'),
  ('Tamil'),
  ('Kannada'),
  ('Bengali'),
  ('Gujarati'),
  ('Marathi'),
  ('Punjabi')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Insert default admin user (password: admin123)
-- Note: Change this password immediately after setup
INSERT INTO `tableuser` (`user_name`, `email_id`, `password`, `role`) VALUES 
  ('Admin', 'admin@bookmyhub.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin')
ON DUPLICATE KEY UPDATE `user_name` = VALUES(`user_name`);

-- ============================================================
-- SETUP COMPLETE
-- ============================================================
-- Database setup completed successfully!
-- 
-- Default Admin Credentials:
-- Email: admin@bookmyhub.com
-- Password: admin123
-- 
-- IMPORTANT: Change the admin password immediately after first login!
-- ============================================================

