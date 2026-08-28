<?php
require_once __DIR__ . '/config/config.php';
$pageTitle = 'FAQ — LAURA';

$faqs = [
    ['q' => 'How long does shipping take?', 'a' => 'Standard orders arrive within 5-8 business days. Express options are available at checkout for faster delivery.'],
    ['q' => 'What payment methods do you accept?', 'a' => 'This is a portfolio demo store, so no real payments are processed — orders are recorded for demonstration purposes only.'],
    ['q' => 'Can I change or cancel my order after placing it?', 'a' => 'Contact us within 2 hours of placing your order and we\'ll do our best to update it before it ships. After that, please refer to our Returns Policy.'],
    ['q' => 'How do I know what size to order?', 'a' => 'Check the Size Guide (linked on every product page) for detailed measurements. When in doubt, we recommend sizing up.'],
    ['q' => 'Do you ship internationally?', 'a' => 'Yes! We ship to most countries worldwide. Shipping costs and delivery times vary by destination.'],
    ['q' => 'How can I track my order?', 'a' => 'Use our Order Tracking page with your order number and the email used at checkout, or check your Order History in your account dashboard.'],
    ['q' => 'What is your return policy?', 'a' => 'We offer 30-day returns on unworn items with tags attached. See our full Returns Policy page for details.'],
    ['q' => 'How do I reset my password?', 'a' => 'Click "Forgot password?" on the login page and follow the emailed instructions to set a new password.'],
];

require_once __DIR__ . '/includes/header.php';
?>
<div class="container static-page">
  <h1>Frequently Asked Questions</h1>
  <div class="faq-list">
    <?php foreach ($faqs as $i => $faq): ?>
      <div class="faq-item">
        <button class="faq-question" data-faq-toggle>
          <span><?= e($faq['q']) ?></span>
          <span class="faq-icon">+</span>
        </button>
        <div class="faq-answer"><p><?= e($faq['a']) ?></p></div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
