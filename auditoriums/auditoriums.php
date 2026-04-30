<?php
require_once __DIR__ . '/../app/header.php';
$stmt = $conn->prepare("SELECT * FROM tableauditorium ORDER BY auditorium_name ASC");
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Auditoriums - BookMyHub</title>
  <link rel="stylesheet" href="../public/assets/style.css">
</head>
<body>
  <div class="main-content">
    <h1>🎭 Available Auditoriums</h1>

    <div class="auditorium-grid">
      <?php while ($row = $result->fetch_assoc()): ?>
        <div class="auditorium-card">
          <?php 
          $imagePath = !empty($row['image']) && $row['image'] != 'default.jpg' 
            ? '../public/' . htmlspecialchars($row['image']) 
            : '../public/assets/logo.png';
          ?>
          <img src="<?php echo $imagePath; ?>" 
               alt="<?php echo htmlspecialchars($row['auditorium_name']); ?>" 
               class="auditorium-img">
          <h3><?php echo htmlspecialchars($row['auditorium_name']); ?></h3>
          <p><strong>📍 Location:</strong> <?php echo htmlspecialchars($row['location']); ?></p>
          <p><strong>👥 Capacity:</strong> <?php echo htmlspecialchars($row['capacity']); ?> seats</p>
          <p><strong>💰 Price:</strong> ₹<?php echo number_format($row['price_per_hour'], 2); ?>/hour</p>

          <div style="display: flex; gap: 10px; flex-wrap: wrap; justify-content: center;">
            <a href="gallery.php?id=<?php echo $row['auditorium_id']; ?>" class="btn btn-outline" style="flex: 1; min-width: 120px;">📷 View Gallery</a>
            <?php if (isset($_SESSION['user_id'])): ?>
              <a href="../auditoriums/book_auditorium.php?id=<?php echo $row['auditorium_id']; ?>" class="btn" style="flex: 1; min-width: 120px;">Book Now</a>
            <?php else: ?>
              <button onclick="openModal('authModal')" class="btn" style="flex: 1; min-width: 120px;">Login to Book</button>
            <?php endif; ?>
          </div>
        </div>
      <?php endwhile; ?>
    </div>
  </div>
</body>
</html>
<?php include __DIR__ . '/../app/footer.php'; ?>
