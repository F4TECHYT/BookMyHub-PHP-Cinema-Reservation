<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';
require_once __DIR__ . '/../shared/breadcrumbs.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Access denied. Admins only.");
}
?>
<?php include __DIR__ . '/../app/header.php'; ?>
<?php 
setPageTitle('Admin Panel');
echo renderBreadcrumbs([
  ['title' => 'Admin Panel']
]);
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
  <h1 style="margin: 0;">⚙️ Admin Panel</h1>
  <div style="display: flex; gap: 10px;">
    <a href="../home/index.php" class="btn btn-outline">🏠 Home</a>
    <a href="../auth/logout.php" class="btn btn-delete">Logout</a>
  </div>
</div>

<?php if (isset($_SESSION['success_message'])): ?>
  <div style="background: #d1fae5; border: 1px solid #10b981; color: #065f46; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
    <span style="font-size: 18px;">✓</span>
    <span><?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?></span>
  </div>
<?php endif; ?>

<?php if (isset($_SESSION['error_message'])): ?>
  <div style="background: #fee2e2; border: 1px solid #ef4444; color: #991b1b; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
    <span style="font-size: 18px;">✕</span>
    <span><?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?></span>
  </div>
<?php endif; ?>

<!-- Quick Stats Dashboard -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 30px;">
  <?php
  $totalMovies = $conn->query("SELECT COUNT(*) as count FROM tableevent")->fetch_assoc()['count'];
  // Total bookings includes both movie bookings and auditorium bookings
  $movieBookings = $conn->query("SELECT COUNT(*) as count FROM tablebooking")->fetch_assoc()['count'];
  $auditoriumBookings = $conn->query("SELECT COUNT(*) as count FROM auditorium_bookings")->fetch_assoc()['count'];
  $totalBookings = (int)$movieBookings + (int)$auditoriumBookings;
  $totalUsers = $conn->query("SELECT COUNT(*) as count FROM tableuser WHERE role='user'")->fetch_assoc()['count'];
  $totalShowtimes = $conn->query("SELECT COUNT(*) as count FROM movie_shows")->fetch_assoc()['count'];
  ?>
  <div class="card" style="text-align: center; padding: 20px;">
    <div id="stat-total-movies" style="font-size: 32px; font-weight: 700; color: var(--brand);"><?php echo $totalMovies; ?></div>
    <div style="color: var(--muted); margin-top: 4px;">Total Movies</div>
  </div>
  <div class="card" style="text-align: center; padding: 20px;">
    <div id="stat-total-bookings" style="font-size: 32px; font-weight: 700; color: var(--brand);"><?php echo $totalBookings; ?></div>
    <div style="color: var(--muted); margin-top: 4px;">Total Bookings</div>
  </div>
  <div class="card" style="text-align: center; padding: 20px;">
    <div id="stat-total-users" style="font-size: 32px; font-weight: 700; color: var(--brand);"><?php echo $totalUsers; ?></div>
    <div style="color: var(--muted); margin-top: 4px;">Total Users</div>
  </div>
  <div class="card" style="text-align: center; padding: 20px;">
    <div id="stat-total-showtimes" style="font-size: 32px; font-weight: 700; color: var(--brand);"><?php echo $totalShowtimes; ?></div>
    <div style="color: var(--muted); margin-top: 4px;">Showtimes</div>
  </div>
</div>

<script>
// Function to update stats numbers
function updateStats() {
  fetch('get_stats.php')
    .then(function(response) {
      if (!response.ok) {
        throw new Error('Network response was not ok');
      }
      return response.json();
    })
    .then(function(data) {
      if (data.totalMovies !== undefined) {
        var moviesEl = document.getElementById('stat-total-movies');
        if (moviesEl && moviesEl.textContent !== String(data.totalMovies)) {
          moviesEl.textContent = data.totalMovies;
        }
      }
      if (data.totalBookings !== undefined) {
        var bookingsEl = document.getElementById('stat-total-bookings');
        if (bookingsEl && bookingsEl.textContent !== String(data.totalBookings)) {
          bookingsEl.textContent = data.totalBookings;
        }
      }
      if (data.totalUsers !== undefined) {
        var usersEl = document.getElementById('stat-total-users');
        if (usersEl && usersEl.textContent !== String(data.totalUsers)) {
          usersEl.textContent = data.totalUsers;
        }
      }
      if (data.totalShowtimes !== undefined) {
        var showtimesEl = document.getElementById('stat-total-showtimes');
        if (showtimesEl && showtimesEl.textContent !== String(data.totalShowtimes)) {
          showtimesEl.textContent = data.totalShowtimes;
        }
      }
    })
    .catch(function(error) {
      console.error('Error updating stats:', error);
    });
}

