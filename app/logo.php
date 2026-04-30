<?php
// Lightweight watermark overlay with company logo
// Uses the same $assetBase computed in header.php when included after it
?>
<div class="wm-logo" aria-hidden="true">
  <img src="<?php echo isset($assetBase) ? $assetBase : ''; ?>assets/logo.png" alt="Company Logo Watermark">
</div>
<style>
.wm-logo {
  position: fixed;
  bottom: 24px;
  right: 24px;
  z-index: 1; /* behind sidebar (fixed) but above page bg */
  pointer-events: none; /* don't block clicks */
  opacity: .06; /* subtle watermark */
}
.wm-logo img {
  width: 160px;
  height: auto;
  filter: drop-shadow(0 8px 18px rgba(0,0,0,.35));
}
@media (max-width: 980px) {
  .wm-logo { bottom: 14px; right: 14px; }
  .wm-logo img { width: 120px; }
}
</style>

