<?php
/**
 * Login Process Handler
 * 
 * Handles user authentication with rate limiting and security features
 */

// Suppress any output that might break JSON response
ob_start();

session_start();

// Set JSON header early
header('Content-Type: application/json');

// Include required files
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';
require_once __DIR__ . '/../shared/Validation.php';
require_once __DIR__ . '/../shared/RateLimiter.php';

// Clear any output buffer
ob_end_clean();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        verifyCsrfOrFail();
        
        // Input validation
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (!Validation::validateEmail($email)) {
            echo json_encode(["status" => "error", "message" => "Invalid email format"]); 
            exit;
        }
        
        if (!Validation::required($password)) {
            echo json_encode(["status" => "error", "message" => "Password is required"]); 
            exit;
        }
        
        // Rate limiting check
        $rateLimiter = new RateLimiter($conn);
        $rateCheck = $rateLimiter->checkLimit($email);
        
        if (!$rateCheck['allowed']) {
            $remainingTime = $rateCheck['resetTime'] - time();
            $minutes = ceil($remainingTime / 60);
            echo json_encode([
                "status" => "error", 
                "message" => "Too many login attempts. Please try again in {$minutes} minute(s)."
            ]); 
            exit;
        }
        
        // Do not trust client-provided role; determine role from DB by email
        $stmt = $conn->prepare("SELECT user_id AS id, user_name AS name, email_id AS email, password, role FROM tableuser WHERE email_id = ? LIMIT 1");
        if (!$stmt) {
            echo json_encode(["status" => "error", "message" => "Database error. Please try again."]); 
            exit;
        }
        
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verify password (bcrypt only - MD5 support removed for security)
            $isValid = password_verify($password, $user['password']);
            
            // If MD5 hash detected, migrate to bcrypt automatically
            if (!$isValid && strlen($user['password']) === 32 && ctype_xdigit($user['password'])) {
                // Legacy MD5 hash detected - verify and migrate
                if (md5($password) === $user['password']) {
                    // Migrate to bcrypt
                    $newHash = password_hash($password, PASSWORD_BCRYPT);
                    $updateStmt = $conn->prepare("UPDATE tableuser SET password = ? WHERE user_id = ?");
                    $updateStmt->bind_param('si', $newHash, $user['id']);
                    $updateStmt->execute();
                    $updateStmt->close();
                    $isValid = true;
                }
            }
            
            if ($isValid) {
                // Regenerate session ID to prevent fixation
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];

                // Track session - check if exists, then UPDATE or INSERT
                $sessionId = session_id();
                $userAgent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250);
                $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
                
                // Try to insert/update session, but don't fail login if it fails
                try {
                    // First, try to update existing session
                    $stmt2 = $conn->prepare("UPDATE user_sessions SET last_activity = CURRENT_TIMESTAMP, user_agent = ?, ip = ? WHERE user_id = ? AND session_id = ?");
                    if ($stmt2) {
                        $stmt2->bind_param('ssis', $userAgent, $ipAddress, $user['id'], $sessionId);
                        $stmt2->execute();
                        $affected = $stmt2->affected_rows;
                        $stmt2->close();
                        
                        // If no rows were updated, insert new session
                        if ($affected === 0) {
                            $stmt3 = $conn->prepare("INSERT INTO user_sessions (user_id, session_id, user_agent, ip, last_activity) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)");
                            if ($stmt3) {
                                $stmt3->bind_param('isss', $user['id'], $sessionId, $userAgent, $ipAddress);
                                $stmt3->execute();
                                $stmt3->close();
                            }
                        }
                    }
                } catch (Exception $sessionError) {
                    // Log session tracking error but don't fail login
                    error_log("Session tracking error: " . $sessionError->getMessage());
                }

                // Clear rate limit on successful login
                $rateLimiter->clearAttempts($email);
                
                $stmt->close();
                echo json_encode(["status" => "success", "role" => $user['role'], "name" => $user['name']]);
                exit;
            } else {
                // Record failed attempt
                $rateLimiter->recordAttempt($email);
                $stmt->close();
                echo json_encode(["status" => "error", "message" => "Invalid email or password."]);
                exit;
            }
        } else {
            // User not found - record failed attempt but don't reveal if email exists
            $rateLimiter->recordAttempt($email);
            $stmt->close();
            echo json_encode(["status" => "error", "message" => "Invalid email or password."]);
            exit;
        }
    } catch (Exception $e) {
        error_log("Login error: " . $e->getMessage());
        error_log("Login error trace: " . $e->getTraceAsString());
        echo json_encode(["status" => "error", "message" => "An error occurred. Please try again."]);
        exit;
    }
}
?>