// Update stats on page load
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', function() {
    updateStats();
    // Update stats every 5 seconds
    setInterval(updateStats, 5000);
  });
} else {
  updateStats();
  // Update stats every 5 seconds
  setInterval(updateStats, 5000);
}

// Also update stats after form submissions (if page doesn't reload)
document.addEventListener('submit', function(e) {
  setTimeout(updateStats, 1000);
});
</script>

<!-- Manage Movies -->
<section class="card">
  <h2 style="margin-top: 0; margin-bottom: 20px;">🎬 Manage Movies</h2>
  
  <!-- Add New Movie Form -->
  <div style="background: #f8fafc; padding: 16px; border-radius: 8px; border: 1px solid var(--border); margin-bottom: 24px;">
    <h3 style="margin: 0 0 16px 0; font-size: 16px; color: var(--text);">Add New Movie</h3>
  <form method="POST" action="manage_movies.php" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?php echo ensureCsrfToken(); ?>">
      
      <div style="margin-bottom: 16px;">
        <label style="display: block; margin-bottom: 6px; font-weight: 600; color: var(--text);">Movie Title *</label>
        <input type="text" name="title" placeholder="Enter movie title" required style="width: 100%; max-width: 500px;">
      </div>
      
      <div style="margin-bottom: 16px;">
        <label style="display: block; margin-bottom: 6px; font-weight: 600; color: var(--text);">Language *</label>
        <select name="language" id="languageSelect" required style="width: 100%; max-width: 300px;">
        <option value="">Select Language</option>
        <?php 
        $langRes = $conn->query("SELECT name FROM languages ORDER BY name");
        while($lang = $langRes->fetch_assoc()) {
          echo "<option value='{$lang['name']}'>" . htmlspecialchars($lang['name']) . "</option>";
        }
        ?>
        <option value="__custom__">+ Add New Language</option>
      </select>
        <input type="text" name="custom_language" id="customLanguageInput" placeholder="Enter new language" style="display: none; width: 100%; max-width: 300px; margin-top: 8px;">
      </div>
      
      <div style="margin-bottom: 16px;">
        <label style="display: block; margin-bottom: 6px; font-weight: 600; color: var(--text);">Movie Poster (Optional)</label>
        <input type="file" name="poster" accept="image/*" style="padding: 8px;">
        <p style="margin: 4px 0 0 0; font-size: 12px; color: var(--muted);">Upload a movie poster image (JPG, PNG)</p>
    </div>
      
      <button type="submit" class="btn" style="margin-top: 8px;">Add Movie</button>
  </form>
  </div>
  
  <script>
    document.getElementById('languageSelect').addEventListener('change', function() {
      const customInput = document.getElementById('customLanguageInput');
      if (this.value === '__custom__') {
        customInput.style.display = 'block';
        customInput.required = true;
        this.required = false;
      } else {
        customInput.style.display = 'none';
        customInput.required = false;
        this.required = true;
      }
    });
  </script>

  <!-- Update/Delete Poster Section -->
  <div style="background: #fffbeb; padding: 16px; border-radius: 8px; border: 1px solid #fbbf24; margin-bottom: 24px;">
    <h3 style="margin: 0 0 16px 0; font-size: 16px; color: var(--text);">Add/Update Poster for Existing Movie</h3>
    <form method="POST" action="update_movie_poster.php" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?php echo ensureCsrfToken(); ?>">
      
      <div style="margin-bottom: 16px;">
        <label style="display: block; margin-bottom: 6px; font-weight: 600; color: var(--text);">Select Movie *</label>
        <select name="movie_id" required style="width: 100%; max-width: 400px;">
        <option value="">Select Movie</option>
        <?php $ml = $conn->query("SELECT event_id AS id, event_name AS title FROM tableevent ORDER BY event_name"); while($mv = $ml->fetch_assoc()){ echo "<option value='{$mv['id']}'>" . htmlspecialchars($mv['title']) . "</option>"; } ?>
      </select>
      </div>
      
      <div style="margin-bottom: 16px;">
        <label style="display: block; margin-bottom: 6px; font-weight: 600; color: var(--text);">New Poster *</label>
        <input type="file" name="poster" accept="image/*" required style="padding: 8px;">
      </div>
      
      <button type="submit" class="btn">Save Poster</button>
    </form>
    
    <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #fbbf24;">
      <h4 style="margin: 0 0 12px 0; font-size: 14px; color: var(--text);">Delete Poster</h4>
      <form method="POST" action="delete_movie_poster.php">
        <input type="hidden" name="csrf_token" value="<?php echo ensureCsrfToken(); ?>">
        
        <div style="margin-bottom: 16px;">
          <label style="display: block; margin-bottom: 6px; font-weight: 600; color: var(--text);">Select Movie *</label>
          <select name="movie_id" required style="width: 100%; max-width: 400px;">
          <option value="">Select Movie to Delete Poster</option>
          <?php 
          $ml2 = $conn->query("SELECT event_id AS id, event_name AS title, event_image AS poster FROM tableevent WHERE event_image IS NOT NULL AND event_image != '' ORDER BY event_name"); 
          while($mv2 = $ml2->fetch_assoc()){ 
            echo "<option value='{$mv2['id']}'>" . htmlspecialchars($mv2['title']) . "</option>"; 
          } 
          ?>
        </select>
        </div>
        
        <button type="submit" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this movie poster? This action cannot be undone.')">Delete Poster</button>
      </form>
    </div>
  </div>

  <!-- Movies List -->
  <h3 style="margin: 0 0 16px 0; font-size: 16px; color: var(--text);">All Movies</h3>
  <div style="overflow-x: auto;">
    <table style="min-width: 100%;">
      <thead>
        <tr>
          <th style="width: 60px; text-align: center; padding: 12px 8px;">ID</th>
          <th style="min-width: 180px; text-align: left; padding: 12px 8px;">Title</th>
          <th style="width: 140px; text-align: left; padding: 12px 8px;">Language</th>
          <th style="width: 180px; text-align: left; padding: 12px 8px;">Price (₹)</th>
          <th style="width: 120px; text-align: center; padding: 12px 8px;">Poster</th>
          <th style="min-width: 140px; text-align: center; padding: 12px 8px;">Actions</th>
        </tr>
      </thead>
      <tbody>
    <?php
        $res = $conn->query("SELECT event_id AS id, event_name AS title, category AS language, event_image AS poster, price FROM tableevent ORDER BY event_id DESC");
        if ($res && $res->num_rows > 0) {
    while($row = $res->fetch_assoc()){
      $posterStatus = !empty($row['poster']) ? 
              "<span style='color: #10b981; font-weight: 600; font-size: 13px;'>✓ Has Poster</span>" : 
              "<span style='color: #94a3b8; font-size: 13px;'>No Poster</span>";
            
            echo "<tr style='border-bottom: 1px solid var(--border);'>
                    <td style='text-align: center; font-weight: 600; color: var(--brand); padding: 12px 8px; vertical-align: middle;'>{$row['id']}</td>
                    <td style='text-align: left; font-weight: 600; padding: 12px 8px; vertical-align: middle;'>{$row['title']}</td>
                    <td style='text-align: left; padding: 12px 8px; vertical-align: middle;'>
                      <span style='background: #e0f2fe; color: #0369a1; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: 600;'>{$row['language']}</span>
                    </td>
                    <td style='text-align: left; padding: 12px 8px; vertical-align: middle;'>
                      <form method='POST' action='update_movie_price.php' style='display:flex; gap:8px; align-items:center;'>
                  <input type='hidden' name='csrf_token' value='" . ensureCsrfToken() . "'>
                  <input type='hidden' name='movie_id' value='{$row['id']}'>
                        <span style='color: var(--muted); font-weight: 600;'>₹</span>
                        <input type='number' step='0.01' min='0' name='price' value='" . htmlspecialchars($row['price']) . "' style='width:80px; padding: 6px 8px;' required>
                        <button type='submit' class='btn' style='padding:6px 12px; font-size:12px; white-space: nowrap;'>Save</button>
                </form>
              </td>
                    <td style='text-align: center; padding: 12px 8px; vertical-align: middle;'>{$posterStatus}</td>
                    <td style='text-align: center; padding: 12px 8px; vertical-align: middle;'>
                      <a href='delete_movie.php?id={$row['id']}' class='btn btn-delete' style='font-size: 12px; padding: 8px 16px; white-space: nowrap; display: inline-block;' onclick='return confirm(\"Delete movie: {$row['title']}?\")'>Delete Movie</a>
              </td>
            </tr>";
    }
        } else {
          echo "<tr><td colspan='6' style='text-align: center; padding: 24px; color: var(--muted);'>No movies found. Add a movie above.</td></tr>";
        }
        ?>
      </tbody>
    </table>
  </div>
