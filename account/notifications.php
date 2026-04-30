<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';
require_once __DIR__ . '/../shared/breadcrumbs.php';
requireLogin();

// JSON feed for homepage
if (isset($_GET['action']) && $_GET['action'] === 'json') {
    header('Content-Type: application/json');
    $userId = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT id, type, title, message, created_at, read_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    $items = [];
    while ($row = $res->fetch_assoc()) { $items[] = $row; }
    $stmt->close();
    echo json_encode($items);
    exit;
}

// Handle mark as read action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_read') {
    verifyCsrfOrFail();
    $userId = $_SESSION['user_id'];
    $stmt = $conn->prepare("UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->close();
    $_SESSION['success_message'] = "All notifications marked as read.";
    header("Location: notifications.php");
    exit;
}

// Handle AJAX mark all as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'read') {
    header('Content-Type: application/json');
    $userId = $_SESSION['user_id'];
    $stmt = $conn->prepare("UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->close();
    echo json_encode(["status" => "success"]);
    exit;
}

// Auto-mark all notifications as read when viewing this page
$userId = $_SESSION['user_id'];
$autoReadStmt = $conn->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = ? AND is_read = 0");
if ($autoReadStmt) {
    $autoReadStmt->bind_param('i', $userId);
    $autoReadStmt->execute();
    $autoReadStmt->close();
}

// Get user's notifications
$stmt = $conn->prepare("SELECT id, type, title, message, created_at, read_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
$stmt->bind_param('i', $userId);
$stmt->execute();
$notifications = $stmt->get_result();
$stmt->close();
?>
<?php include __DIR__ . '/../app/header.php'; ?>
<?php 
setPageTitle('Notifications');
echo renderBreadcrumbs([
  ['title' => 'Account', 'url' => 'account.php'],
  ['title' => 'Notifications']
]);
?>

<h1>🔔 Notifications</h1>

<?php if (isset($_SESSION['success_message'])): ?>
  <div style="background: #d1fae5; border: 1px solid #10b981; color: #065f46; padding: 10px; border-radius: 6px; margin-bottom: 20px;">
    <?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
  </div>
<?php endif; ?>

<div class="card">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <h2 style="margin: 0;">Recent Notifications</h2>
    <form method="POST" style="display: inline;">
      <input type="hidden" name="csrf_token" value="<?php echo ensureCsrfToken(); ?>">
      <input type="hidden" name="action" value="mark_read">
      <button type="submit" class="btn btn-outline">Mark All as Read</button>
    </form>
  </div>
  
  <?php if ($notifications->num_rows > 0): ?>
    <div style="display: flex; flex-direction: column; gap: 12px;">
      <?php while ($notification = $notifications->fetch_assoc()): ?>
        <div style="padding: 15px; border: 1px solid var(--border); border-radius: 8px; background: <?php echo $notification['read_at'] ? 'var(--card)' : '#f0f9ff'; ?>; border-left: 4px solid <?php echo $notification['read_at'] ? 'var(--border)' : 'var(--primary)'; ?>;">
          <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div style="flex: 1;">
              <h3 style="margin: 0 0 5px 0; font-size: 16px; color: var(--text);">
                <?php echo htmlspecialchars($notification['title']); ?>
                <?php if (!$notification['read_at']): ?>
                  <span style="background: var(--primary); color: white; font-size: 10px; padding: 2px 6px; border-radius: 10px; margin-left: 8px;">NEW</span>
                <?php endif; ?>
              </h3>
              <p style="margin: 0 0 8px 0; color: var(--muted); font-size: 14px;">
                <?php echo htmlspecialchars($notification['message']); ?>
              </p>
              <div style="font-size: 12px; color: var(--muted);">
                <?php echo date('M j, Y \a\t g:i A', strtotime($notification['created_at'])); ?>
              </div>
            </div>
          </div>
        </div>
      <?php endwhile; ?>
    </div>
  <?php else: ?>
    <div style="text-align: center; padding: 40px; color: var(--muted);">
      <i class="fa fa-bell" style="font-size: 48px; margin-bottom: 16px; opacity: 0.3;"></i>
      <p>No notifications yet.</p>
      <p style="font-size: 14px;">You'll receive notifications about your bookings and account updates here.</p>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../app/footer.php'; ?>

