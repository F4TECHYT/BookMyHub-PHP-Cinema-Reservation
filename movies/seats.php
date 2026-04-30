<?php
session_start();
require_once __DIR__ . '/../app/db.php';

if (!isset($_GET['movie_id'])) {
    die("Movie not selected.");
}

$movie_id = intval($_GET['movie_id']);
$selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

// Fetch movie info including price
$stmt = $conn->prepare("SELECT event_name AS title, category AS language, price FROM tableevent WHERE event_id = ? LIMIT 1");
$stmt->bind_param('i', $movie_id);
$stmt->execute();
$movieRes = $stmt->get_result();
$movie = $movieRes ? $movieRes->fetch_assoc() : null;
$stmt->close();
if (!$movie) { die("Movie not found."); }

// Set base price from movie (admin-managed price)
$basePrice = floatval($movie['price'] ?? 150);
// Load available dates for this movie
$availableDates = [];
$stmt = $conn->prepare("SELECT DISTINCT show_date FROM movie_shows WHERE event_id = ? AND show_date >= CURDATE() ORDER BY show_date ASC");
if ($stmt) {
  $stmt->bind_param('i', $movie_id);
  $stmt->execute();
  $dateRes = $stmt->get_result();
  while ($row = $dateRes->fetch_assoc()) { $availableDates[] = $row['show_date']; }
  $stmt->close();
}

// If selected date is not among available, default to first available (if any)
if (!in_array($selected_date, $availableDates) && !empty($availableDates)) {
  $selected_date = $availableDates[0];
}

// Load configured shows (time only) for this movie on the selected date
$availableShows = [];
$stmt = $conn->prepare("SELECT id, show_time FROM movie_shows WHERE event_id = ? AND show_date = ? ORDER BY show_time ASC");
if ($stmt) {
  $stmt->bind_param('is', $movie_id, $selected_date);
  $stmt->execute();
  $showRes = $stmt->get_result();
  while ($row = $showRes->fetch_assoc()) { $availableShows[] = ['id'=>(int)$row['id'], 'time'=>$row['show_time']]; }
  $stmt->close();
}