</section>

<!-- Movie Showtimes -->
<section class="card" style="margin-top: 20px;">
  <h2 style="margin-top: 0;">🕒 Movie Showtimes</h2>
  <form method="POST" action="manage_showtimes.php">
    <input type="hidden" name="csrf_token" value="<?php echo ensureCsrfToken(); ?>">
    <select name="movie_id" required>
      <option value="">Select Movie</option>
      <?php $ms = $conn->query("SELECT event_id AS id, event_name AS title FROM tableevent ORDER BY event_name"); while($m = $ms->fetch_assoc()){ echo "<option value='{$m['id']}'>{$m['title']}</option>"; } ?>
    </select>
    <input type="date" name="show_date" required>
    <input type="time" name="show_time" required>
    <button type="submit" class="btn">Add Show</button>
  </form>
  <table>
    <tr><th>ID</th><th>Movie</th><th>Date</th><th>Time</th><th>Action</th></tr>
    <?php
    $sql = "SELECT s.id, m.event_name AS title, s.show_date, s.show_time FROM movie_shows s JOIN tableevent m ON s.event_id=m.event_id ORDER BY s.show_date DESC, s.show_time DESC";
    $res = $conn->query($sql);
    if ($res) {
    while($r = $res->fetch_assoc()){
      echo "<tr>
              <td>{$r['id']}</td>
              <td>{$r['title']}</td>
              <td>{$r['show_date']}</td>
              <td>{$r['show_time']}</td>
              <td><a class='btn btn-delete' href='delete_showtime.php?id={$r['id']}'>Delete</a></td>
            </tr>";
      }
    } else {
      echo "<tr><td colspan='5' style='color: var(--muted);'>No showtimes yet or table error.</td></tr>";
    }
    ?>
  </table>
