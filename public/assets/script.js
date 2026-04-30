// Mobile menu toggle
function toggleSidebar() {
  const sidebar = document.querySelector('.sidebar');
  if (!sidebar) return;
  sidebar.classList.toggle('open');
}

// Modal helpers (if needed globally)
function openModal(id) {
  const el = document.getElementById(id);
  if (el) el.style.display = 'flex';
}
function closeModal(id) {
  const el = document.getElementById(id);
  if (el) el.style.display = 'none';
}

// Close modal on backdrop click
window.addEventListener('click', function (event) {
  if (event.target.classList && event.target.classList.contains('modal')) {
    event.target.style.display = 'none';
  }
});

// Professional toast notification system
window.showToast = function(message, type = 'info', duration = 3000) {
  const toast = document.createElement('div');
  toast.className = `toast ${type}`;
  toast.textContent = message;
  
  document.body.appendChild(toast);
  
  // Trigger animation
  setTimeout(() => toast.classList.add('show'), 100);
  
  // Auto remove
  setTimeout(() => {
    toast.classList.remove('show');
    setTimeout(() => {
      if (toast.parentNode) {
        toast.parentNode.removeChild(toast);
      }
    }, 300);
  }, duration);
};

// Professional error handling
window.handleError = function(error, context = '') {
  console.error(`Error in ${context}:`, error);
  
  let message = 'Something went wrong. Please try again.';
  
  if (error.message) {
    message = error.message;
  } else if (typeof error === 'string') {
    message = error;
  }
  
  showToast(message, 'error');
};

// Loading state management
window.setLoading = function(element, loading = true) {
  if (loading) {
    element.classList.add('loading');
    element.disabled = true;
  } else {
    element.classList.remove('loading');
    element.disabled = false;
  }
};

// Form validation helpers
window.validateForm = function(form) {
  let isValid = true;
  const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
  
  inputs.forEach(input => {
    const errorElement = input.parentNode.querySelector('.form-error');
    
    if (!input.value.trim()) {
      input.classList.add('error');
      if (errorElement) {
        errorElement.textContent = 'This field is required';
        errorElement.style.display = 'block';
      }
      isValid = false;
    } else {
      input.classList.remove('error');
      if (errorElement) {
        errorElement.style.display = 'none';
      }
    }
  });
  
  return isValid;
};

// Professional API call wrapper
window.apiCall = async function(url, options = {}) {
  try {
    const response = await fetch(url, {
      headers: {
        'Content-Type': 'application/json',
        ...options.headers
      },
      ...options
    });
    
    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }
    
    const data = await response.json();
    return data;
  } catch (error) {
    handleError(error, 'API Call');
    throw error;
  }
};

// Watchlist: toggle add/remove with server API + localStorage mirror
window.toggleWatchlist = async function(movieId, title, language){
  const key = 'watchlist';
  let list = [];
  try { list = JSON.parse(localStorage.getItem(key) || '[]'); } catch(e) { list = []; }
  const exists = list.some(m => m.id === movieId);
  const action = exists ? 'remove' : 'add';

  // Attempt server update if logged in (silently ignore failures)
  try {
    await fetch('../account/api_watchlist.php', {
      method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action, movie_id: movieId })
    });
  } catch(e) {}

  // Update local storage and toast
  try {
    if (exists) {
      list = list.filter(m => m.id !== movieId);
      localStorage.setItem(key, JSON.stringify(list));
      showToast(`"${title}" removed from watchlist`, 'info');
      
      // Update icon color for this movie
      updateWatchlistIcon(movieId, false);
    } else {
      list.push({ id: movieId, title, language });
      localStorage.setItem(key, JSON.stringify(list));
      showToast(`"${title}" added to watchlist`, 'success');
      
      // Update icon color for this movie
      updateWatchlistIcon(movieId, true);
    }
  } catch(e) {
    handleError(e, 'toggleWatchlist');
  }
}

// Update watchlist icon appearance
window.updateWatchlistIcon = function(movieId, isInWatchlist) {
  // Try both string and number versions of the ID
  const movieIdStr = String(movieId);
  const movieIdNum = parseInt(movieId);
  
  const movieCard = document.querySelector(`[data-movie-id="${movieIdStr}"]`) || 
                    document.querySelector(`[data-movie-id="${movieIdNum}"]`);
  if (!movieCard) return;
  
  const button = movieCard.querySelector('button.watchlist-btn') ||
                 movieCard.querySelector('button[onclick*="toggleWatchlist"]');
  if (!button) return;
  
  if (isInWatchlist) {
    button.style.background = '#ef4444'; // Red background
    button.style.borderColor = '#dc2626';
    const img = button.querySelector('img');
    if (img) {
      img.style.filter = 'brightness(0) invert(1)'; // White icon
      img.style.opacity = '1';
    }
  } else {
    button.style.background = 'rgba(255,255,255,0.9)'; // White background
    button.style.borderColor = 'var(--border)';
    const img = button.querySelector('img');
    if (img) {
      img.style.filter = 'none'; // Original icon color
      img.style.opacity = '1';
    }
  }
}

// Initialize watchlist icons on page load
window.initWatchlistIcons = function() {
  const key = 'watchlist';
  let list = [];
  try { list = JSON.parse(localStorage.getItem(key) || '[]'); } catch(e) { list = []; }
  
  // Update icons for all movies in watchlist
  list.forEach(movie => {
    if (movie && movie.id) {
      updateWatchlistIcon(movie.id, true);
    }
  });
  
  // Also check all buttons and update their state
  document.querySelectorAll('button.watchlist-btn').forEach(btn => {
    const movieId = parseInt(btn.getAttribute('data-movie-id'));
    if (!movieId) return;
    
    // Check if this movie is in the watchlist
    const isInWatchlist = list.some(m => {
      return parseInt(m.id) === movieId || String(m.id) === String(movieId);
    });
    
    if (isInWatchlist) {
      updateWatchlistIcon(movieId, true);
    } else {
      updateWatchlistIcon(movieId, false);
    }
  });
}

