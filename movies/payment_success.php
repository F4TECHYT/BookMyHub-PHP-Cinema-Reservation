<?php
session_start();
require_once __DIR__ . '/../app/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../home/index.php?auth=login');
    exit;
}

$booking_type = $_GET['type'] ?? '';
$booking_id = $_GET['id'] ?? '';
$amount = $_GET['amount'] ?? 0;

if (!in_array($booking_type, ['movie', 'auditorium']) || empty($booking_id) || $amount <= 0) {
    die("Invalid booking details.");
}
?>
<?php include __DIR__ . '/../app/header.php'; ?>

<style>
  .success-container {
    max-width: 600px;
    margin: 60px auto;
    text-align: center;
    padding: 40px;
    background: var(--card);
    border-radius: 20px;
    border: 1px solid var(--border);
    box-shadow: var(--shadow);
  }
  
  .success-icon {
    font-size: 80px;
    color: var(--success);
    margin-bottom: 20px;
    animation: bounce 0.6s ease-in-out;
  }
  
  @keyframes bounce {
    0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
    40% { transform: translateY(-10px); }
    60% { transform: translateY(-5px); }
  }
  
  .success-title {
    font-size: 32px;
    font-weight: 700;
    color: var(--text);
    margin-bottom: 16px;
  }
  
  .success-message {
    color: var(--muted);
    font-size: 18px;
    margin-bottom: 32px;
    line-height: 1.6;
  }
  
  .booking-details {
    background: rgba(220,38,38,0.1);
    border: 1px solid rgba(220,38,38,0.2);
    border-radius: 12px;
    padding: 24px;
    margin: 24px 0;
    text-align: left;
  }
  
  .detail-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 12px;
    padding-bottom: 12px;
    border-bottom: 1px solid rgba(220,38,38,0.1);
  }
  
  .detail-row:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
    font-weight: 700;
    font-size: 18px;
  }
  
  .detail-label {
    color: var(--muted);
  }
  
  .detail-value {
    color: var(--text);
    font-weight: 600;
  }
  
  .action-buttons {
    display: flex;
    gap: 16px;
    justify-content: center;
    flex-wrap: wrap;
    margin-top: 32px;
  }
  
  .btn-large {
    padding: 16px 32px;
    font-size: 16px;
    font-weight: 600;
  }
</style>

<div class="success-container">
  <div class="success-icon">✅</div>
  
  <h1 class="success-title">Payment Successful!</h1>
  <div class="success-message" style="margin-top:8px;">
    ✅ This is a demo. Payment was simulated and your ticket has been booked.
  </div>
  
  <p class="success-message">
    Your <?php echo ucfirst($booking_type); ?> booking has been confirmed and payment processed successfully.
  </p>
  
  <div class="booking-details">
    <div class="detail-row">
      <span class="detail-label">Booking Type:</span>
      <span class="detail-value"><?php echo ucfirst($booking_type); ?> Booking</span>
    </div>
    <div class="detail-row">
      <span class="detail-label">Booking ID:</span>
      <span class="detail-value">#<?php echo htmlspecialchars($booking_id); ?></span>
    </div>
    <div class="detail-row">
      <span class="detail-label">Amount Paid:</span>
      <span class="detail-value">₹<?php echo number_format($amount); ?></span>
    </div>
    <div class="detail-row">
      <span class="detail-label">Payment Status:</span>
      <span class="detail-value" style="color: var(--success);">✅ Confirmed</span>
    </div>
    <div class="detail-row">
      <span class="detail-label">Booking Date:</span>
      <span class="detail-value"><?php echo date('M j, Y \a\t g:i A'); ?></span>
    </div>
  </div>
  
  <div class="action-buttons">
    <a href="../account/bookings.php" class="btn btn-large">
      <i class="fa fa-ticket"></i> View My Bookings
    </a>
    <a href="../home/index.php" class="btn btn-outline btn-large">
      <i class="fa fa-home"></i> Back to Home
    </a>
  </div>
  
  <div style="margin-top: 32px; padding: 16px; background: rgba(220,38,38,0.05); border-radius: 8px; border: 1px solid rgba(220,38,38,0.1);">
    <p style="color: var(--muted); font-size: 14px; margin: 0;">
      <i class="fa fa-info-circle"></i>
      A confirmation email has been sent to your registered email address. 
      Please keep this booking reference for your records.
    </p>
  </div>
</div>

<script>
// Auto-redirect to bookings after 10 seconds
setTimeout(() => {
  if (confirm('Would you like to view your bookings now?')) {
    window.location.href = '../account/bookings.php';
  }
}, 10000);
</script>

<?php include __DIR__ . '/../app/footer.php'; ?>
