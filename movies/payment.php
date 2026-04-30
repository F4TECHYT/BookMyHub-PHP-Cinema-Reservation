<?php
session_start();
require_once __DIR__ . '/../app/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../home/index.php?auth=login');
    exit;
}

// Get booking details from URL parameters
$booking_type = $_GET['type'] ?? ''; // 'movie' or 'auditorium'
$booking_id = $_GET['id'] ?? '';
$amount = $_GET['amount'] ?? 0;
$description = $_GET['description'] ?? '';

if (!in_array($booking_type, ['movie', 'auditorium']) || empty($booking_id) || $amount <= 0) {
    die("Invalid booking details.");
}

$user_id = $_SESSION['user_id'];
?>
<?php include __DIR__ . '/../app/header.php'; ?>

<style>
  .payment-container {
    max-width: 600px;
    margin: 40px auto;
    padding: 30px;
    background: var(--card);
    border-radius: 16px;
    border: 1px solid var(--border);
    box-shadow: var(--shadow);
  }
  
  .payment-header {
    text-align: center;
    margin-bottom: 30px;
  }
  
  .payment-header h1 {
    color: var(--text);
    margin-bottom: 10px;
  }
  
  .payment-amount {
    background: var(--primary);
    color: white;
    padding: 20px;
    border-radius: 12px;
    text-align: center;
    margin: 20px 0;
  }
  
  .payment-amount .amount {
    font-size: 2.5em;
    font-weight: bold;
    margin-bottom: 5px;
  }
  
  .payment-amount .currency {
    font-size: 1.2em;
    opacity: 0.9;
  }
  
  .payment-methods {
    margin: 30px 0;
  }
  
  .payment-method {
    display: flex;
    align-items: center;
    padding: 15px;
    margin: 10px 0;
    border: 2px solid var(--border);
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.3s ease;
  }
  
  .payment-method:hover {
    border-color: var(--primary);
    background: rgba(59, 130, 246, 0.05);
  }
  
  .payment-method.selected {
    border-color: var(--primary);
    background: rgba(59, 130, 246, 0.1);
  }
  
  .payment-method input[type="radio"] {
    margin-right: 15px;
    transform: scale(1.2);
  }
  
  .payment-method .method-info {
    flex: 1;
  }
  
  .payment-method .method-name {
    font-weight: 600;
    color: var(--text);
    margin-bottom: 5px;
  }
  
  .payment-method .method-desc {
    color: var(--muted);
    font-size: 0.9em;
  }
  
  .payment-method .method-icon {
    font-size: 1.5em;
    margin-right: 15px;
  }
  
  .payment-form {
    margin-top: 30px;
  }
  
  .form-group {
    margin-bottom: 20px;
  }
  
  .form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: var(--text);
  }
  
  .form-group input {
    width: 100%;
    padding: 12px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: var(--card);
    color: var(--text);
    font-size: 16px;
  }
  
  .form-group input:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
  }
  
  .payment-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
  }
  
  .btn {
    flex: 1;
    padding: 15px;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
  }
  
  .btn-primary {
    background: var(--primary);
    color: white;
  }
  
  .btn-primary:hover {
    background: #2563eb;
    transform: translateY(-2px);
  }
  
  .btn-secondary {
    background: var(--muted);
    color: var(--text);
  }
  
  .btn-secondary:hover {
    background: #6b7280;
  }
  
  .demo-notice {
    background: #fef3c7;
    border: 1px solid #f59e0b;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 20px;
    text-align: center;
  }
  
  .demo-notice .icon {
    font-size: 1.5em;
    margin-bottom: 10px;
  }
  
  .hidden {
    display: none;
  }
</style>

