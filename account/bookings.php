<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';
require_once __DIR__ . '/../shared/breadcrumbs.php';
requireLogin();

$userId = $_SESSION['user_id'];

// Auto-mark all bookings as viewed when visiting this page
$viewStmt = $conn->prepare("UPDATE tablebooking SET viewed_at = NOW() WHERE user_id = ? AND viewed_at IS NULL");
if ($viewStmt) {
    $viewStmt->bind_param('i', $userId);
    $viewStmt->execute();
    $viewStmt->close();
}

$viewStmt2 = $conn->prepare("UPDATE auditorium_bookings SET viewed_at = NOW() WHERE user_id = ? AND viewed_at IS NULL");
if ($viewStmt2) {
    $viewStmt2->bind_param('i', $userId);
    $viewStmt2->execute();
    $viewStmt2->close();
}

// Fetch Movie Bookings
$stmt = $conn->prepare("
  SELECT b.booking_id AS id, b.seat_number, b.amount AS price, b.booked_date AS booking_date, b.status, 
         m.event_name AS title, m.category AS language, s.show_date, s.show_time
  FROM tablebooking b 
  JOIN tableevent m ON b.event_id = m.event_id 
  LEFT JOIN movie_shows s ON b.show_id = s.id
  WHERE b.user_id = ? 
  ORDER BY b.booked_date DESC 
  LIMIT 20
");
$stmt->bind_param('i', $userId);
$stmt->execute();
$bookings = $stmt->get_result();

// Fetch Auditorium Bookings
$stmt2 = $conn->prepare("
  SELECT id, hall_name, booking_date, price, status, created_at 
  FROM auditorium_bookings 
  WHERE user_id = ? 
  ORDER BY created_at DESC 
  LIMIT 20
");
$stmt2->bind_param('i', $userId);
$stmt2->execute();
$auditoriumBookings = $stmt2->get_result();
$stmt2->close();
?>

<?php include __DIR__ . '/../app/header.php'; ?>
<?php 
setPageTitle('My Bookings');
echo renderBreadcrumbs([
  ['title' => 'Account', 'url' => 'account.php'],
  ['title' => 'My Bookings']
]);
?>

<h1>🎫 My Bookings</h1>

<div class="card">
  <p>Your recent movie ticket bookings and auditorium reservations.</p>

  <!-- 🎬 Movie Bookings -->
  <h2 style="margin-top:20px;">🎬 Movie Bookings</h2>
  <?php if ($bookings->num_rows > 0): ?>
    <table style="margin-top: 10px;">
      <tr>
        <th>Movie</th>
        <th>Language</th>
        <th>Seat</th>
        <th>Show Time</th>
        <th>Price</th>
        <th>Booking Date</th>
        <th>Status</th>
        <th>Actions</th>
      </tr>
      <?php while ($booking = $bookings->fetch_assoc()): ?>
        <tr>
          <td><strong><?php echo htmlspecialchars($booking['title']); ?></strong></td>
          <td><?php echo htmlspecialchars($booking['language']); ?></td>
          <td><?php echo htmlspecialchars($booking['seat_number']); ?></td>
          <td>
            <?php if ($booking['show_date'] && $booking['show_time']): ?>
              <?php echo htmlspecialchars($booking['show_date']); ?> at <?php echo htmlspecialchars($booking['show_time']); ?>
            <?php else: ?>
              <span style="color: var(--muted);">Not specified</span>
            <?php endif; ?>
          </td>
          <td>₹<?php echo number_format($booking['price']); ?></td>
          <td><?php echo date('M j, Y', strtotime($booking['booking_date'])); ?></td>
          <td>
            <?php if ($booking['status'] === 'cancelled'): ?>
              <span style="color:#b91c1c; font-weight:600;">Cancelled</span>
              <div style="color: var(--muted); font-size: 12px;">Refund initiated.</div>
            <?php elseif ($booking['status'] === 'pending'): ?>
              <span style="color:#b45309; font-weight:600;">Pending</span>
            <?php else: ?>
              <span style="color:#15803d; font-weight:600;">Confirmed</span>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($booking['status'] !== 'cancelled'): ?>
              <button class="btn btn-delete" style="padding: 6px 12px; font-size: 13px;" onclick="cancelMovieBooking(<?php echo $booking['id']; ?>, '<?php echo htmlspecialchars($booking['title'], ENT_QUOTES); ?>')">Cancel</button>
            <?php else: ?>
              <span style="color: var(--muted); font-size: 13px;">—</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endwhile; ?>
    </table>
  <?php else: ?>
    <p style="color: var(--muted); margin:10px 0;">No movie bookings found.</p>
  <?php endif; ?>

  <!-- 🏛️ Auditorium Bookings -->
  <h2 style="margin-top:40px;">🏛️ Auditorium Bookings</h2>
  <?php if ($auditoriumBookings->num_rows > 0): ?>
    <table style="margin-top: 10px;">
      <tr>
        <th>Hall Name</th>
        <th>Booking Date</th>
        <th>Price</th>
        <th>Status</th>
        <th>Actions</th>
      </tr>
      <?php while ($a = $auditoriumBookings->fetch_assoc()): ?>
        <tr>
          <td><strong><?php echo htmlspecialchars($a['hall_name']); ?></strong></td>
          <td><?php echo date('M j, Y', strtotime($a['booking_date'])); ?></td>
          <td>₹<?php echo number_format($a['price']); ?></td>
          <td>
            <?php if ($a['status'] === 'cancelled'): ?>
              <span style="color:#b91c1c; font-weight:600;">Cancelled</span>
            <?php elseif ($a['status'] === 'pending'): ?>
              <span style="color:#b45309; font-weight:600;">Pending</span>
            <?php else: ?>
              <span style="color:#15803d; font-weight:600;">Confirmed</span>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($a['status'] !== 'cancelled'): ?>
              <button class="btn btn-delete" style="padding: 6px 12px; font-size: 13px;" onclick="cancelAuditoriumBooking(<?php echo $a['id']; ?>, '<?php echo htmlspecialchars($a['hall_name'], ENT_QUOTES); ?>')">Cancel</button>
            <?php else: ?>
              <span style="color: var(--muted); font-size: 13px;">—</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endwhile; ?>
    </table>
  <?php else: ?>
    <p style="color: var(--muted); margin:10px 0;">No auditorium bookings found.</p>
  <?php endif; ?>

  <?php if ($bookings->num_rows === 0 && $auditoriumBookings->num_rows === 0): ?>
    <div style="text-align: center; padding: 40px; color: var(--muted);">
      <i class="fa fa-ticket" style="font-size: 48px; margin-bottom: 16px; opacity: 0.3;"></i>
      <p>You haven't made any bookings yet.</p>
      <a href="../movies/movies.php" class="btn" style="margin-top: 16px;">Browse Movies</a>
    </div>
  <?php endif; ?>
</div>

<script>
function cancelMovieBooking(bookingId, movieTitle) {
  if (!confirm('Are you sure you want to cancel the booking for "' + movieTitle + '"?\n\nThis action cannot be undone.')) {
    return;
  }
  
  fetch('cancel_booking.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ booking_id: bookingId, type: 'movie' })
  })
  .then(function(response) { return response.json(); })
  .then(function(data) {
    if (data.status === 'success') {
      if (typeof showToast === 'function') {
        showToast(data.message, 'success');
      } else {
        alert(data.message);
      }
      setTimeout(function() {
        window.location.reload();
      }, 1000);
    } else {
      if (typeof showToast === 'function') {
        showToast(data.message || 'Failed to cancel booking', 'error');
      } else {
        alert(data.message || 'Failed to cancel booking');
      }
    }
  })
  .catch(function(error) {
    console.error('Cancel error:', error);
    if (typeof showToast === 'function') {
      showToast('An error occurred. Please try again.', 'error');
    } else {
      alert('An error occurred. Please try again.');
    }
  });
}

function cancelAuditoriumBooking(bookingId, hallName) {
  if (!confirm('Are you sure you want to cancel the auditorium booking for "' + hallName + '"?\n\nThis action cannot be undone.')) {
    return;
  }
  
  fetch('cancel_booking.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ booking_id: bookingId, type: 'auditorium' })
  })
  .then(function(response) { return response.json(); })
  .then(function(data) {
    if (data.status === 'success') {
      if (typeof showToast === 'function') {
        showToast(data.message, 'success');
      } else {
        alert(data.message);
      }
      setTimeout(function() {
        window.location.reload();
      }, 1000);
    } else {
      if (typeof showToast === 'function') {
        showToast(data.message || 'Failed to cancel booking', 'error');
      } else {
        alert(data.message || 'Failed to cancel booking');
      }
    }
  })
  .catch(function(error) {
    console.error('Cancel error:', error);
    if (typeof showToast === 'function') {
      showToast('An error occurred. Please try again.', 'error');
    } else {
      alert('An error occurred. Please try again.');
    }
  });
}
</script>

<?php include __DIR__ . '/../app/footer.php'; ?>
