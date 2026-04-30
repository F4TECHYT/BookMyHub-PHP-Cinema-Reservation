<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';
requireLogin();

$auditorium_id = intval($_GET['id'] ?? 0);

if ($auditorium_id <= 0) {
    die("Invalid auditorium.");
}

// Check if user has phone and address
$userId = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT phone, address FROM tableuser WHERE user_id = ?");
$stmt->bind_param('i', $userId);
$stmt->execute();
$userInfo = $stmt->get_result()->fetch_assoc();
$stmt->close();

$hasPhone = !empty($userInfo['phone']);
$hasAddress = !empty($userInfo['address']);

// Fetch auditorium details
$stmt = $conn->prepare("SELECT * FROM tableauditorium WHERE auditorium_id = ?");
$stmt->bind_param('i', $auditorium_id);
$stmt->execute();
$result = $stmt->get_result();
$auditorium = $result->fetch_assoc();
$stmt->close();

if (!$auditorium) {
    die("Auditorium not found.");
}

$price_per_hour = floatval($auditorium['price_per_hour']);
?>
<?php include __DIR__ . '/../app/header.php'; ?>

<style>
.booking-container {
    max-width: 800px;
    margin: 0 auto;
}
.auditorium-info {
    background: var(--card);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid var(--border);
    margin-bottom: 24px;
}
.auditorium-image-large {
    width: 100%;
    height: 300px;
    object-fit: cover;
    border-radius: 8px;
    margin-bottom: 16px;
}
.booking-form {
    background: var(--card);
    padding: 24px;
    border-radius: 12px;
    border: 1px solid var(--border);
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
.form-group input, .form-group select {
    width: 100%;
    padding: 12px;
    border: 1px solid var(--border);
    border-radius: 6px;
    font-size: 14px;
}
.price-summary {
    background: #eff6ff;
    padding: 16px;
    border-radius: 8px;
    margin: 20px 0;
    border: 1px solid var(--brand);
}
.price-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
}
.total-price {
    font-size: 24px;
    font-weight: 700;
    color: var(--brand);
}
</style>

