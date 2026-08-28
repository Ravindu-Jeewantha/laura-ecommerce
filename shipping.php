<?php
require_once __DIR__ . '/config/config.php';
$pageTitle = 'Shipping Information — LAURA';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container static-page">
  <h1>Shipping Information</h1>

  <section class="about-section">
    <h2>Shipping Rates &amp; Timelines</h2>
    <table class="policy-table">
      <thead><tr><th>Method</th><th>Estimated Delivery</th><th>Cost</th></tr></thead>
      <tbody>
        <tr><td>Standard Shipping</td><td>5–8 business days</td><td><?= formatPrice(SHIPPING_FLAT_RATE) ?> (Free over <?= formatPrice(FREE_SHIPPING_THRESHOLD) ?>)</td></tr>
        <tr><td>Express Shipping</td><td>2–3 business days</td><td><?= formatPrice(12.99) ?></td></tr>
        <tr><td>International</td><td>10–20 business days</td><td>Calculated at checkout</td></tr>
      </tbody>
    </table>
  </section>

  <section class="about-section">
    <h2>Order Processing</h2>
    <p>Orders are processed within 1-2 business days. You'll receive updates as your order moves from Processing to Shipped to Delivered — track it anytime from your Order History or the Track Order page.</p>
  </section>

  <section class="about-section">
    <h2>Shipping Restrictions</h2>
    <p>We currently ship to most countries worldwide. Some remote areas may experience longer delivery times. P.O. boxes are accepted for standard shipping only.</p>
  </section>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
