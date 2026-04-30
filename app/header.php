<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../shared/helpers.php';

// Update session activity for logged-in users
if (isset($_SESSION['user_id'])) {
    $sid = session_id();
    $stmt = $conn->prepare("UPDATE user_sessions SET last_activity = CURRENT_TIMESTAMP WHERE session_id = ? AND user_id = ?");
    if ($stmt) {
        $stmt->bind_param('si', $sid, $_SESSION['user_id']);
        $stmt->execute();
        $stmt->close();
    }
}

$assetBase = '../public/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>BookMyHub</title>
  <link rel="icon" href="<?php echo $assetBase; ?>assets/logo.png" type="image/png">
  <link rel="stylesheet" href="<?php echo $assetBase; ?>assets/style.css">
</head>
<body>

<!-- Authentication Modal -->
<div id="authModal" class="modal" style="display:none;">
  <div class="modal-content">
    <span class="close" onclick="closeModal('authModal')">&times;</span>

    <div class="tab-buttons">
      <button class="tab-btn active" onclick="showTab(event,'loginTab')">Login</button>
      <button class="tab-btn" onclick="showTab(event,'signupTab')">Sign Up</button>
    </div>

    <div id="loginTab" class="tab active">
      <h2>Login</h2>
      <form id="loginForm">
        <input type="email" name="email" placeholder="Email" required><br><br>
        <input type="password" name="password" placeholder="Password" required><br><br>
        <button type="submit">Login</button>
      </form>
      <p><a href="../auth/forgot_password.php">Forgot Password?</a></p>
    </div>

    <div id="signupTab" class="tab">
      <h2>Sign Up</h2>
      <form id="signupForm">
        <input type="text" name="name" placeholder="Full Name" required><br><br>
        <input type="email" name="email" placeholder="Email" required><br><br>
        <input type="password" name="password" placeholder="Password" required><br><br>
        <button type="submit">Sign Up</button>
      </form>
    </div>
  </div>
</div>

<script>
function openModal(id){ document.getElementById(id).style.display='flex'; }
function closeModal(id){ document.getElementById(id).style.display='none'; }
function showTab(evt,id){
  document.querySelectorAll('.tab').forEach(t=>t.classList.remove('active'));
  document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
  document.getElementById(id).classList.add('active');
  evt.target.classList.add('active');
}

// handle login/signup with fetch
document.getElementById('loginForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  const formData = new FormData(this);
  formData.append('csrf_token', '<?php echo ensureCsrfToken(); ?>');
  
  try {
    const response = await fetch('../auth/login_process.php', {
      method: 'POST',
      body: formData
    });
    
    // Check if response is ok
    if (!response.ok) {
      throw new Error('HTTP error! status: ' + response.status);
    }
    
    // Check if response is JSON
    const contentType = response.headers.get('content-type');
    if (!contentType || !contentType.includes('application/json')) {
      const text = await response.text();
      console.error('Non-JSON response:', text);
      showToast('Server error. Please try again.', 'error');
      return;
    }
    
    const result = await response.json();
    
    if (result.status === 'success') {
      showToast('Login successful!', 'success');
      setTimeout(() => location.reload(), 1000);
    } else {
      showToast(result.message || 'Login failed', 'error');
    }
  } catch (error) {
    console.error('Login error:', error);
    showToast('Network error. Please try again.', 'error');
  }
});

document.getElementById('signupForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  const formData = new FormData(this);
  formData.append('csrf_token', '<?php echo ensureCsrfToken(); ?>');
  
  try {
    const response = await fetch('../auth/signup_process.php', {
      method: 'POST',
      body: formData
    });
    const result = await response.json();
    
    if (result.status === 'success') {
      showToast('Account created successfully!', 'success');
      setTimeout(() => location.reload(), 1000);
    } else {
      showToast(result.message || 'Signup failed', 'error');
    }
  } catch (error) {
    showToast('Network error. Please try again.', 'error');
  }
});
</script>

