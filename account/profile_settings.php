<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';
require_once __DIR__ . '/../shared/breadcrumbs.php';
requireLogin();

// Get current user data
$userId = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT user_name AS name, email_id AS email, phone, address, created_at FROM tableuser WHERE user_id = ?");
$stmt->bind_param('i', $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>
<?php include __DIR__ . '/../app/header.php'; ?>
<?php 
setPageTitle('Profile Settings');
echo renderBreadcrumbs([
  ['title' => 'Account', 'url' => 'account.php'],
  ['title' => 'Profile Settings']
]);
?>

<h1>⚙️ Profile Settings</h1>

<?php if (isset($_SESSION['success_message'])): ?>
  <div style="background: #d1fae5; border: 1px solid #10b981; color: #065f46; padding: 10px; border-radius: 6px; margin-bottom: 20px;">
    <?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
  </div>
<?php endif; ?>

<?php if (isset($_SESSION['error_message'])): ?>
  <div style="background: #fee2e2; border: 1px solid #ef4444; color: #991b1b; padding: 10px; border-radius: 6px; margin-bottom: 20px;">
    <?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
  </div>
<?php endif; ?>

<!-- Profile Header with Avatar -->
<div class="card" style="margin-bottom: 20px; display:flex; align-items:center; gap:16px; padding:18px;">
  <div style="width:72px; height:72px; border-radius:50%; background: linear-gradient(135deg, #dbeafe, #e9d5ff); display:flex; align-items:center; justify-content:center; box-shadow: var(--shadow);">
    <img src="<?php echo $assetBase; ?>assets/account.png" alt="Avatar" style="width:42px; height:42px; object-fit:contain; opacity:.9;">
  </div>
  <div style="flex:1;">
    <div style="font-size:18px; font-weight:700;">Welcome, <?php echo htmlspecialchars($user['name']); ?></div>
    <div style="color: var(--muted); font-size:13px;">Manage your personal info, password and security.</div>
  </div>
  <div style="display:flex; gap:8px; flex-wrap:wrap;">
    <a class="btn" href="bookings.php">My Bookings</a>
    <a class="btn btn-outline" href="../account/watchlist.php">Watchlist</a>
    <a class="btn btn-outline" href="../account/notifications.php">Notifications</a>
  </div>
</div>

<div class="cards-grid">
  <!-- Personal Information -->
  <div class="card">
    <h2>👤 Personal Information</h2>
    <form method="POST" action="update_profile.php">
      <input type="hidden" name="csrf_token" value="<?php echo ensureCsrfToken(); ?>">
      
      <div style="margin-bottom: 15px;">
        <label for="name">Full Name</label>
        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
      </div>
      
      <div style="margin-bottom: 15px;">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
        <small style="color: var(--muted);">This is your login email</small>
      </div>
      
      <div style="margin-bottom: 15px;">
        <label for="phone">Phone Number</label>
        <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="+91 9876543210">
        <small style="color: var(--muted);">Optional - for booking notifications</small>
      </div>
      
      <div style="margin-bottom: 15px;">
        <label for="address">Address</label>
        <textarea id="address" name="address" rows="3" placeholder="Enter your full address" style="width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: 6px; font-family: inherit; resize: vertical;"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
        <small style="color: var(--muted);">Optional - for booking confirmations and ticket delivery</small>
      </div>
      
      <div style="display:flex; gap:10px; align-items:center;">
        <button type="submit" class="btn">Save Changes</button>
        <span style="color: var(--muted); font-size:12px;">Last updated: <?php echo date('M j, Y'); ?></span>
      </div>
    </form>
  </div>

  <!-- Change Password -->
  <div class="card">
    <h2>🔒 Change Password</h2>
    <form method="POST" action="change_password.php">
      <input type="hidden" name="csrf_token" value="<?php echo ensureCsrfToken(); ?>">
      
      <div style="margin-bottom: 15px;">
        <label for="current_password">Current Password</label>
        <input type="password" id="current_password" name="current_password" required>
      </div>
      
      <div style="margin-bottom: 15px;">
        <label for="new_password">New Password</label>
        <input type="password" id="new_password" name="new_password" required minlength="6">
        <small style="color: var(--muted);">Minimum 6 characters</small>
      </div>
      
      <div style="margin-bottom: 15px;">
        <label for="confirm_password">Confirm New Password</label>
        <input type="password" id="confirm_password" name="confirm_password" required>
      </div>
      
      <button type="submit" class="btn">Change Password</button>
    </form>
  </div>

  <!-- Account Information -->
  <div class="card">
    <h2>📊 Account Information</h2>
    <div style="padding: 15px; background: linear-gradient(135deg, #f8fafc, #eef2ff); border-radius: 8px; border: 1px solid var(--border);">
      <div style="margin-bottom: 10px;">
        <strong>Member Since:</strong> <?php echo date('F j, Y', strtotime($user['created_at'])); ?>
      </div>
      <div style="margin-bottom: 10px;">
        <strong>Account Type:</strong> 
        <span style="color: var(--primary); font-weight: 600;">
          <?php echo ucfirst($_SESSION['role']); ?>
        </span>
      </div>
      <div style="margin-bottom: 10px;">
        <strong>User ID:</strong> #<?php echo $userId; ?>
      </div>
    </div>
  </div>

  <!-- Security Options -->
  <div class="card">
    <h2>🛡️ Security</h2>
    <div style="padding: 15px; background: var(--card); border-radius: 8px; border: 1px solid var(--border);">
      <div style="margin-bottom: 15px;">
        <h3 style="margin: 0 0 8px 0; font-size: 16px;">Active Sessions</h3>
        <p style="color: var(--muted); margin: 0 0 10px 0; font-size: 14px;">
          You are currently logged in on this device.
        </p>
        <a href="../auth/logout.php" class="btn btn-outline" style="font-size: 14px;">Logout All Devices</a>
      </div>
      
      <div style="margin-bottom: 15px;">
        <h3 style="margin: 0 0 8px 0; font-size: 16px;">Password Security</h3>
        <p style="color: var(--muted); margin: 0; font-size: 14px;">
          Your password was last updated when you created your account.
        </p>
      </div>
    </div>
  </div>
</div>

<script>
// Password confirmation validation
document.getElementById('confirm_password').addEventListener('input', function() {
  const newPassword = document.getElementById('new_password').value;
  const confirmPassword = this.value;
  
  if (newPassword !== confirmPassword) {
    this.setCustomValidity('Passwords do not match');
  } else {
    this.setCustomValidity('');
  }
});

document.getElementById('new_password').addEventListener('input', function() {
  const confirmPassword = document.getElementById('confirm_password');
  if (confirmPassword.value) {
    confirmPassword.dispatchEvent(new Event('input'));
  }
});
</script>

<?php include __DIR__ . '/../app/footer.php'; ?>