</section>


<!-- Bookings Overview -->
<section class="card" style="margin-top: 20px;">
  <h2 style="margin-top: 0;">📋 Movie Bookings</h2>
  <table>
    <tr><th>ID</th><th>User</th><th>Movie</th><th>Seat</th><th>Price</th><th>Date</th><th>Status</th><th>Action</th></tr>
    <?php
    $sql = "SELECT b.booking_id AS id, b.seat_number, b.amount AS price, b.booked_date AS booking_date, b.status, u.user_name as user_name, m.event_name AS title
            FROM tablebooking b JOIN tableuser u ON b.user_id=u.user_id JOIN tableevent m ON b.event_id=m.event_id ORDER BY b.booked_date DESC";
    if ($res = $conn->query($sql)) {
      if ($res->num_rows > 0) {
        while($b = $res->fetch_assoc()){
          $id = (int)$b['id'];
          $status = htmlspecialchars($b['status'] ?? 'confirmed');
          
          // Status display
          $statusDisplay = '';
          if ($status === 'cancelled') {
            $statusDisplay = "<span style='color:#b91c1c; font-weight:600;'>Cancelled</span>";
          } elseif ($status === 'pending') {
            $statusDisplay = "<span style='color:#b45309; font-weight:600;'>Pending</span>";
          } else {
            $statusDisplay = "<span style='color:#15803d; font-weight:600;'>Confirmed</span>";
          }
          
          // Actions - no cancel button for movie bookings in admin panel
          $actions = '<span style="color:var(--muted);">—</span>';
          
          echo "<tr>
                  <td>{$id}</td>
                  <td>{$b['user_name']}</td>
                  <td>{$b['title']}</td>
                  <td>{$b['seat_number']}</td>
                  <td>₹{$b['price']}</td>
                  <td>{$b['booking_date']}</td>
                  <td>{$statusDisplay}</td>
                  <td>{$actions}</td>
                </tr>";
        }
      } else {
        echo "<tr><td colspan='8' style='text-align: center; padding: 24px; color: var(--muted);'>No movie bookings found.</td></tr>";
      }
    } else {
      echo "<tr><td colspan='8' style='text-align: center; padding: 24px; color: var(--muted);'>Error loading bookings. Please check database connection.</td></tr>";
    }
    ?>
  </table>

