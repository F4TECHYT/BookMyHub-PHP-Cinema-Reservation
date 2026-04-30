<?php 
require_once __DIR__ . '/../shared/helpers.php';
require_once __DIR__ . '/../shared/breadcrumbs.php';
include __DIR__ . "/../app/header.php"; 
setPageTitle('My Account');
echo renderBreadcrumbs([
  ['title' => 'My Account']
]);
?>

<h1>👤 My Account</h1>

<div class="card" style="margin: 16px 0; padding: 18px; display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
  <div style="display:flex; align-items:center; gap:12px;">
    <img src="<?php echo $assetBase; ?>assets/account.png" alt="Profile" style="width:44px; height:44px; object-fit:contain;">
    <div>
      <div style="font-weight:700;">Manage your account</div>
      <div style="color: var(--muted); font-size: 12px;">Quick actions below</div>
    </div>
  </div>
  <div style="display:flex; gap:10px; flex-wrap:wrap;">
    <a class="btn" href="profile_settings.php">Profile Settings</a>
    <a class="btn btn-outline" href="bookings.php">My Bookings</a>
    <a class="btn btn-outline" href="watchlist.php">Watchlist</a>
    <a class="btn btn-outline" href="notifications.php">Notifications</a>
  </div>
</div>

<?php include __DIR__ . "/../app/footer.php"; ?>
