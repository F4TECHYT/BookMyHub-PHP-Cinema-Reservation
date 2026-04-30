<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    verifyCsrfOrFail();
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        echo json_encode(["status" => "error", "message" => "All fields are required."]); exit;
    }

    $stmt = $conn->prepare("SELECT user_id AS id FROM tableuser WHERE email_id = ? LIMIT 1");
    if (!$stmt) { echo json_encode(["status"=>"error","message"=>"Server error."]); exit; }
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $check = $stmt->get_result();
    if ($check && $check->num_rows > 0) {
        echo json_encode(["status" => "error", "message" => "Email already registered"]);
        exit();
    }

    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $sql = "INSERT INTO tableuser (user_name, email_id, password, role) VALUES (?, ?, ?, 'user')";
    $stmt = $conn->prepare($sql);
    if (!$stmt) { echo json_encode(["status"=>"error","message"=>"Server error creating user."]); exit; }
    $stmt->bind_param('sss', $name, $email, $hashed);
    $ok = $stmt->execute();
    $stmt->close();
    if (!empty($ok)) {
        // Auto-login new user
        $newUserId = $conn->insert_id;
        $role = 'user';
        session_regenerate_id(true);
        $_SESSION['user_id'] = $newUserId;
        $_SESSION['role'] = $role;

        // Track session - use INSERT ... ON DUPLICATE KEY UPDATE to handle existing sessions
        $sid = session_id();
        $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250);
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $stmt2 = $conn->prepare("INSERT INTO user_sessions (user_id, session_id, user_agent, ip, last_activity) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP) ON DUPLICATE KEY UPDATE last_activity = CURRENT_TIMESTAMP, user_agent = VALUES(user_agent), ip = VALUES(ip)");
        if ($stmt2) { $stmt2->bind_param('isss', $newUserId, $sid, $ua, $ip); $stmt2->execute(); $stmt2->close(); }

        echo json_encode(["status" => "success", "message" => "Account created and logged in.", "role" => $role]);
    } else {
        echo json_encode(["status" => "error", "message" => $conn->error]);
    }
}
?>