// Don't create sample shows - use actual admin-configured shows only
?>
<?php include __DIR__ . '/../app/header.php'; ?>
<style>
  body { font-family: 'Inter', Arial, sans-serif; margin: 20px; color: var(--text); background: none; }
  h1 { color: var(--text); }
  .legend { display:flex; gap:14px; align-items:center; margin: 10px 0 6px; font-size:14px; color: var(--muted); }
  .dot { display:inline-block; width:14px; height:14px; border-radius:3px; margin-right:6px; }
  .dot.free { background:#0b1220; border:1px solid var(--border); }
  .dot.selected { background: var(--success); }
  .dot.booked { background: var(--danger); }

  /* Top-view Theater Plan */
  .theater-wrap { margin-top: 10px; background: var(--card); border:1px solid var(--border); border-radius: 14px; padding: 14px; box-shadow: var(--shadow); }
  .screen-arc {
    height: 70px;
    background: radial-gradient(80% 120px at 50% 120px, rgba(59,130,246,.22), rgba(59,130,246,0) 60%);
    border-bottom: 1px dashed var(--border);
    margin: 0 0 8px 0;
  }
  .seating {
    display: grid;
    gap: 10px;
  }
  .row { display: grid; grid-template-columns: auto 1fr auto; align-items: center; gap: 10px; }
  .row-label { color: var(--muted); width: 22px; text-align: center; font-size: 12px; }
  .row-seats { display: grid; grid-auto-flow: column; grid-auto-columns: 40px; gap: 8px; }
  .aisle { width: 18px; }
  .seat { width: 40px; height: 40px; background: var(--card); text-align: center; line-height: 40px; border-radius: 10px; cursor: pointer; border:1px solid var(--border); transition: transform .06s ease, box-shadow .2s ease; }
  .seat:hover { box-shadow: 0 8px 16px rgba(59,130,246,.18); }
  .seat.selected { background: linear-gradient(135deg, var(--success) 0%, #16a34a 100%); color: #fff; border-color: rgba(34,197,94,.6); box-shadow: 0 10px 22px rgba(34,197,94,.28); }
  .seat.booked { background: linear-gradient(135deg, var(--danger) 0%, #b91c1c 100%); color:#fff; cursor: not-allowed; opacity: .9; }
  .section-title { margin: 10px 0 0; color: var(--muted); font-weight: 600; font-size: 12px; letter-spacing: .06em; }
  
  /* Class Separators */
  .class-separator {
    margin: 16px 0 12px 0;
    padding: 8px 12px;
    background: linear-gradient(90deg, rgba(59,130,246,0.08) 0%, rgba(59,130,246,0.02) 100%);
    border-left: 3px solid var(--brand);
    border-radius: 4px;
    font-weight: 600;
    font-size: 13px;
    color: var(--text);
    display: flex;
    align-items: center;
    gap: 8px;
  }
  .class-separator .price-tag {
    margin-left: auto;
    background: var(--brand);
    color: white;
    padding: 2px 10px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
  }
  .sticky-summary { position: sticky; top: 70px; align-self: start; background: var(--card); border:1px solid var(--border); border-radius: 12px; padding: 14px; min-width: 220px; }
  .price-box { margin-top: 8px; font-size: 16px; }
  button { margin-top: 12px; }
  button:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    background: var(--muted) !important;
  }

  /* removed forward button for cleaner UI */
</style>

<div style="display:grid; grid-template-columns: 1fr 260px; gap: 18px; align-items:flex-start;">
  <div>
    <h1>🎬 <?php echo $movie['title']; ?> (<?php echo $movie['language']; ?>)</h1>
    
    <?php if (empty($availableDates)): ?>
    <div style="background: #fef3c7; border: 2px solid #f59e0b; color: #92400e; padding: 16px; border-radius: 8px; margin-bottom: 20px;">
      <div style="display: flex; align-items: start; gap: 12px;">
        <span style="font-size: 24px;">⚠️</span>
        <div style="flex: 1;">
          <h3 style="margin: 0 0 8px 0; font-size: 16px; font-weight: 700;">No Shows Available</h3>
          <p style="margin: 0;">The admin has not yet configured any show dates and times for this movie. Please check back later or contact the theater.</p>
        </div>
      </div>
    </div>
    <?php endif; ?>
    
    <div class="card" style="margin:12px 0; padding:12px; display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
      <div style="font-weight:600;">Select Date</div>
      <select id="dateSelect"></select>
      <div style="font-weight:600; margin-left:12px;">Time</div>
      <select id="timeSelect"></select>
      <div style="margin-left:12px; font-weight:600;">Seats</div>
      <select id="seatCountSelect">
        <option value="1">1</option>
        <option value="2">2</option>
        <option value="3">3</option>
        <option value="4">4</option>
        <option value="5">5</option>
        <option value="6">6</option>
        <option value="7">7</option>
        <option value="8">8</option>
        <option value="9">9</option>
        <option value="10">10</option>
      </select>
      <div id="seatHint" style="color: var(--muted); font-size:12px;">Select up to 1 seat</div>
    </div>
    <div class="legend">
      <span><span class="dot free"></span>Available</span>
      <span><span class="dot selected"></span>Selected</span>
      <span><span class="dot booked"></span>Booked</span>
    </div>
    
    <!-- Seat Class Pricing Legend -->
    <div style="background: #f8fafc; border: 1px solid var(--border); border-radius: 8px; padding: 12px; margin: 12px 0; font-size: 13px;">
      <div style="font-weight: 600; margin-bottom: 8px; color: var(--text);">💺 Seat Classes & Pricing</div>
      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 8px;">
        <div><strong style="color: #dc2626;">Row A:</strong> Premium <span style="color: var(--muted);">(₹<?php echo $basePrice + 200; ?>)</span></div>
        <div><strong style="color: #ea580c;">Rows B-D:</strong> Gold <span style="color: var(--muted);">(₹<?php echo $basePrice + 150; ?>)</span></div>
        <div><strong style="color: #0891b2;">Rows E-G:</strong> Silver <span style="color: var(--muted);">(₹<?php echo $basePrice + 100; ?>)</span></div>
        <div><strong style="color: #16a34a;">Rows H-N:</strong> Ordinary <span style="color: var(--muted);">(₹<?php echo $basePrice + 50; ?>)</span></div>
      </div>
      <div style="margin-top: 8px; font-size: 11px; color: var(--muted);">
        <strong>Show Base Price:</strong> ₹<?php echo $basePrice; ?> • <strong>Class Add-ons:</strong> +₹50 (Ordinary), +₹100 (Silver), +₹150 (Gold), +₹200 (Premium)
      </div>
    </div>
    
    <div class="theater-wrap">
      <div class="screen-arc"></div>
      <div class="seating" id="seating"></div>
      <div class="section-title">Front • Better View</div>
    </div>
  </div>
  <div class="sticky-summary">
    <div><b>Show:</b> <span id="selShow">Not selected</span></div>
    <div class="price-box">
      Selected Seats: <span id="count">0</span> (<span id="remaining">1</span> remaining)<br>
      Total Price: ₹<span id="total">0</span>
    </div>
    <button id="confirmBtn" class="btn" style="width:100%; margin-top:12px;" onclick="confirmBooking()" disabled>Confirm Booking</button>
  </div>
</div>

<script>
let selectedSeats = [];
let movieId = <?php echo $movie_id; ?>;
let selectedDate = '<?php echo $selected_date; ?>';
let availableDates = <?php echo json_encode($availableDates); ?>;
let availableShows = <?php echo json_encode($availableShows); ?>;
let selectedShowId = 0;
let selectedTime = '';
let seatLimit = 1;

// Convert 24-hour time to 12-hour format with AM/PM
function formatTime12Hour(time24) {
  if (!time24) return '';
  
  // Handle HH:MM:SS or HH:MM format
  const parts = time24.split(':');
  let hours = parseInt(parts[0], 10);
  const minutes = parts[1];
  
  const ampm = hours >= 12 ? 'PM' : 'AM';
  hours = hours % 12;
  hours = hours ? hours : 12; // 0 should be 12
  
  return hours + ':' + minutes + ' ' + ampm;
}

// Base price from admin-managed movie price (per show)
const basePrice = <?php echo $basePrice; ?>;

// Seat class pricing = Base Price + Class Tier
// Ordinary Class: Base + ₹50
// Silver Class: Base + ₹100
// Gold Class: Base + ₹150
// Premium Class: Base + ₹200
const rowPrice = {
  'A': basePrice + 200,  // Premium Class (Base + ₹200)
  'B': basePrice + 150, 'C': basePrice + 150, 'D': basePrice + 150,  // Gold Class (Base + ₹150)
  'E': basePrice + 100, 'F': basePrice + 100, 'G': basePrice + 100,  // Silver Class (Base + ₹100)
  'H': basePrice + 50, 'I': basePrice + 50, 'J': basePrice + 50, 'K': basePrice + 50, 'L': basePrice + 50, 'M': basePrice + 50, 'N': basePrice + 50  // Ordinary Class (Base + ₹50)
};

// Layout definition: seat count per row plus aisles after certain indices
const rows = [
  { label: 'A', cols: 14, aislesAfter: [4, 10] },
  { label: 'B', cols: 14, aislesAfter: [4, 10] },
  { label: 'C', cols: 14, aislesAfter: [4, 10] },
  { label: 'D', cols: 14, aislesAfter: [4, 10] },
  { label: 'E', cols: 14, aislesAfter: [4, 10] },
  { label: 'F', cols: 14, aislesAfter: [4, 10] },
  { label: 'G', cols: 14, aislesAfter: [4, 10] },
  { label: 'H', cols: 14, aislesAfter: [4, 10] },
  { label: 'I', cols: 14, aislesAfter: [4, 10] },
  { label: 'J', cols: 14, aislesAfter: [4, 10] },
  { label: 'K', cols: 14, aislesAfter: [4, 10] },
  { label: 'L', cols: 14, aislesAfter: [4, 10] },
  { label: 'M', cols: 14, aislesAfter: [4, 10] },
  { label: 'N', cols: 14, aislesAfter: [4, 10] }
];

function loadSeating() {
  if (selectedShowId === 0) return;
  
  fetch("seats_booked.php?movie_id=" + movieId + "&show_id=" + selectedShowId)
    .then(res => { if (!res.ok) throw new Error('Failed to load booked seats'); return res.json(); })
    .then(booked => {
      if (!Array.isArray(booked)) booked = [];
      console.log("Booked seats received:", booked);
      const seating = document.getElementById('seating');
      seating.innerHTML = ''; // Clear existing seats
      
      rows.forEach((r, index) => {
        // Add class separator before certain rows
        if (r.label === 'A') {
          const sep = document.createElement('div');
          sep.className = 'class-separator';
          sep.innerHTML = `<span>💎 Premium Class</span><span class="price-tag">₹${basePrice + 200}</span>`;
          seating.appendChild(sep);
        } else if (r.label === 'B') {
          const sep = document.createElement('div');
          sep.className = 'class-separator';
          sep.innerHTML = `<span>🥇 Gold Class</span><span class="price-tag">₹${basePrice + 150}</span>`;
          seating.appendChild(sep);
        } else if (r.label === 'E') {
          const sep = document.createElement('div');
          sep.className = 'class-separator';
          sep.innerHTML = `<span>🥈 Silver Class</span><span class="price-tag">₹${basePrice + 100}</span>`;
          seating.appendChild(sep);
        } else if (r.label === 'H') {
          const sep = document.createElement('div');
          sep.className = 'class-separator';
          sep.innerHTML = `<span>🎫 Ordinary Class</span><span class="price-tag">₹${basePrice + 50}</span>`;
          seating.appendChild(sep);
        }
        
        const rowEl = document.createElement('div');
        rowEl.className = 'row';
        const left = document.createElement('div'); left.className = 'row-label'; left.textContent = r.label;
        const right = document.createElement('div'); right.className = 'row-label'; right.textContent = r.label;
        const seatsWrap = document.createElement('div'); seatsWrap.className = 'row-seats';
        for (let i = 1; i <= r.cols; i++) {
          const seatNum = `${r.label}${String(i).padStart(2,'0')}`;
          const seat = document.createElement('div');
          seat.className = 'seat';
          seat.title = `Row ${r.label} • Seat ${i} • ₹${rowPrice[r.label] || (basePrice + 50)}`;
          seat.textContent = String(i).padStart(2,'0');
          if (booked.includes(seatNum)) seat.classList.add('booked');
          seat.onclick = () => toggleSeat(seat, seatNum);
          seatsWrap.appendChild(seat);
          if (r.aislesAfter.includes(i)) {
            const aisle = document.createElement('div');
            aisle.className = 'aisle';
            seatsWrap.appendChild(aisle);
          }
        }
        rowEl.appendChild(left); rowEl.appendChild(seatsWrap); rowEl.appendChild(right);
        seating.appendChild(rowEl);
      });
    })
    .catch(() => {
      // Graceful fallback: still render seating without booked marks
      const seating = document.getElementById('seating');
      seating.innerHTML = ''; // Clear existing seats
      rows.forEach(r => {
        // Add class separator before certain rows
        if (r.label === 'A') {
          const sep = document.createElement('div');
          sep.className = 'class-separator';
          sep.innerHTML = `<span>💎 Premium Class</span><span class="price-tag">₹${basePrice + 200}</span>`;
          seating.appendChild(sep);
        } else if (r.label === 'B') {
          const sep = document.createElement('div');
          sep.className = 'class-separator';
          sep.innerHTML = `<span>🥇 Gold Class</span><span class="price-tag">₹${basePrice + 150}</span>`;
          seating.appendChild(sep);
        } else if (r.label === 'E') {
          const sep = document.createElement('div');
          sep.className = 'class-separator';
          sep.innerHTML = `<span>🥈 Silver Class</span><span class="price-tag">₹${basePrice + 100}</span>`;
          seating.appendChild(sep);
        } else if (r.label === 'H') {
          const sep = document.createElement('div');
          sep.className = 'class-separator';
          sep.innerHTML = `<span>🎫 Ordinary Class</span><span class="price-tag">₹${basePrice + 50}</span>`;
          seating.appendChild(sep);
        }
        
        const rowEl = document.createElement('div');
        rowEl.className = 'row';
        const left = document.createElement('div'); left.className = 'row-label'; left.textContent = r.label;
        const right = document.createElement('div'); right.className = 'row-label'; right.textContent = r.label;
        const seatsWrap = document.createElement('div'); seatsWrap.className = 'row-seats';
        for (let i = 1; i <= r.cols; i++) {
          const seatNum = `${r.label}${String(i).padStart(2,'0')}`;
          const seat = document.createElement('div');
          seat.className = 'seat';
          seat.title = `Row ${r.label} • Seat ${i} • ₹${rowPrice[r.label] || (basePrice + 50)}`;
          seat.textContent = String(i).padStart(2,'0');
          seat.onclick = () => toggleSeat(seat, seatNum);
          seatsWrap.appendChild(seat);
          if (r.aislesAfter.includes(i)) {
            const aisle = document.createElement('div');
            aisle.className = 'aisle';
            seatsWrap.appendChild(aisle);
          }
        }
        rowEl.appendChild(left); rowEl.appendChild(seatsWrap); rowEl.appendChild(right);
        seating.appendChild(rowEl);
      });
    });
}

function toggleSeat(seat, num) {
  if (seat.classList.contains("booked")) return;
  if (!<?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>) { alert('Please login to select seats.'); return; }
  if (!seat.classList.contains("selected") && selectedSeats.length >= seatLimit) {
    alert('You can select only ' + seatLimit + ' seat' + (seatLimit>1?'s':'') + '.');
    return;
  }
  if (seat.classList.contains("selected")) {
    seat.classList.remove("selected");
    selectedSeats = selectedSeats.filter(s => s !== num);
  } else {
    seat.classList.add("selected");
    selectedSeats.push(num);
  }
  updateSummary();
}

function updateSummary() {
  const total = selectedSeats.reduce((sum, code) => {
    const row = code.charAt(0);
    return sum + (rowPrice[row] || 150);
  }, 0);
  document.getElementById("count").innerText = selectedSeats.length;
  const remain = Math.max(seatLimit - selectedSeats.length, 0);
  const remEl = document.getElementById('remaining'); if (remEl) remEl.innerText = remain;
  document.getElementById("total").innerText = total;
  
  // Enable Confirm Booking button only if date, time, and at least one seat are selected
  const confirmBtn = document.getElementById('confirmBtn');
  const hasDate = selectedDate && selectedDate !== '';
  const hasTime = selectedShowId > 0;
  const hasSeats = selectedSeats.length > 0;
  
  if (hasDate && hasTime && hasSeats) {
    confirmBtn.disabled = false;
  } else {
    confirmBtn.disabled = true;
  }
}

function confirmBooking() {
  if (selectedSeats.length === 0) {
    alert("Please select at least one seat.");
    return;
  }
  if (selectedShowId === 0) { alert('Please select a date and time.'); return; }

  fetch("seats_book.php", {
    method: "POST",
    headers: {"Content-Type": "application/json"},
    body: JSON.stringify({
      movie_id: movieId,
      seats: selectedSeats,
      show_id: selectedShowId
    })
  })
  .then(res => res.json())
  .then(data => {
    if (data.status === "success") {
      if (data.redirect) {
        window.location.href = data.redirect;
      } else {
        alert(data.message);
        location.reload();
      }
    } else {
      alert(data.message);
    }
  });
}

// Populate date and time selects from configured shows
const dateSel = document.getElementById('dateSelect');
const timeSel = document.getElementById('timeSelect');

function populateDates() {
  dateSel.innerHTML = '';
  if (availableDates.length === 0) {
    dateSel.innerHTML = '<option value="">No dates</option>';
    dateSel.disabled = true;
    timeSel.innerHTML = '<option value="">No times</option>';
    timeSel.disabled = true;
    return;
  }
  availableDates.forEach(d => {
    const opt = document.createElement('option');
    opt.value = d; opt.textContent = new Date(d).toLocaleDateString();
    if (d === selectedDate) opt.selected = true;
    dateSel.appendChild(opt);
  });
}

function loadTimesForSelectedDate() {
  timeSel.innerHTML = '';
  timeSel.disabled = false;
  
  if (availableShows.length === 0) {
    timeSel.innerHTML = '<option value="">No shows available for this date</option>';
    timeSel.disabled = true;
    document.getElementById('selShow').textContent = 'No shows available';
    updateSummary(); // Update button state
    return;
  }
  
  // Add time options
  availableShows.forEach(show => {
    const opt = document.createElement('option');
    opt.value = show.id;
    opt.textContent = formatTime12Hour(show.time);
    opt.dataset.time24 = show.time; // Store original time
    timeSel.appendChild(opt);
  });
  
  timeSel.onchange = () => {
    selectedShowId = parseInt(timeSel.value || '0', 10);
    selectedTime = timeSel.options[timeSel.selectedIndex]?.textContent || '';
    
    // Format the selected date for display
    const dateObj = new Date(selectedDate);
    const formattedDate = dateObj.toLocaleDateString(undefined, { 
      weekday: 'short', 
      month: 'short', 
      day: 'numeric' 
    });
    
    document.getElementById('selShow').textContent = formattedDate + (selectedTime ? ' • ' + selectedTime : '');
    
    // Update button state when time changes
    updateSummary();
    
    // Load seating for the selected show
    loadSeating();
  };
  
  // Auto-select first time if available
  if (availableShows.length > 0) {
    timeSel.selectedIndex = 0;
    timeSel.dispatchEvent(new Event('change'));
  }
}

populateDates();
loadTimesForSelectedDate();

// When date changes, fetch times for that date
dateSel.addEventListener('change', async () => {
  selectedDate = dateSel.value;
  selectedShowId = 0;
  selectedSeats = []; // Clear selected seats when date changes
  try {
    const res = await fetch(`seats_booked.php?movie_id=${movieId}&date=${encodeURIComponent(selectedDate)}&times=1`);
    const data = await res.json();
    // Expect { shows: [{id,time}, ...] } when times=1 flag used; fallback to []
    availableShows = Array.isArray(data?.shows) ? data.shows : [];
  } catch(e) {
    availableShows = [];
  }
  loadTimesForSelectedDate();
  updateSummary(); // Update button state when date changes
});

// Seat limit selector
const seatSelect = document.getElementById('seatCountSelect');
const seatHint = document.getElementById('seatHint');
seatSelect.addEventListener('change', () => {
  seatLimit = parseInt(seatSelect.value || '1', 10);
  seatHint.textContent = 'Select up to ' + seatLimit + ' seat' + (seatLimit>1?'s':'');
  // If currently selected exceeds limit, trim extras (last selected first out)
  while (selectedSeats.length > seatLimit) {
    const removed = selectedSeats.pop();
    const node = [...document.querySelectorAll('.seat.selected')].find(el => {
      const row = el.parentElement.previousSibling.textContent; // not reliable; fallback below
      return el.textContent && removed.endsWith(el.textContent.padStart(2,'0'));
    });
    if (node) node.classList.remove('selected');
  }
  updateSummary();
});

</script>

<?php include __DIR__ . '/../app/footer.php'; ?>