</section>

<!-- Manage Auditoriums -->
<section class="card" style="margin-top: 20px;">
  <h2 style="margin-top: 0;">🏛️ Manage Auditoriums</h2>
  
  <!-- Add New Auditorium -->
  <div style="background: #f0fdf4; padding: 16px; border-radius: 8px; border: 1px solid #10b981; margin-bottom: 24px;">
    <h3 style="margin: 0 0 16px 0; font-size: 16px; color: var(--text);">Add New Auditorium</h3>
    <form method="POST" action="manage_auditoriums.php" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?php echo ensureCsrfToken(); ?>">
      <input type="hidden" name="action" value="add">
      
      <div style="margin-bottom: 16px;">
        <label style="display: block; margin-bottom: 6px; font-weight: 600; color: var(--text);">Auditorium Name *</label>
        <input type="text" name="auditorium_name" placeholder="Enter auditorium name" required style="width: 100%; max-width: 500px;">
      </div>
      
      <div style="margin-bottom: 16px;">
        <label style="display: block; margin-bottom: 6px; font-weight: 600; color: var(--text);">Location *</label>
        <input type="text" name="location" placeholder="Enter location" required style="width: 100%; max-width: 500px;">
      </div>
      
      <div style="margin-bottom: 16px;">
        <label style="display: block; margin-bottom: 6px; font-weight: 600; color: var(--text);">Capacity *</label>
        <input type="number" name="capacity" placeholder="Enter capacity" required min="1" style="width: 100%; max-width: 200px;">
      </div>
      
      <div style="margin-bottom: 16px;">
        <label style="display: block; margin-bottom: 6px; font-weight: 600; color: var(--text);">Price Per Hour (₹) *</label>
        <input type="number" name="price_per_hour" placeholder="Enter price per hour" required min="0" step="0.01" style="width: 100%; max-width: 200px;">
        <p style="margin: 4px 0 0 0; font-size: 12px; color: var(--muted);">Set hourly rental price for this auditorium</p>
      </div>
      
      <div style="margin-bottom: 16px;">
        <label style="display: block; margin-bottom: 6px; font-weight: 600; color: var(--text);">Auditorium Image (Optional)</label>
        <input type="file" name="image" accept="image/*" style="padding: 8px;">
        <p style="margin: 4px 0 0 0; font-size: 12px; color: var(--muted);">Upload an auditorium image (JPG, PNG)</p>
      </div>
      
      <button type="submit" class="btn" style="margin-top: 8px;">Add Auditorium</button>
    </form>
  </div>
  
  <!-- All Auditoriums -->
  <h3 style="margin: 0 0 16px 0; font-size: 16px; color: var(--text);">All Auditoriums</h3>
  <div style="overflow-x: auto;">
    <table style="min-width: 100%;">
      <thead>
        <tr>
          <th style="width: 60px; text-align: center; padding: 12px 8px;">ID</th>
          <th style="min-width: 180px; text-align: left; padding: 12px 8px;">Name</th>
          <th style="min-width: 150px; text-align: left; padding: 12px 8px;">Location</th>
          <th style="width: 120px; text-align: center; padding: 12px 8px;">Capacity</th>
          <th style="width: 200px; text-align: left; padding: 12px 8px;">Price/Hour (₹)</th>
          <th style="width: 120px; text-align: center; padding: 12px 8px;">Image</th>
          <th style="min-width: 140px; text-align: center; padding: 12px 8px;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $audRes = $conn->query("SELECT auditorium_id, auditorium_name, location, capacity, price_per_hour, image FROM tableauditorium ORDER BY auditorium_name");
        if ($audRes && $audRes->num_rows > 0) {
          while($aud = $audRes->fetch_assoc()){
            $imageStatus = !empty($aud['image']) && $aud['image'] != 'default.jpg' ? 
              "<span style='color: #10b981; font-weight: 600; font-size: 13px;'>✓ Has Image</span>" : 
              "<span style='color: #94a3b8; font-size: 13px;'>No Image</span>";
            
            echo "<tr style='border-bottom: 1px solid var(--border);'>
                    <td style='text-align: center; font-weight: 600; color: var(--brand); padding: 12px 8px; vertical-align: middle;'>{$aud['auditorium_id']}</td>
                    <td style='text-align: left; font-weight: 600; padding: 12px 8px; vertical-align: middle;'>{$aud['auditorium_name']}</td>
                    <td style='text-align: left; padding: 12px 8px; vertical-align: middle;'>
                      <span style='color: var(--text); font-size: 14px;'>{$aud['location']}</span>
                    </td>
                    <td style='text-align: center; padding: 12px 8px; vertical-align: middle;'>
                      <span style='background: #f0fdf4; color: #15803d; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: 600;'>{$aud['capacity']} seats</span>
                    </td>
                    <td style='text-align: left; padding: 12px 8px; vertical-align: middle;'>
                      <form method='POST' action='update_auditorium_price.php' style='display:flex; gap:8px; align-items:center;'>
                        <input type='hidden' name='csrf_token' value='" . ensureCsrfToken() . "'>
                        <input type='hidden' name='auditorium_id' value='{$aud['auditorium_id']}'>
                        <span style='color: var(--muted); font-weight: 600;'>₹</span>
                        <input type='number' step='0.01' min='0' name='price_per_hour' value='" . htmlspecialchars($aud['price_per_hour']) . "' style='width:80px; padding: 6px 8px;' required>
                        <button type='submit' class='btn' style='padding:6px 12px; font-size:12px; white-space: nowrap;'>Save</button>
                      </form>
                    </td>
                    <td style='text-align: center; padding: 12px 8px; vertical-align: middle;'>{$imageStatus}</td>
                    <td style='text-align: center; padding: 12px 8px; vertical-align: middle;'>
                      <a href='delete_auditorium.php?id={$aud['auditorium_id']}' class='btn btn-delete' style='font-size: 12px; padding: 8px 16px; white-space: nowrap; display: inline-block;' onclick='return confirm(\"Delete this auditorium?\")'>Delete</a>
                    </td>
                  </tr>";
          }
        } else {
          echo "<tr><td colspan='7' style='text-align: center; padding: 24px; color: var(--muted);'>No auditoriums found. Add one above.</td></tr>";
        }
        ?>
      </tbody>
    </table>
  </div>