<div class="booking-container">
    <h1>🏛️ Book Auditorium</h1>
    
    <?php if (!$hasPhone || !$hasAddress): ?>
    <div style="background: #fef3c7; border: 2px solid #f59e0b; color: #92400e; padding: 16px; border-radius: 8px; margin-bottom: 20px;">
        <div style="display: flex; align-items: start; gap: 12px;">
            <span style="font-size: 24px;">⚠️</span>
            <div style="flex: 1;">
                <h3 style="margin: 0 0 8px 0; font-size: 16px; font-weight: 700;">Profile Incomplete</h3>
                <p style="margin: 0 0 12px 0;">
                    To book an auditorium, please complete your profile with:
                    <?php
                    $missing = [];
                    if (!$hasPhone) $missing[] = '<strong>Phone Number</strong>';
                    if (!$hasAddress) $missing[] = '<strong>Address</strong>';
                    echo implode(' and ', $missing);
                    ?>
                </p>
                <a href="../account/profile_settings.php" class="btn" style="display: inline-block; background: #f59e0b; color: white; padding: 8px 16px; font-size: 14px;">
                    Complete Profile Now →
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="auditorium-info">
        <?php if (!empty($auditorium['image']) && $auditorium['image'] != 'default.jpg'): ?>
            <img src="../public/<?php echo htmlspecialchars($auditorium['image']); ?>" 
                 alt="<?php echo htmlspecialchars($auditorium['auditorium_name']); ?>" 
                 class="auditorium-image-large">
        <?php endif; ?>
        
        <h2><?php echo htmlspecialchars($auditorium['auditorium_name']); ?></h2>
        <p><strong>📍 Location:</strong> <?php echo htmlspecialchars($auditorium['location']); ?></p>
        <p><strong>👥 Capacity:</strong> <?php echo htmlspecialchars($auditorium['capacity']); ?> seats</p>
        <p><strong>💰 Price:</strong> ₹<?php echo number_format($price_per_hour, 2); ?> per hour</p>
    </div>
    
    <div class="booking-form">
        <h3 style="margin-top: 0;">Booking Details</h3>
        
        <form id="bookingForm">
            <div class="form-group">
                <label for="booking_date">Select Date *</label>
                <input type="date" id="booking_date" name="booking_date" required 
                       min="<?php echo date('Y-m-d'); ?>">
            </div>
            
            <div class="form-group">
                <label for="hours">Number of Hours *</label>
                <select id="hours" name="hours" required onchange="calculatePrice()">
                    <option value="">Select hours</option>
                    <option value="2">2 hours</option>
                    <option value="3">3 hours</option>
                    <option value="4">4 hours</option>
                    <option value="5">5 hours</option>
                    <option value="6">6 hours</option>
                    <option value="8">8 hours (Full day)</option>
                    <option value="12">12 hours</option>
                    <option value="24">24 hours (Full day + night)</option>
                </select>
            </div>
            
            <div class="price-summary">
                <h4 style="margin-top: 0;">Price Summary</h4>
                <div class="price-row">
                    <span>Price per hour:</span>
                    <span>₹<?php echo number_format($price_per_hour, 2); ?></span>
                </div>
                <div class="price-row">
                    <span>Hours selected:</span>
                    <span id="hours_display">0</span>
                </div>
                <hr style="margin: 12px 0; border: none; border-top: 1px solid var(--border);">
                <div class="price-row">
                    <span style="font-weight: 700;">Total Price:</span>
                    <span class="total-price" id="total_price">₹0</span>
                </div>
            </div>
            
            <button type="submit" class="btn" style="width: 100%; padding: 14px; font-size: 16px;">
                Confirm Booking
            </button>
        </form>
    </div>
</div>

<script>
const pricePerHour = <?php echo $price_per_hour; ?>;
const auditoriumId = <?php echo $auditorium_id; ?>;
const auditoriumName = <?php echo json_encode($auditorium['auditorium_name']); ?>;
const hasPhone = <?php echo $hasPhone ? 'true' : 'false'; ?>;
const hasAddress = <?php echo $hasAddress ? 'true' : 'false'; ?>;

function calculatePrice() {
    const hours = parseInt(document.getElementById('hours').value) || 0;
    const total = hours * pricePerHour;
    
    document.getElementById('hours_display').textContent = hours + ' hours';
    document.getElementById('total_price').textContent = '₹' + total.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

document.getElementById('bookingForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    // Check if user has phone and address
    if (!hasPhone || !hasAddress) {
        let missingFields = [];
        if (!hasPhone) missingFields.push('phone number');
        if (!hasAddress) missingFields.push('address');
        
        alert('⚠️ Profile Incomplete!\n\nPlease add your ' + missingFields.join(' and ') + ' to your profile before booking.\n\nYou will be redirected to the Profile Settings page.');
        window.location.href = '../account/profile_settings.php';
        return;
    }
    
    const date = document.getElementById('booking_date').value;
    const hours = parseInt(document.getElementById('hours').value) || 0;
    
    if (!date || hours === 0) {
        alert('Please fill all required fields.');
        return;
    }
    
    const price = hours * pricePerHour;
    
    try {
        const response = await fetch('auditorium_book.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                hall_id: auditoriumId.toString(),
                hall_name: auditoriumName,
                date: date,
                hours: hours,
                price: Math.round(price)
            })
        });
        
        const data = await response.json();
        
        if (data.status === 'success') {
            if (data.redirect) {
                window.location.href = data.redirect;
            } else {
                alert(data.message);
                window.location.href = '../account/bookings.php';
            }
        } else {
            alert(data.message || 'Booking failed. Please try again.');
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Network error. Please try again.');
    }
});
</script>

<?php include __DIR__ . '/../app/footer.php'; ?>