<div class="payment-container">
  <div class="payment-header">
    <h1>💳 Demo Payment</h1>
    <p>Complete your <?php echo ucfirst($booking_type); ?> booking</p>
  </div>
  
  <div class="demo-notice">
    <div class="icon">⚠️</div>
    <strong>Demo Payment</strong><br>
    This is a demonstration. No real payment will be processed.
  </div>
  
  <div class="payment-amount">
    <div class="amount">₹<?php echo number_format($amount); ?></div>
    <div class="currency">Total Amount</div>
  </div>
  
  <div class="payment-methods">
    <h3>Choose Payment Method</h3>
    
    <div class="payment-method" onclick="selectMethod('card')">
      <input type="radio" name="payment_method" value="card" id="card">
      <div class="method-icon">💳</div>
      <div class="method-info">
        <div class="method-name">Credit/Debit Card</div>
        <div class="method-desc">Visa, Mastercard, RuPay</div>
      </div>
    </div>
    
    <div class="payment-method" onclick="selectMethod('upi')">
      <input type="radio" name="payment_method" value="upi" id="upi">
      <div class="method-icon">📱</div>
      <div class="method-info">
        <div class="method-name">UPI Payment</div>
        <div class="method-desc">Google Pay, PhonePe, Paytm</div>
      </div>
    </div>
    
    <div class="payment-method" onclick="selectMethod('netbanking')">
      <input type="radio" name="payment_method" value="netbanking" id="netbanking">
      <div class="method-icon">🏦</div>
      <div class="method-info">
        <div class="method-name">Net Banking</div>
        <div class="method-desc">All major banks</div>
      </div>
    </div>
  </div>
  
  <div class="payment-form hidden" id="cardForm">
    <h3>Card Details</h3>
    <div class="form-group">
      <label for="cardNumber">Card Number</label>
      <input type="text" id="cardNumber" placeholder="1234 5678 9012 3456" maxlength="19">
    </div>
    <div style="display: flex; gap: 15px;">
      <div class="form-group" style="flex: 1;">
        <label for="expiryDate">Expiry Date</label>
        <input type="text" id="expiryDate" placeholder="MM/YY" maxlength="5">
      </div>
      <div class="form-group" style="flex: 1;">
        <label for="cvv">CVV</label>
        <input type="text" id="cvv" placeholder="123" maxlength="3">
      </div>
    </div>
    <div class="form-group">
      <label for="cardName">Cardholder Name</label>
      <input type="text" id="cardName" placeholder="John Doe">
    </div>
  </div>
  
  <div class="payment-form hidden" id="upiForm">
    <h3>UPI Details</h3>
    <div class="form-group">
      <label for="upiId">UPI ID</label>
      <input type="text" id="upiId" placeholder="yourname@paytm">
    </div>
    <div class="form-group">
      <label for="upiApp">UPI App</label>
      <select id="upiApp" style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--card); color: var(--text);">
        <option value="gpay">Google Pay</option>
        <option value="phonepe">PhonePe</option>
        <option value="paytm">Paytm</option>
        <option value="other">Other</option>
      </select>
    </div>
  </div>
  
  <div class="payment-form hidden" id="netbankingForm">
    <h3>Bank Details</h3>
    <div class="form-group">
      <label for="bankName">Select Bank</label>
      <select id="bankName" style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--card); color: var(--text);">
        <option value="sbi">State Bank of India</option>
        <option value="hdfc">HDFC Bank</option>
        <option value="icici">ICICI Bank</option>
        <option value="axis">Axis Bank</option>
        <option value="kotak">Kotak Mahindra Bank</option>
        <option value="pnb">Punjab National Bank</option>
      </select>
    </div>
    <div class="form-group">
      <label for="netbankingId">Net Banking ID</label>
      <input type="text" id="netbankingId" placeholder="Your Net Banking ID">
    </div>
  </div>
  
  <div class="payment-actions">
    <button class="btn btn-secondary" onclick="goBack()">Cancel</button>
    <button class="btn btn-primary" onclick="processPayment()">Pay ₹<?php echo number_format($amount); ?></button>
  </div>
</div>

<script>
let selectedMethod = '';

function selectMethod(method) {
  selectedMethod = method;
  
  // Update radio button
  document.querySelector(`input[value="${method}"]`).checked = true;
  
  // Update visual selection
  document.querySelectorAll('.payment-method').forEach(el => {
    el.classList.remove('selected');
  });
  event.currentTarget.classList.add('selected');
  
  // Show/hide forms
  document.querySelectorAll('.payment-form').forEach(form => {
    form.classList.add('hidden');
  });
  
  if (method === 'card') {
    document.getElementById('cardForm').classList.remove('hidden');
  } else if (method === 'upi') {
    document.getElementById('upiForm').classList.remove('hidden');
  } else if (method === 'netbanking') {
    document.getElementById('netbankingForm').classList.remove('hidden');
  }
}

function processPayment() {
  if (!selectedMethod) {
    alert('Please select a payment method.');
    return;
  }
  
  // Simulate payment processing
  const payButton = document.querySelector('.btn-primary');
  const originalText = payButton.textContent;
  payButton.textContent = 'Processing...';
  payButton.disabled = true;
  
  setTimeout(() => {
    // Demo success: Always show success and mark as booked
    alert('✅ Payment successful! Ticket has been booked.');
    window.location.href = 'payment_success.php?type=<?php echo $booking_type; ?>&id=<?php echo $booking_id; ?>&amount=<?php echo (int)$amount; ?>';
  }, 1200);
}

function goBack() {
  if (confirm('Are you sure you want to cancel the payment?')) {
    window.history.back();
  }
}

// Auto-format card number
document.getElementById('cardNumber').addEventListener('input', function(e) {
  let value = e.target.value.replace(/\s/g, '').replace(/[^0-9]/gi, '');
  let formattedValue = value.match(/.{1,4}/g)?.join(' ') || value;
  e.target.value = formattedValue;
});

// Auto-format expiry date
document.getElementById('expiryDate').addEventListener('input', function(e) {
  let value = e.target.value.replace(/\D/g, '');
  if (value.length >= 2) {
    value = value.substring(0, 2) + '/' + value.substring(2, 4);
  }
  e.target.value = value;
});

// Auto-select first payment method
document.addEventListener('DOMContentLoaded', function() {
  const firstMethod = document.querySelector('.payment-method');
  if (firstMethod) {
    firstMethod.click();
  }
});
</script>

<?php include __DIR__ . '/../app/footer.php'; ?>
