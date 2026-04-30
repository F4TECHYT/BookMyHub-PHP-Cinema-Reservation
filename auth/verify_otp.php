<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';

$message = "";

if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot_password.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $otp = trim($_POST['otp']);
    if (isset($_SESSION['otp']) && $otp === $_SESSION['otp']) {
        // ✅ Clear OTP after verification
        unset($_SESSION['otp']);
        header("Location: reset_password.php");
        exit();
    } else {
        $message = "❌ Invalid OTP!";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Verify OTP</title>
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
  <h2>Verify OTP</h2>
  <form method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo ensureCsrfToken(); ?>">
    <input type="text" name="otp" placeholder="Enter OTP (Hint: 123456)" required><br>
    <button type="submit">Verify</button>
  </form>
  <p style="color:red;"><?php echo $message; ?></p>
</div>
</body>
</html>
