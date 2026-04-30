<?php
function renderBreadcrumbs($items) {
  if (empty($items)) return '';
  
  $html = '<nav class="breadcrumbs" style="margin-bottom: 16px; font-size: 14px;">';
  $html .= '<a href="../home/index.php" style="color: var(--muted); text-decoration: none;">🏠 Home</a>';
  
  foreach ($items as $item) {
    $html .= ' <span style="color: var(--muted); margin: 0 8px;">›</span> ';
    if (isset($item['url'])) {
      $html .= '<a href="' . htmlspecialchars($item['url']) . '" style="color: var(--text); text-decoration: none;">' . htmlspecialchars($item['title']) . '</a>';
    } else {
      $html .= '<span style="color: var(--muted);">' . htmlspecialchars($item['title']) . '</span>';
    }
  }
  
  $html .= '</nav>';
  return $html;
}

function setPageTitle($title) {
  echo '<script>document.title = "' . htmlspecialchars($title) . ' - BookMyHub";</script>';
}
?>
