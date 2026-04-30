<?php 
http_response_code(404);
include __DIR__ . "/../app/header.php"; 
?>
<div class="card" style="max-width:640px; margin:40px auto; text-align:center;">
  <div style="font-size: 80px; color: var(--brand); margin-bottom: 20px;">404</div>
  <h1>Page Not Found</h1>
  <p class="hero-sub">The page you're looking for doesn't exist or has been moved.</p>
  <div style="margin-top:24px; display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
    <a class="btn" href="../home/index.php"><i class="fa fa-home"></i> Go Home</a>
    <a class="btn btn-outline" href="javascript:history.back()"><i class="fa fa-arrow-left"></i> Go Back</a>
  </div>
</div>
<?php include __DIR__ . "/../app/footer.php"; ?>

