<?php
session_start();
require_once __DIR__ . '/../app/db.php';
if (!isset($_GET['lang'])) {
  die("Language not selected.");
}
$lang = trim($_GET['lang']);

// Get all available dates for movies in this language
$dateStmt = $conn->prepare("SELECT DISTINCT ms.show_date FROM movie_shows ms 
                       JOIN tableevent m ON ms.event_id = m.event_id 
                       WHERE m.category = ? AND ms.show_date >= CURDATE() 
                       ORDER BY ms.show_date ASC");
if ($dateStmt) {
  $dateStmt->bind_param('s', $lang);
  $dateStmt->execute();
  $dateRes = $dateStmt->get_result();
  $availableDates = [];
  while ($row = $dateRes->fetch_assoc()) {
    $availableDates[] = $row['show_date'];
  }
  $dateStmt->close();
} else {
  $availableDates = [];
}

// If no dates found, provide sample dates for the next 7 days
if (empty($availableDates)) {
  for ($i = 0; $i < 7; $i++) {
    $date = date('Y-m-d', strtotime("+$i days"));
    $availableDates[] = $date;
  }
}

$movieStmt = $conn->prepare("SELECT event_id AS id, event_name AS title, category AS language, event_image AS poster FROM tableevent WHERE category = ?");
$movieStmt->bind_param('s', $lang);
$movieStmt->execute();
$res = $movieStmt->get_result();
?>
<?php include __DIR__ . '/../app/header.php'; ?>
<style>
  /* uses shared classes */
</style>

<h1>🎬 Movies in <?php echo $lang; ?></h1>

<?php
if ($res->num_rows == 0) {
  echo "<p>No movies available in this language.</p>";
} else {
  echo "<div class='grid' id='moviesGrid' style=\"display:flex; flex-wrap:wrap; gap:12px; align-items:flex-start;\">";
  $wlIcon = $assetBase . 'assets/wishlist.png';
  while ($row = $res->fetch_assoc()) {
    $poster = isset($row['poster']) && $row['poster'] !== '' ? "../public/" . ltrim($row['poster'], '/') : '';
    $movieId = intval($row['id']);
    echo "<div class='movie-card' data-movie-id='{$movieId}' style=\"overflow:hidden; width:160px; text-align:center; margin:0 8px 16px;\">";
    if ($poster) {
      echo '<div style="position:relative; width:160px; height:200px; background:url(\'' . htmlspecialchars($poster, ENT_QUOTES, 'UTF-8') . '\') center/cover no-repeat; border-radius:10px; margin:0 auto 10px;">'
        . '<button type="button" class="watchlist-btn" data-movie-id="' . $movieId . '" data-movie-title="' . htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8') . '" data-movie-lang="' . htmlspecialchars($row['language'], ENT_QUOTES, 'UTF-8') . '" style="position:absolute; top:8px; right:8px; width:32px; height:32px; background:rgba(255,255,255,0.9); border:1px solid var(--border); border-radius:50%; padding:0; cursor:pointer; display:flex; align-items:center; justify-content:center; box-shadow:0 2px 6px rgba(0,0,0,0.2); transition:all 0.3s ease;">
            <img src="' . htmlspecialchars($wlIcon, ENT_QUOTES, 'UTF-8') . '" alt="Wishlist" style="width:18px; height:18px; object-fit:contain;" />
          </button>'
        . '</div>';
    } else {
      echo '<div style="position:relative; width:160px; height:200px; background: linear-gradient(135deg, #e5e7eb, #f3f4f6); border-radius:10px; margin:0 auto 10px;">'
        . '<button type="button" class="watchlist-btn" data-movie-id="' . $movieId . '" data-movie-title="' . htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8') . '" data-movie-lang="' . htmlspecialchars($row['language'], ENT_QUOTES, 'UTF-8') . '" style="position:absolute; top:8px; right:8px; width:32px; height:32px; background:rgba(255,255,255,0.9); border:1px solid var(--border); border-radius:50%; padding:0; cursor:pointer; display:flex; align-items:center; justify-content:center; box-shadow:0 2px 6px rgba(0,0,0,0.2); transition:all 0.3s ease;">
            <img src="' . htmlspecialchars($wlIcon, ENT_QUOTES, 'UTF-8') . '" alt="Wishlist" style="width:18px; height:18px; object-fit:contain;" />
          </button>'
        . '</div>';
    }
    echo "<h3 style=\"margin:6px 0;\">{$row['title']}</h3>";
    echo "<div style=\"display:flex; gap:6px; justify-content:center;\">";
    echo "<button class=\"btn\" style=\"padding:6px 10px; font-size:12px;\" onclick=\"goToSeats({$row['id']})\">Book</button>";
    echo "</div>";
    echo "</div>";
  }
  echo "</div>";
}
?>

<script>
// Version 2.0 - ES5 Compatible
function goToSeats(movieId){
  window.location.href = 'seats.php?movie_id=' + movieId;
}

// Ensure toggleWatchlist is defined (will be overridden by script.js if it loads)
if (typeof window.toggleWatchlist === 'undefined') {
  window.toggleWatchlist = function(movieId, title, language) {
    var key = 'watchlist';
    var list = [];
    try { 
      list = JSON.parse(localStorage.getItem(key) || '[]'); 
    } catch(e) { 
      list = []; 
    }
    
    var exists = list.some(function(m) { return m.id === movieId; });
    var action = exists ? 'remove' : 'add';

    // Attempt server update if logged in
    fetch('../account/api_watchlist.php', {
      method:'POST', 
      headers:{'Content-Type':'application/json'}, 
      body: JSON.stringify({ action: action, movie_id: movieId })
    }).catch(function(e) {
      // Silent fail - using localStorage only
    });

    // Update local storage
    try {
      if (exists) {
        list = list.filter(function(m) { return m.id !== movieId; });
        localStorage.setItem(key, JSON.stringify(list));
        showToastLocal('"' + title + '" removed from watchlist', 'info');
        updateWatchlistIconLocal(movieId, false);
      } else {
        list.push({ id: movieId, title: title, language: language });
        localStorage.setItem(key, JSON.stringify(list));
        showToastLocal('"' + title + '" added to watchlist', 'success');
        updateWatchlistIconLocal(movieId, true);
      }
    } catch(e) {
      console.error('Watchlist error:', e);
    }
  };
}

// Local toast function
function showToastLocal(message, type) {
  type = type || 'info';
  if (typeof window.showToast === 'function') {
    window.showToast(message, type);
    return;
  }
  
  var toast = document.createElement('div');
  toast.className = 'toast ' + type + ' show';
  toast.textContent = message;
  toast.style.cssText = 'position:fixed;top:20px;right:20px;padding:14px 20px;border-radius:8px;color:white;z-index:1001;min-width:250px;box-shadow:0 4px 12px rgba(0,0,0,0.15);';
  
  if (type === 'success') {
    toast.style.background = 'linear-gradient(135deg, #10b981 0%, #059669 100%)';
  } else if (type === 'error') {
    toast.style.background = 'linear-gradient(135deg, #ef4444 0%, #dc2626 100%)';
  } else {
    toast.style.background = 'linear-gradient(135deg, #3b82f6 0%, #2563eb 100%)';
  }
  
  document.body.appendChild(toast);
  
  setTimeout(function() {
    toast.remove();
  }, 3000);
}

// Local icon update function
function updateWatchlistIconLocal(movieId, isInWatchlist) {
  if (typeof window.updateWatchlistIcon === 'function') {
    window.updateWatchlistIcon(movieId, isInWatchlist);
    return;
  }
  
  // Try both string and number versions of the ID
  var movieIdStr = String(movieId);
  var movieIdNum = parseInt(movieId);
  
  var movieCard = document.querySelector('[data-movie-id="' + movieIdStr + '"]') || 
                  document.querySelector('[data-movie-id="' + movieIdNum + '"]');
  if (!movieCard) return;
  
  var button = movieCard.querySelector('button.watchlist-btn');
  if (!button) return;
  
  if (isInWatchlist) {
    button.style.background = '#ef4444';
    button.style.borderColor = '#dc2626';
    var img = button.querySelector('img');
    if (img) {
      img.style.filter = 'brightness(0) invert(1)';
      img.style.opacity = '1';
    }
  } else {
    button.style.background = 'rgba(255,255,255,0.9)';
    button.style.borderColor = 'var(--border)';
    var img = button.querySelector('img');
    if (img) {
      img.style.filter = 'none';
      img.style.opacity = '1';
    }
  }
}

// Initialize watchlist icons
function initWatchlistIconsLocal() {
  if (typeof window.initWatchlistIcons === 'function') {
    window.initWatchlistIcons();
    return;
  }
  
  var key = 'watchlist';
  var list = [];
  try { 
    list = JSON.parse(localStorage.getItem(key) || '[]'); 
  } catch(e) { 
    list = []; 
  }
  
  // Update icons for all movies in watchlist
  list.forEach(function(movie) {
    if (movie && movie.id) {
      updateWatchlistIconLocal(movie.id, true);
    }
  });
  
  // Also check all buttons and update their state
  document.querySelectorAll('button.watchlist-btn').forEach(function(btn) {
    var movieId = parseInt(btn.getAttribute('data-movie-id'));
    if (!movieId) return;
    
    // Check if this movie is in the watchlist
    var isInWatchlist = list.some(function(m) {
      return parseInt(m.id) === movieId || String(m.id) === String(movieId);
    });
    
    if (isInWatchlist) {
      updateWatchlistIconLocal(movieId, true);
    } else {
      updateWatchlistIconLocal(movieId, false);
    }
  });
}

// Initialize on load
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', function() {
    setTimeout(initWatchlistIconsLocal, 50);
  });
} else {
  setTimeout(initWatchlistIconsLocal, 50);
}

