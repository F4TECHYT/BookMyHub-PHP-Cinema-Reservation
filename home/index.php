<?php 
// Set asset base path
$assetBase = '../public/';

// Load admin-managed home posters if available
$postersFile = __DIR__ . '/../public/assets/home_posters.json';
$nowPosterRel = '';
$eventPosterRel = '';
if (file_exists($postersFile)) {
  $json = json_decode(file_get_contents($postersFile), true);
  if (is_array($json)) {
    $nowPosterRel = isset($json['now_showing']) ? (string)$json['now_showing'] : '';
    $eventPosterRel = isset($json['host_event']) ? (string)$json['host_event'] : '';
  }
}
// Build absolute asset URLs if present
$nowPosterUrl = $nowPosterRel !== '' ? $assetBase . ltrim($nowPosterRel, '/') : '';
$eventPosterUrl = $eventPosterRel !== '' ? $assetBase . ltrim($eventPosterRel, '/') : '';
?>
<?php include __DIR__ . "/../app/header.php"; ?>

<!-- Hero Section -->
<section class="hero-section">
  <div class="hero-content">
    <div class="hero-left">
      <div class="logo-section">
        <img src="<?php echo $assetBase; ?>assets/logo.png" alt="BookMyHub Logo" class="logo-img">
        <span>BOOKMYHUB</span>
      </div>
      <h1 class="hero-title">Your one‑stop place to book movies and auditoriums</h1>
      <p class="hero-description">Discover trending movies, pick the best seats, or reserve stunning venues for your events — all in a few clicks.</p>
      <div class="hero-buttons">
        <a class="btn" href="../movies/movies.php">🎬 Browse Movies</a>
        <a class="btn" href="../auditoriums/auditoriums.php">🏛️ Auditoriums</a>
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') { ?>
          <a class="btn" href="../admin/admin.php">⚙️ Admin Panel</a>
        <?php } ?>
        <?php if (isset($_SESSION['user_id'])) { ?>
          <a class="btn" href="../account/account.php">👤 Manage Account</a>
        <?php } ?>
      </div>
      <div class="hero-status">
        <?php 
          if (isset($_SESSION['role']) && $_SESSION['role'] === "admin") {
            echo "Logged in as <b>Admin</b>";
          } elseif (isset($_SESSION['role'])) {
            echo "Logged in as <b>User</b>";
          } else {
            echo "You're not logged in";
          }
        ?>
      </div>
    </div>
    <div class="hero-right">
      <div class="feature-card">
        <div class="feature-icon">🕒</div>
        <h3 class="feature-title">Instant Bookings</h3>
        <p class="feature-description">Pick seats in real‑time and get instant confirmation.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">🔐</div>
        <h3 class="feature-title">Secure</h3>
        <p class="feature-description">Your data is handled with modern best practices.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">⭐</div>
        <h3 class="feature-title">Top Venues</h3>
        <p class="feature-description">Curated auditoriums for every occasion.</p>
      </div>
    </div>
  </div>
</section>

<!-- Stats Row -->
<div class="stats-strip">
  <div class="stat"><div class="num">1500+</div><div class="label">Shows Daily</div></div>
  <div class="stat"><div class="num">250+</div><div class="label">Auditoriums</div></div>
  <div class="stat"><div class="num">24/7</div><div class="label">Support</div></div>
</div>

