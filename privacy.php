<?php
require_once __DIR__ . '/config/config.php';
$pageTitle = 'Privacy Policy — LAURA';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container static-page">
  <h1>Privacy Policy</h1>
  <p class="page-intro">Last updated: <?= date('F Y') ?></p>

  <section class="about-section">
    <h2>1. Information We Collect</h2>
    <p>When you create an account, place an order, or contact us, we collect information such as your name, email, phone number, and shipping address. We never collect payment card data on this demo site.</p>
  </section>
  <section class="about-section">
    <h2>2. How We Use Your Information</h2>
    <p>We use your information to process orders, provide customer support, send order updates, and — if you opt in — send newsletter emails about new arrivals and promotions.</p>
  </section>
  <section class="about-section">
    <h2>3. Cookies</h2>
    <p>We use session cookies to keep you logged in and to remember your shopping cart. A "Remember Me" cookie may be stored if you choose that option at login.</p>
  </section>
  <section class="about-section">
    <h2>4. Data Security</h2>
    <p>Passwords are hashed using industry-standard algorithms and are never stored or transmitted in plain text. All form submissions are protected against CSRF attacks.</p>
  </section>
  <section class="about-section">
    <h2>5. Third-Party Sharing</h2>
    <p>We do not sell or share your personal information with third parties for marketing purposes.</p>
  </section>
  <section class="about-section">
    <h2>6. Your Rights</h2>
    <p>You may update or delete your account information at any time from your account dashboard, or contact us to request full account deletion.</p>
  </section>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
