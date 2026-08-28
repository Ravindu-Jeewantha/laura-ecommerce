<?php
require_once __DIR__ . '/config/config.php';
http_response_code(404);
$pageTitle = 'Page Not Found — LAURA';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container empty-state" style="padding: 80px 20px;">
  <h1 style="font-size: 4rem; margin-bottom: 0;">404</h1>
  <p>Oops — this page doesn't exist, or it may have moved.</p>
  <a href="<?= url('index.php') ?>" class="btn btn-primary">Back to Home</a>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
