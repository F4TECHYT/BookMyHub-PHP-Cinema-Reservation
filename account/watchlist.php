<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';
require_once __DIR__ . '/../shared/breadcrumbs.php';
requireLogin();

// Auto-mark all watchlist items as viewed when visiting this page
$userId = $_SESSION['user_id'];
$viewStmt = $conn->prepare("UPDATE tablewishlist SET viewed_at = NOW() WHERE user_id = ? AND viewed_at IS NULL");
if ($viewStmt) {
    $viewStmt->bind_param('i', $userId);
    $viewStmt->execute();
    $viewStmt->close();
}
?>
<?php include __DIR__ . '/../app/header.php'; ?>
<?php 
setPageTitle('My Watchlist');
echo renderBreadcrumbs([
  ['title' => 'Account', 'url' => 'account.php'],
  ['title' => 'Watchlist']
]);
?>

<h1>❤️ My Watchlist</h1>

<div class="card">
  <p>Save movies you want to watch later. Click the wishlist icon on any movie to add it here.</p>
  
  <div id="watchlistGrid" style="display: flex; flex-wrap: wrap; gap: 16px; margin-top: 20px;">
    <!-- Watchlist items will be loaded here -->
  </div>
  
  <div id="emptyWatchlist" style="text-align: center; padding: 40px; color: var(--muted); display: none;">
    <div style="font-size: 48px; margin-bottom: 16px; opacity: 0.3;">❤️</div>
    <p>Your watchlist is empty. Start adding movies you want to watch!</p>
    <a href="../movies/movies.php" class="btn" style="margin-top: 16px;">Browse Movies</a>
  </div>
</div>

<script>
const isLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;

async function loadWatchlist() {
  const grid = document.getElementById('watchlistGrid');
  const empty = document.getElementById('emptyWatchlist');
  let items = [];
  if (isLoggedIn) {
    try {
      const res = await fetch('api_watchlist.php');
      const data = await res.json();
      if (data.status === 'success') items = data.items || [];
    } catch(e) {}
  }
  if (!isLoggedIn || items.length === 0) {
    // Fallback to localStorage
    try { items = JSON.parse(localStorage.getItem('watchlist') || '[]'); } catch(e) { items = []; }
  }

  if (!Array.isArray(items) || items.length === 0) {
    grid.style.display = 'none';
    empty.style.display = 'block';
    return;
  }

  grid.style.display = 'flex';
  empty.style.display = 'none';
  
  // Fetch full movie details including posters
  const movieDetailsPromises = items.map(async (movie) => {
    try {
      const response = await fetch(`get_movie_details.php?id=${movie.id}`);
      const data = await response.json();
      return data.status === 'success' ? data.movie : movie;
    } catch(e) {
      return movie; // Fallback to original data
    }
  });
  
  const moviesWithDetails = await Promise.all(movieDetailsPromises);
  
  grid.innerHTML = moviesWithDetails.map(movie => {
    const poster = movie.poster ? `../public/${movie.poster.replace(/^\/+/, '')}` : '';
    const posterBg = poster ? `background: url('${poster}') center/cover no-repeat;` : 'background: linear-gradient(135deg, #e5e7eb, #f3f4f6);';
    
    return `
      <div style="width: 180px; text-align: center;">
        <div style="position: relative; width: 180px; height: 240px; ${posterBg} border-radius: 10px; margin: 0 auto 10px;">
          <button onclick="removeFromWatchlist(${movie.id}, '${(movie.title || 'Movie').replace(/'/g, "\\'")}')" 
                  style="position: absolute; top: 8px; right: 8px; background: #ef4444; border: 1px solid #dc2626; border-radius: 50%; padding: 6px; cursor: pointer;">
            <img src="../public/assets/wishlist.png" alt="Remove" style="width: 16px; height: 16px; filter: brightness(0) invert(1);" />
          </button>
        </div>
        <h3 style="margin: 8px 0; font-size: 15px;">${movie.title || 'Movie'}</h3>
        <p style="color: var(--muted); font-size: 13px; margin: 4px 0;">${movie.language || ''}</p>
        <a href="../movies/seats.php?movie_id=${movie.id}" class="btn" style="margin-top: 8px; padding: 8px 16px; font-size: 13px; display: inline-block;">Book Now</a>
      </div>
    `;
  }).join('');
}

async function removeFromWatchlist(movieId, movieTitle) {
  if (isLoggedIn) {
    try {
      await fetch('api_watchlist.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action:'remove', movie_id: movieId }) });
    } catch(e) {}
  }
  try {
    const watchlist = JSON.parse(localStorage.getItem('watchlist') || '[]');
    const updated = watchlist.filter(m => m.id !== movieId);
    localStorage.setItem('watchlist', JSON.stringify(updated));
  } catch(e) {}
  loadWatchlist();
  if (movieTitle) {
    showToast(`"${movieTitle}" removed from watchlist`, 'info');
  } else {
    showToast('Removed from watchlist', 'info');
  }
}

loadWatchlist();
</script>

<?php include __DIR__ . '/../app/footer.php'; ?>
