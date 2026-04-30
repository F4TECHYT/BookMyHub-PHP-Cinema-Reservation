<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);

    // ✅ check if user exists
    $stmt = $conn->prepare("SELECT user_id FROM tableuser WHERE email_id = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        // ✅ generate dummy OTP for testing
        $otp = '123456';
        $_SESSION['reset_email'] = $email;
        $_SESSION['otp'] = $otp;

        // (optional) update DB if you have 'otp' column
        // $conn->query("ALTER TABLE tableuser ADD COLUMN otp VARCHAR(10) NULL");
        // $update = $conn->prepare("UPDATE tableuser SET otp=? WHERE email_id=?");
        // $update->bind_param("ss", $otp, $email);
        // $update->execute();

        header("Location: verify_otp.php");
        exit();
    } else {
        $message = "❌ Email not found!";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Forgot Password</title>
  <link rel="stylesheet" href="../public/assets/style.css">
  <style>
    body.auth-page {
      background: #f8fafc;
      display: flex;
      align-items: center;
      justify-content: center;
      height: 100vh;
      font-family: 'Inter', sans-serif;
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
    input {
      width: 100%;
      margin: 10px 0;
      padding: 10px;
    }
  </style>
</head>
<body class="auth-page">
<div class="auth-container">
  <h2>Forgot Password</h2>
  <form method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo ensureCsrfToken(); ?>">
    <input type="email" name="email" placeholder="Enter your email" required>
    <button type="submit">Send OTP</button>
  </form>
  <p style="color:red;"><?php echo $message; ?></p>
</div>
</body>
</html>
