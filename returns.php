<?php
require_once __DIR__ . '/config/config.php';
$pageTitle = 'Returns Policy — LAURA';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container static-page">
  <h1>Returns &amp; Exchanges</h1>

  <section class="about-section">
    <h2>30-Day Return Window</h2>
    <p>We want you to love what you ordered. If something isn't right, you can return unworn, unwashed items with original tags attached within 30 days of delivery for a full refund or exchange.</p>
  </section>

  <section class="about-section">
    <h2>How to Start a Return</h2>
    <ol class="policy-steps">
      <li>Go to your <a href="<?= url('profile.php?tab=orders') ?>">Order History</a> and locate your order.</li>
      <li>Contact our support team via the <a href="<?= url('contact.php') ?>">Contact page</a> with your order number.</li>
      <li>We'll email you a return shipping label and instructions.</li>
      <li>Once we receive and inspect your item, your refund is processed within 5-7 business days.</li>
    </ol>
  </section>

  <section class="about-section">
    <h2>Non-Returnable Items</h2>
    <p>For hygiene reasons, earrings, swimwear, and final-sale items marked as such cannot be returned or exchanged.</p>
  </section>

  <section class="about-section">
    <h2>Damaged or Incorrect Items</h2>
    <p>If your order arrives damaged or you received the wrong item, contact us within 7 days of delivery and we'll make it right at no extra cost to you.</p>
  </section>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