</section>

<!-- Manage Auditorium Gallery -->
<section class="card" style="margin-top: 20px;">
  <h2 style="margin-top: 0;">📷 Auditorium Gallery</h2>
  
  <div style="background: #fef3c7; padding: 16px; border-radius: 8px; border: 1px solid #f59e0b; margin-bottom: 24px;">
    <h3 style="margin: 0 0 16px 0; font-size: 16px; color: var(--text);">Upload Gallery Images</h3>
    <form method="POST" action="upload_auditorium_gallery.php" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?php echo ensureCsrfToken(); ?>">
      
      <div style="margin-bottom: 16px;">
        <label style="display: block; margin-bottom: 6px; font-weight: 600; color: var(--text);">Select Auditorium *</label>
        <select name="auditorium_id" required style="width: 100%; max-width: 400px;">
          <option value="">Select Auditorium</option>
          <?php 
          $audList = $conn->query("SELECT auditorium_id, auditorium_name FROM tableauditorium ORDER BY auditorium_name"); 
          if ($audList) {
            while($audItem = $audList->fetch_assoc()){ 
              echo "<option value='{$audItem['auditorium_id']}'>" . htmlspecialchars($audItem['auditorium_name']) . "</option>"; 
            }
          }
          ?>
        </select>
      </div>
      
      <div style="margin-bottom: 16px;">
        <label style="display: block; margin-bottom: 6px; font-weight: 600; color: var(--text);">Gallery Images *</label>
        <input type="file" name="gallery_images[]" accept="image/*" multiple required style="padding: 8px;">
        <p style="margin: 4px 0 0 0; font-size: 12px; color: var(--muted);">You can select multiple images at once (Max 5MB per image)</p>
      </div>
      
      <button type="submit" class="btn">Upload Images</button>
    </form>
  </div>
  
  <!-- View All Gallery Images -->
  <h3 style="margin: 0 0 16px 0; font-size: 16px; color: var(--text);">Manage Gallery Images</h3>
  <div style="overflow-x: auto;">
    <table style="min-width: 100%;">
      <thead>
        <tr>
          <th style="width: 60px; text-align: center; padding: 12px 8px;">ID</th>
          <th style="min-width: 180px; text-align: left; padding: 12px 8px;">Auditorium</th>
          <th style="min-width: 200px; text-align: left; padding: 12px 8px;">Image Preview</th>
          <th style="min-width: 140px; text-align: center; padding: 12px 8px;">Uploaded At</th>
          <th style="min-width: 100px; text-align: center; padding: 12px 8px;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $galleryRes = $conn->query("SELECT g.id, g.image_path, g.uploaded_at, a.auditorium_name 
                                     FROM auditorium_gallery g 
                                     JOIN tableauditorium a ON g.auditorium_id = a.auditorium_id 
                                     ORDER BY g.uploaded_at DESC");
        if ($galleryRes && $galleryRes->num_rows > 0) {
          while($gal = $galleryRes->fetch_assoc()){
            echo "<tr style='border-bottom: 1px solid var(--border);'>
                    <td style='text-align: center; font-weight: 600; color: var(--brand); padding: 12px 8px; vertical-align: middle;'>{$gal['id']}</td>
                    <td style='text-align: left; font-weight: 600; padding: 12px 8px; vertical-align: middle;'>{$gal['auditorium_name']}</td>
                    <td style='text-align: left; padding: 12px 8px; vertical-align: middle;'>
                      <img src='../public/{$gal['image_path']}' alt='Gallery' style='width: 120px; height: 80px; object-fit: cover; border-radius: 6px;'>
                    </td>
                    <td style='text-align: center; padding: 12px 8px; vertical-align: middle;'>
                      <span style='font-size: 13px; color: var(--muted);'>" . date('M d, Y', strtotime($gal['uploaded_at'])) . "</span>
                    </td>
                    <td style='text-align: center; padding: 12px 8px; vertical-align: middle;'>
                      <a href='delete_gallery_image.php?id={$gal['id']}' class='btn btn-delete' style='font-size: 12px; padding: 8px 16px; white-space: nowrap; display: inline-block;' onclick='return confirm(\"Delete this image?\")'>Delete</a>
                    </td>
                  </tr>";
          }
        } else {
          echo "<tr><td colspan='5' style='text-align: center; padding: 24px; color: var(--muted);'>No gallery images found. Upload some above.</td></tr>";
        }
        ?>
      </tbody>
    </table>
  </div>
