</main>
<!-- ============ SITE FOOTER ============ -->
<footer class="site-footer">
  <div class="container footer-grid">
    <div class="footer-col">
      <h3 class="footer-logo">LAURA</h3>
      <p>Fashion that speaks your style. New drops every week, prices that never go out of style.</p>
      <form class="newsletter-form" id="newsletterForm" action="<?= url('newsletter.php') ?>" method="post">
        <?= csrfField() ?>
        <input type="email" name="email" placeholder="Your email" required>
        <button type="submit">Subscribe</button>
      </form>
    </div>

    <div class="footer-col">
      <h4>Shop</h4>
      <a href="<?= url('shop.php') ?>">All Products</a>
      <a href="<?= url('shop.php?sale=1') ?>">Sale</a>
      <a href="<?= url('shop.php?sort=newest') ?>">New Arrivals</a>
    </div>

    <div class="footer-col">
      <h4>Support</h4>
      <a href="<?= url('faq.php') ?>">FAQ</a>
      <a href="<?= url('shipping.php') ?>">Shipping Info</a>
      <a href="<?= url('returns.php') ?>">Returns Policy</a>
      <a href="<?= url('contact.php') ?>">Contact Us</a>
      <a href="<?= url('order-tracking.php') ?>">Track Order</a>
    </div>

    <div class="footer-col">
      <h4>Company</h4>
      <a href="<?= url('about.php') ?>">About Us</a>
      <a href="<?= url('terms.php') ?>">Terms &amp; Conditions</a>
      <a href="<?= url('privacy.php') ?>">Privacy Policy</a>
    </div>
  </div>
  <div class="footer-bottom container">
    <p>&copy; <?= date('Y') ?> LAURA Fashion. All rights reserved.</p>
  </div>
</footer>

<!-- ============ SIZE GUIDE MODAL (available site-wide) ============ -->
<div class="modal-overlay" id="sizeGuideModal">
  <div class="modal">
    <button class="modal-close" data-close-modal>&times;</button>
    <h2>Size Guide</h2>
    <table class="size-guide-table">
      <thead><tr><th>Size</th><th>US</th><th>Bust (in)</th><th>Waist (in)</th><th>Hips (in)</th></tr></thead>
      <tbody>
        <tr><td>XS</td><td>0-2</td><td>32-33</td><td>24-25</td><td>34-35</td></tr>
        <tr><td>S</td><td>4-6</td><td>34-35</td><td>26-27</td><td>36-37</td></tr>
        <tr><td>M</td><td>8-10</td><td>36-37</td><td>28-29</td><td>38-39</td></tr>
        <tr><td>L</td><td>12-14</td><td>38-40</td><td>30-32</td><td>40-42</td></tr>
        <tr><td>XL</td><td>16-18</td><td>41-43</td><td>33-35</td><td>43-45</td></tr>
      </tbody>
    </table>
    <p class="size-guide-note">Measurements are approximate. For a looser fit, we recommend sizing up.</p>
  </div>
</div>

<script src="<?= asset('js/main.js') ?>"></script>
<?php if (isset($extraScripts)) foreach ($extraScripts as $script): ?>
  <script src="<?= asset('js/' . $script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