<div class="sidebar">
  <div class="logo">
    <h2 class="logo-title">BOOKMYHUB</h2>
  </div>

  <a href="../home/index.php"><i class="fa fa-home"></i> Home</a>
  <a href="../movies/movies.php"><i class="fa fa-film"></i> Movies</a>
  <a href="../auditoriums/auditoriums.php"><i class="fa fa-building"></i> Auditoriums</a>

  <?php if (!isset($_SESSION['user_id'])): ?>
    <a href="javascript:void(0)" onclick="openModal('authModal'); return false;">
      <i class="fa fa-sign-in-alt"></i> Login / Sign Up
    </a>
  <?php else: ?>
    <?php if ($_SESSION['role'] === 'admin'): ?>
      <a href="../admin/admin.php"><i class="fa fa-cog"></i> Admin Panel</a>
    <?php endif; ?>
    <a href="../account/account.php"><i class="fa fa-user"></i> Account</a>
    <a href="../auth/logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
  <?php endif; ?>
</div>

<?php if (isset($_SESSION['user_id'])): ?>
<?php
// Fetch counts for badges
$userId = $_SESSION['user_id'];

// Get unread notifications count
$notifCount = 0;
$notifStmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
if ($notifStmt) {
  $notifStmt->bind_param('i', $userId);
  $notifStmt->execute();
  $notifResult = $notifStmt->get_result();
  if ($row = $notifResult->fetch_assoc()) {
    $notifCount = (int)$row['count'];
  }
  $notifStmt->close();
}

// Get unviewed bookings count (new bookings not yet viewed)
$bookingCount = 0;
$bookingStmt = $conn->prepare("
  SELECT (
    (SELECT COUNT(*) FROM tablebooking WHERE user_id = ? AND viewed_at IS NULL) +
    (SELECT COUNT(*) FROM auditorium_bookings WHERE user_id = ? AND viewed_at IS NULL)
  ) as count
");
if ($bookingStmt) {
  $bookingStmt->bind_param('ii', $userId, $userId);
  $bookingStmt->execute();
  $bookingResult = $bookingStmt->get_result();
  if ($row = $bookingResult->fetch_assoc()) {
    $bookingCount = (int)$row['count'];
  }
  $bookingStmt->close();
}

// Get unviewed watchlist count (new items added but not yet viewed)
$watchlistCount = 0;
$watchlistStmt = $conn->prepare("SELECT COUNT(*) as count FROM tablewishlist WHERE user_id = ? AND viewed_at IS NULL");
if ($watchlistStmt) {
  $watchlistStmt->bind_param('i', $userId);
  $watchlistStmt->execute();
  $watchlistResult = $watchlistStmt->get_result();
  if ($row = $watchlistResult->fetch_assoc()) {
    $watchlistCount = (int)$row['count'];
  }
  $watchlistStmt->close();
}
?>
<div class="top-nav">
  <a href="../account/account.php" class="top-nav-btn" title="Profile">
    <img src="<?php echo $assetBase; ?>assets/account.png" alt="Profile" />
  </a>
  <a href="../account/bookings.php" class="top-nav-btn" title="Bookings">
    <img src="<?php echo $assetBase; ?>assets/appointment.png" alt="Bookings" />
    <?php if ($bookingCount > 0): ?>
      <span class="icon-badge"><?php echo $bookingCount > 99 ? '99+' : $bookingCount; ?></span>
    <?php endif; ?>
  </a>
  <a href="../account/notifications.php" class="top-nav-btn" title="Notifications">
    <img src="<?php echo $assetBase; ?>assets/notification.png" alt="Notifications" />
    <?php if ($notifCount > 0): ?>
      <span class="icon-badge"><?php echo $notifCount > 99 ? '99+' : $notifCount; ?></span>
    <?php endif; ?>
  </a>
  <a href="../account/watchlist.php" class="top-nav-btn" title="Watchlist">
    <img src="<?php echo $assetBase; ?>assets/wishlist.png" alt="Watchlist" />
    <?php if ($watchlistCount > 0): ?>
      <span class="icon-badge"><?php echo $watchlistCount > 99 ? '99+' : $watchlistCount; ?></span>
    <?php endif; ?>
  </a>
</div>
<?php endif; ?>

<div class="content">