</section>

<section class="card" style="margin-top: 20px;">
  <h2 style="margin-top: 0;">🏛️ Auditorium Bookings</h2>
  <table>
    <tr><th>ID</th><th>User</th><th>Hall</th><th>Date</th><th>Price</th><th>Status</th><th>Action</th></tr>
    <?php
    $sql = "SELECT a.id, a.hall_name, a.booking_date, a.price, a.status, u.user_name as user_name
            FROM auditorium_bookings a JOIN tableuser u ON a.user_id=u.user_id
            ORDER BY a.created_at DESC";
    if ($res = $conn->query($sql)) {
      if ($res->num_rows > 0) {
        while($r = $res->fetch_assoc()){
          $id = (int)$r['id'];
          $status = htmlspecialchars($r['status'] ?? 'pending');

          // Status display
          $statusDisplay = '';
          if ($status === 'cancelled') {
            $statusDisplay = "<span style='color:#b91c1c; font-weight:600;'>Cancelled</span>";
          } elseif ($status === 'pending') {
            $statusDisplay = "<span style='color:#b45309; font-weight:600;'>Pending</span>";
          } else {
            $statusDisplay = "<span style='color:#15803d; font-weight:600;'>Confirmed</span>";
          }

          // Actions
          $actions = [];
          if ($status === 'pending') {
              $actions[] = "<a class='btn btn-confirm' href='confirm_auditorium_booking.php?id={$id}' onclick='return confirm(\"Confirm this booking?\")'>Confirm</a>";
              $actions[] = "<a class='btn btn-delete' href='cancel_auditorium_booking.php?id={$id}' onclick='return confirm(\"Cancel this booking?\")'>Cancel</a>";
          } elseif ($status === 'confirmed') {
              $actions[] = "<span style='color:#15803d; font-weight:600;'>Confirmed</span>";
              $actions[] = "<a class='btn btn-delete' href='cancel_auditorium_booking.php?id={$id}' onclick='return confirm(\"Cancel this booking?\")'>Cancel</a>";
          } else { // cancelled
              $actions[] = '<span style="color:var(--muted);">—</span>';
          }

          echo "<tr>
                  <td>{$r['id']}</td>
                  <td>{$r['user_name']}</td>
                  <td>{$r['hall_name']}</td>
                  <td>{$r['booking_date']}</td>
                  <td>₹{$r['price']}</td>
                  <td>{$statusDisplay}</td>
                  <td style='display:flex; gap:6px; flex-wrap:wrap;'>" . implode(' ', $actions) . "</td>
                </tr>";
        }
      } else {
        echo "<tr><td colspan='7' style='text-align: center; padding: 24px; color: var(--muted);'>No auditorium bookings found.</td></tr>";
      }
    } else {
      echo "<tr><td colspan='7' style='text-align: center; padding: 24px; color: var(--muted);'>Error loading bookings. Please check database connection.</td></tr>";
    }
    ?>
  </table>