<!-- Now Showing Movies -->
<?php
// Get movies with posters (defensive: handle missing columns or prepare failures)
$movies = false;
$moviesStmt = $conn->prepare("SELECT 
  event_id AS id, 
  event_name AS title, 
  category AS language, 
  COALESCE(event_image,'') AS poster 
FROM tableevent 
WHERE event_image IS NOT NULL AND event_image != '' 
ORDER BY created_at DESC, event_id DESC LIMIT 4");
if ($moviesStmt) {
  $moviesStmt->execute();
  $movies = $moviesStmt->get_result();
  $moviesStmt->close();
} else {
  // Fallback if created_at doesn't exist yet
  $fallbackSql = "SELECT event_id AS id, event_name AS title, category AS language, COALESCE(event_image,'') AS poster FROM tableevent WHERE event_image IS NOT NULL AND event_image != '' ORDER BY event_id DESC LIMIT 4";
  $movies = $conn->query($fallbackSql);
}
?>
<div class="card auditorium-section">
  <div class="auditorium-header">
    <h3 class="auditorium-title">🎬 Now Showing</h3>
  </div>
  <div class="auditorium-grid">
    <?php if ($movies && $movies->num_rows > 0): ?>
      <?php while ($movie = $movies->fetch_assoc()): ?>
        <div class="auditorium-card clickable" onclick="window.location.href='../movies/movies.php'">
          <img src="../public/<?php echo htmlspecialchars($movie['poster']); ?>" alt="<?php echo htmlspecialchars($movie['title']); ?>" class="auditorium-image movie-poster">
          <div>
            <h4 class="auditorium-name"><?php echo htmlspecialchars($movie['title']); ?></h4>
            <p class="auditorium-location text-muted-sm">
              🎭 <?php echo htmlspecialchars($movie['language']); ?>
            </p>
          </div>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <div class="content-center grid-column-full">
        <p>No movies available yet.</p>
        <a href="../movies/movies.php" class="btn">Browse Movies</a>
      </div>
    <?php endif; ?>
  </div>
  <?php if ($movies && $movies->num_rows > 0): ?>
    <div class="text-center margin-top-20">
      <a href="../movies/movies.php" class="btn">View All Movies</a>
    </div>
  <?php endif; ?>
</div>

<!-- Auditorium Images - Side by Side Layout -->
<?php
// Get auditorium data from the database
$auditoriums = [];
$audStmt = $conn->prepare("SELECT 
  auditorium_id, 
  auditorium_name, 
  location, 
  capacity, 
  price_per_hour, 
  image 
FROM tableauditorium 
ORDER BY created_at DESC 
LIMIT 4");

if ($audStmt) {
  $audStmt->execute();
  $result = $audStmt->get_result();
  while ($row = $result->fetch_assoc()) {
    $auditoriums[] = [
      'id' => $row['auditorium_id'],
      'name' => $row['auditorium_name'],
      'location' => $row['location'],
      'capacity' => $row['capacity'] . ' seats',
      'price' => '₹' . number_format($row['price_per_hour'], 0) . ' per hour',
      'image' => !empty($row['image']) && $row['image'] !== 'default.jpg' 
                  ? '../public/' . $row['image']
                  : '../public/assets/logo.png'
    ];
  }
  $audStmt->close();
}

// Fallback to placeholder if no auditoriums in database
if (empty($auditoriums)) {
  $auditoriums = [
    ['name' => 'No Auditoriums Available', 'location' => '', 'capacity' => '', 'price' => '', 'image' => '../public/assets/logo.png']
  ];
}
?>
<div class="card auditorium-section">
  <div class="auditorium-header">
    <h3 class="auditorium-title">🏛️ Available Auditoriums</h3>
  </div>
  <div class="auditorium-grid">
    <?php foreach ($auditoriums as $auditorium): ?>
      <div class="auditorium-card clickable" onclick="window.location.href='../auditoriums/auditoriums.php'">
        <?php if (!empty($auditorium['image'])): ?>
          <img src="<?php echo htmlspecialchars($auditorium['image']); ?>" alt="<?php echo htmlspecialchars($auditorium['name']); ?>" class="auditorium-image">
        <?php endif; ?>
        <div>
          <h4 class="auditorium-name"><?php echo htmlspecialchars($auditorium['name']); ?></h4>
          <?php if (!empty($auditorium['location'])): ?>
            <p class="auditorium-location text-muted-sm">
              📍 <?php echo htmlspecialchars($auditorium['location']); ?>
            </p>
          <?php endif; ?>
          <?php if (!empty($auditorium['capacity'])): ?>
            <p class="auditorium-capacity"><?php echo htmlspecialchars($auditorium['capacity']); ?></p>
          <?php endif; ?>
          <?php if (!empty($auditorium['price'])): ?>
            <p class="auditorium-price"><?php echo htmlspecialchars($auditorium['price']); ?></p>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php if (count($auditoriums) > 0 && !empty($auditoriums[0]['capacity'])): ?>
    <div style="text-align: center; margin-top: 20px;">
      <a href="../auditoriums/auditoriums.php" class="btn">View All Auditoriums</a>
    </div>
  <?php endif; ?>
</div>

<!-- How it works -->
<div class="how-it-works">
  <div class="step">
    <div class="step-num">1</div>
    <h4>Browse</h4>
    <p>Pick a language, movie, or venue from the catalog.</p>
  </div>
  <div class="step">
    <div class="step-num">2</div>
    <h4>Select</h4>
    <p>Choose seats with the new top‑view theater layout.</p>
  </div>
  <div class="step">
    <div class="step-num">3</div>
    <h4>Confirm</h4>
    <p>Instant booking confirmation and access anytime.</p>
  </div>
</div>

<!-- Notification Center (shows for logged-in users) -->
<?php if (isset($_SESSION['user_id'])) { ?>
<div class="card notification-center">
  <div class="notification-header">
    <h3 class="notification-title">🔔 Notifications</h3>
    <a class="btn btn-outline" href="javascript:void(0)" onclick="markAllRead(); return false;">Mark all read</a>
  </div>
  <div id="notifList" class="notification-list"></div>
</div>
<script>
async function loadNotifs(){
  try{
    const res = await fetch('../account/notifications.php?action=json');
    const data = await res.json();
    const list = document.getElementById('notifList');
    list.innerHTML='';
    if (!Array.isArray(data) || data.length===0){
      list.innerHTML = '<div style="color: var(--muted);">No notifications yet.</div>';
      return;
    }
    data.forEach(n=>{
      const item = document.createElement('div');
      item.className='card';
      item.style.padding='10px';
      const when = new Date(n.created_at.replace(' ', 'T'));
      item.innerHTML = '<div style="display:flex; justify-content:space-between; align-items:center; gap:10px;">'
        + '<div><div style="font-weight:600;">' + escapeHtml(n.title) + '</div>'
        + '<div style="color: var(--muted); font-size:12px;">' + escapeHtml(n.message||'') + '</div></div>'
        + '<div style="color: var(--muted); font-size:12px;">' + when.toLocaleString() + '</div>'
        + '</div>';
      list.appendChild(item);
    });
  }catch(e){ console.error(e); }
}
function escapeHtml(s){ return (s||'').replace(/[&<>"']/g, c=>({"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;","'":"&#39;"}[c])); }
async function markAllRead(){ try{ await fetch('../account/notifications.php?action=read', {method:'POST'}); loadNotifs(); }catch(e){} }
loadNotifs();
</script>
<?php } ?>

<!-- CTA Banner -->
<div class="card cta-banner">
  <div>
    <h3 class="cta-title">Ready to enjoy the show?</h3>
    <div class="cta-description">Book your seats in seconds and get instant confirmation.</div>
  </div>
  <a class="btn" href="../movies/movies.php">🎟️ Book Now</a>
  <?php if (!isset($_SESSION['user_id'])) { ?>
    <a class="btn btn-outline" href="javascript:void(0)" onclick="openModal('authModal'); return false;">🔑 Login / Sign Up</a>
  <?php } ?>
  <?php if (isset($_SESSION['user_id'])) { ?>
    <a class="btn btn-outline" href="../account/account.php">👤 My Account</a>
  <?php } ?>
</div>

<?php include __DIR__ . "/../app/footer.php"; ?>

<script>
// Carousel functionality
class Carousel {
  constructor(container) {
    this.container = container;
    this.track = this.container.querySelector('.carousel-track');
    this.items = this.track.querySelectorAll('.carousel-item');
    this.prevBtn = this.container.querySelector('.carousel-btn:first-child');
    this.nextBtn = this.container.querySelector('.carousel-btn:last-child');
    this.dotsContainer = this.container.querySelector('.carousel-dots');
    
    this.currentIndex = 0;
    this.itemsPerView = 4;
    this.maxIndex = Math.max(0, this.items.length - this.itemsPerView);
    
    this.init();
  }
  
  init() {
    this.createDots();
    this.updateButtons();
    this.updateDots();
    this.bindEvents();
    this.startAutoSlide();
  }
  
  createDots() {
    if (this.dotsContainer && this.maxIndex > 0) {
      this.dotsContainer.innerHTML = '';
      for (let i = 0; i <= this.maxIndex; i++) {
        const dot = document.createElement('div');
        dot.className = 'carousel-dot';
        if (i === 0) dot.classList.add('active');
        dot.addEventListener('click', () => this.goToSlide(i));
        this.dotsContainer.appendChild(dot);
      }
    }
  }
  
  bindEvents() {
    this.prevBtn.addEventListener('click', () => this.prevSlide());
    this.nextBtn.addEventListener('click', () => this.nextSlide());
    
    // Touch/swipe support
    let startX = 0;
    let startY = 0;
    
    this.track.addEventListener('touchstart', (e) => {
      startX = e.touches[0].clientX;
      startY = e.touches[0].clientY;
    });
    
    this.track.addEventListener('touchend', (e) => {
      if (!startX || !startY) return;
      
      const endX = e.changedTouches[0].clientX;
      const endY = e.changedTouches[0].clientY;
      const diffX = startX - endX;
      const diffY = startY - endY;
      
      if (Math.abs(diffX) > Math.abs(diffY) && Math.abs(diffX) > 50) {
        if (diffX > 0) {
          this.nextSlide();
        } else {
          this.prevSlide();
        }
      }
      
      startX = 0;
      startY = 0;
    });
  }
  
  prevSlide() {
    if (this.currentIndex > 0) {
      this.currentIndex--;
      this.updateCarousel();
    }
  }
  
  nextSlide() {
    if (this.currentIndex < this.maxIndex) {
      this.currentIndex++;
      this.updateCarousel();
    }
  }
  
  goToSlide(index) {
    this.currentIndex = index;
    this.updateCarousel();
  }
  
  updateCarousel() {
    const itemWidth = this.items[0].offsetWidth + 16; // width + margin
    const translateX = -this.currentIndex * itemWidth;
    this.track.style.transform = `translateX(${translateX}px)`;
    
    this.updateButtons();
    this.updateDots();
  }
  
  updateButtons() {
    this.prevBtn.disabled = this.currentIndex === 0;
    this.nextBtn.disabled = this.currentIndex === this.maxIndex;
  }
  
  updateDots() {
    if (this.dotsContainer) {
      const dots = this.dotsContainer.querySelectorAll('.carousel-dot');
      dots.forEach((dot, index) => {
        dot.classList.toggle('active', index === this.currentIndex);
      });
    }
  }
  
  startAutoSlide() {
    setInterval(() => {
      if (this.currentIndex < this.maxIndex) {
        this.nextSlide();
      } else {
        this.currentIndex = 0;
        this.updateCarousel();
      }
    }, 5000); // Auto-slide every 5 seconds
  }
}

// Initialize page when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
  // Add enhanced hover effect for auditorium cards
  const auditoriumCards = document.querySelectorAll('.auditorium-card');
  auditoriumCards.forEach(card => {
    card.addEventListener('mouseenter', () => {
      card.style.transform = 'translateY(-8px)';
      card.style.boxShadow = '0 8px 24px rgba(37,99,235,0.2)';
      card.style.borderColor = 'var(--brand)';
    });
    card.addEventListener('mouseleave', () => {
      card.style.transform = 'translateY(0)';
      card.style.boxShadow = '0 4px 12px rgba(0,0,0,0.1)';
      card.style.borderColor = 'var(--border)';
    });
  });
});

// Lightweight poster preview overlay
let posterOverlay;
function ensureOverlay() {
  if (!posterOverlay) {
    posterOverlay = document.createElement('div');
    posterOverlay.style.position = 'fixed';
    posterOverlay.style.top = '0';
    posterOverlay.style.left = '0';
    posterOverlay.style.width = '100vw';
    posterOverlay.style.height = '100vh';
    posterOverlay.style.background = 'rgba(0,0,0,.6)';
    posterOverlay.style.display = 'none';
    posterOverlay.style.alignItems = 'center';
    posterOverlay.style.justifyContent = 'center';
    posterOverlay.style.zIndex = '1500';
    const img = document.createElement('img');
    img.style.maxWidth = '86vw';
    img.style.maxHeight = '86vh';
    img.style.borderRadius = '14px';
    img.style.boxShadow = '0 20px 60px rgba(0,0,0,.45)';
    posterOverlay.appendChild(img);
    posterOverlay.addEventListener('mouseenter', () => hidePoster());
    posterOverlay.addEventListener('click', () => hidePoster());
    document.body.appendChild(posterOverlay);
  }
}
function showPoster(src) {
  ensureOverlay();
  const img = posterOverlay.querySelector('img');
  img.src = src;
  posterOverlay.style.display = 'flex';
}
function hidePoster() {
  if (posterOverlay) posterOverlay.style.display = 'none';
}
</script>
