<?php
session_start();
require_once __DIR__ . '/../app/db.php';

$auditoriumId = intval($_GET['id'] ?? 0);

if ($auditoriumId <= 0) {
    die("Invalid auditorium ID");
}

// Get auditorium details
$stmt = $conn->prepare("SELECT auditorium_name FROM tableauditorium WHERE auditorium_id = ?");
$stmt->bind_param('i', $auditoriumId);
$stmt->execute();
$result = $stmt->get_result();
$auditorium = $result->fetch_assoc();
$stmt->close();

if (!$auditorium) {
    die("Auditorium not found");
}

// Get gallery images
$stmt = $conn->prepare("SELECT id, image_path FROM auditorium_gallery WHERE auditorium_id = ? ORDER BY uploaded_at DESC");
$stmt->bind_param('i', $auditoriumId);
$stmt->execute();
$result = $stmt->get_result();
$images = [];
while ($row = $result->fetch_assoc()) {
    $images[] = $row;
}
$stmt->close();
?>
<?php include __DIR__ . '/../app/header.php'; ?>

<div class="main-content">
    <h1>🏛️ <?php echo htmlspecialchars($auditorium['auditorium_name']); ?> - Gallery</h1>
    
    <div style="margin-bottom: 20px;">
        <a href="auditoriums.php" class="btn btn-outline">← Back to Auditoriums</a>
    </div>

    <?php if (!empty($images)): ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; margin-top: 20px;">
            <?php foreach ($images as $image): ?>
                <div class="card" style="padding: 0; overflow: hidden; cursor: pointer;" 
                     onclick="openImageModal('../public/<?php echo htmlspecialchars($image['image_path']); ?>')">
                    <img src="../public/<?php echo htmlspecialchars($image['image_path']); ?>" 
                         alt="Gallery Image" 
                         style="width: 100%; height: 250px; object-fit: cover;">
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card" style="text-align: center; padding: 60px;">
            <div style="font-size: 48px; margin-bottom: 20px;">📷</div>
            <h3>No Gallery Images Available</h3>
            <p style="color: var(--muted);">Gallery images for this auditorium will appear here once uploaded by the admin.</p>
        </div>
    <?php endif; ?>
</div>

<!-- Image Modal -->
<div id="imageModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); z-index: 9999; align-items: center; justify-content: center;" onclick="closeImageModal()">
    <img id="modalImage" src="" style="max-width: 90%; max-height: 90%; border-radius: 8px;">
    <button onclick="closeImageModal()" style="position: absolute; top: 20px; right: 20px; background: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; font-size: 18px;">✕ Close</button>
</div>

<script>
function openImageModal(src) {
    document.getElementById('modalImage').src = src;
    document.getElementById('imageModal').style.display = 'flex';
}

function closeImageModal() {
    document.getElementById('imageModal').style.display = 'none';
}
</script>

<?php include __DIR__ . '/../app/footer.php'; ?>

