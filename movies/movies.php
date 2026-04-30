<?php
session_start();
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../shared/helpers.php';
require_once __DIR__ . '/../shared/breadcrumbs.php';
?>
<?php include __DIR__ . '/../app/header.php'; ?>
<?php 
setPageTitle('Movies');
echo renderBreadcrumbs([
  ['title' => 'Movies']
]);
?>
<style>
  #nextBtn { display: none; }
</style>

  <h1>🎬 Book Movies</h1>

  <!-- Step 1: Select Language -->
  <div class="card lang-wrap">
    <h2>Select Language</h2>
    <div class="lang-buttons">
      <?php 
      // Get languages that have movies available
      $langRes = $conn->query("SELECT DISTINCT l.name FROM languages l 
                              JOIN tableevent m ON l.name = m.category 
                              ORDER BY l.name");
      $hasLanguages = false;
      if ($langRes === false) {
        // Fallback: derive from tableevent when languages table or join fails
        $langRes = $conn->query("SELECT DISTINCT category AS name FROM tableevent WHERE category IS NOT NULL AND category <> '' ORDER BY category");
      }

      if ($langRes) {
        while($lang = $langRes->fetch_assoc()) {
          echo "<button type='button' class='lang-btn' data-lang='" . htmlspecialchars($lang['name']) . "'>" . htmlspecialchars($lang['name']) . "</button>";
          $hasLanguages = true;
        }
      }
      
      if (!$hasLanguages) {
        echo "<div style='text-align: center; padding: 20px; color: var(--muted);'>
                <p>No movies available in any language.</p>
                <p style='font-size: 12px;'>Please contact admin to add movies and languages.</p>
              </div>";
      }
      ?>
    </div>
  </div>

  <!-- Next Button -->
  <br>
  <button id="nextBtn" class="btn" onclick="goToMovies()">Next →</button>

  <script>
    let selectedLang = "";

    const buttons = document.querySelectorAll('.lang-btn');
    buttons.forEach(btn => {
      btn.addEventListener('click', () => {
        buttons.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        selectedLang = btn.getAttribute('data-lang');
        document.getElementById('nextBtn').style.display = 'inline-block';
      });
    });

    function goToMovies() {
      if (!selectedLang) {
        alert("Please select a language first.");
        return;
      }
      // Go to new page with selected language
      window.location.href = "movies_list.php?lang=" + encodeURIComponent(selectedLang);
    }
  </script>

<?php include __DIR__ . '/../app/footer.php'; ?>