// Also try after multiple delays to catch late-loaded items
setTimeout(initWatchlistIconsLocal, 100);
setTimeout(initWatchlistIconsLocal, 300);
setTimeout(initWatchlistIconsLocal, 500);

// Add event listeners to watchlist buttons
document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('button.watchlist-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
      var movieId = parseInt(btn.getAttribute('data-movie-id'));
      var title = btn.getAttribute('data-movie-title');
      var language = btn.getAttribute('data-movie-lang');
      if (movieId && title && language) {
        toggleWatchlist(movieId, title, language);
      }
    });
  });
});

// Also attach after a delay to catch dynamically loaded items
setTimeout(function() {
  document.querySelectorAll('button.watchlist-btn').forEach(function(btn) {
    if (!btn.hasAttribute('data-listener-attached')) {
      btn.setAttribute('data-listener-attached', 'true');
      btn.addEventListener('click', function() {
        var movieId = parseInt(btn.getAttribute('data-movie-id'));
        var title = btn.getAttribute('data-movie-title');
        var language = btn.getAttribute('data-movie-lang');
        if (movieId && title && language) {
          toggleWatchlist(movieId, title, language);
        }
      });
    }
  });
}, 200);
</script>

<?php if (isset($movieStmt)) { $movieStmt->close(); } include __DIR__ . '/../app/footer.php'; ?>
