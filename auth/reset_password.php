<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';

$message = "";

if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot_password.php");
    exit();
}

$email = $_SESSION['reset_email'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $passwordPlain = $_POST['password'] ?? '';
    if (strlen($passwordPlain) < 6) {
        $message = "❌ Password must be at least 6 characters.";
    } else {
        $password = password_hash($passwordPlain, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE tableuser SET password=? WHERE email_id=?");
        $stmt->bind_param('ss', $password, $email);
        if ($stmt->execute()) {
            unset($_SESSION['reset_email']);
            $message = "✅ Password reset successfully!";
        } else {
            $message = "❌ Error resetting password.";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Reset Password</title>
  <link rel="stylesheet" href="../public/assets/style.css">
  <style>
    body.auth-page {
      background: #f8fafc;
      display: flex;
      align-items: center;
      justify-content: center;
      height: 100vh;
    }
    .auth-container {
      background: white;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 32px;
      width: 360px;
      text-align: center;
      box-shadow: 0 4px 16px rgba(0,0,0,0.08);
    }
  </style>
</head>
<body class="auth-page">
<div class="auth-container">
  <h2>Reset Password</h2>
  <form method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo ensureCsrfToken(); ?>">
    <input type="password" name="password" placeholder="New Password" required><br>
    <button type="submit">Reset Password</button>
  </form>
  <p style="color:green;"><?php echo $message; ?></p>
</div>
</body>
</html>