</section>


<!-- Manage Users -->
<section class="card" style="margin-top: 20px;">
  <h2 style="margin-top: 0;">👤 Manage Users</h2>
  <table>
    <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th></tr>
    <?php
    $res = $conn->query("SELECT user_id AS id, user_name AS name, email_id AS email, role FROM tableuser");
    while($row = $res->fetch_assoc()){
      echo "<tr>
              <td>{$row['id']}</td>
              <td>{$row['name']}</td>
              <td>{$row['email']}</td>
              <td>{$row['role']}</td>
            </tr>";
    }
    ?>
  </table>
</section>

<!-- Active Sessions -->
<section class="card" style="margin-top: 20px;">
  <h2 style="margin-top: 0;">🔐 Active Sessions</h2>
  <table>
    <tr><th>Session</th><th>User ID</th><th>IP</th><th>User Agent</th><th>Last Seen</th><th>Action</th></tr>
    <?php
    $res = $conn->query("SELECT session_id, user_id, ip, user_agent, last_activity as last_seen FROM user_sessions ORDER BY last_activity DESC");
    if ($res && $res->num_rows > 0) {
    while($s = $res->fetch_assoc()){
      $sid = htmlspecialchars($s['session_id']);
      $uid = (int)$s['user_id'];
      $ip = htmlspecialchars($s['ip'] ?? '');
      $ua = htmlspecialchars($s['user_agent'] ?? '');
      $ls = htmlspecialchars($s['last_seen'] ?? 'Never');
      echo "<tr>
              <td>{$sid}</td>
              <td>{$uid}</td>
              <td>{$ip}</td>
              <td style='max-width:360px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;'>{$ua}</td>
              <td>{$ls}</td>
              <td><a class='btn btn-delete' href='revoke_session.php?sid={$sid}'>Revoke</a></td>
            </tr>";
      }
    } else {
      echo "<tr><td colspan='6' style='color: var(--muted); text-align: center;'>No active sessions or sessions table not available.</td></tr>";
    }
    ?>
  </table>
</section>

<?php include __DIR__ . '/../app/footer.php'; ?>
