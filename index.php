<?php
/**
 * index.php — Homepage
 * ---------------------------------------------------------------
 * Hero banner, category tiles, featured products, and a
 * "best sellers" strip pulled straight from the database.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/config/config.php';

$pdo = getDBConnection();

// Featured products (flagged is_featured = 1)
$featured = $pdo->query('SELECT * FROM products WHERE is_featured = 1 ORDER BY created_at DESC LIMIT 8')->fetchAll();

// Best sellers by sold_count
$bestSellers = $pdo->query('SELECT * FROM products ORDER BY sold_count DESC LIMIT 8')->fetchAll();

// New arrivals
$newArrivals = $pdo->query('SELECT * FROM products ORDER BY created_at DESC LIMIT 8')->fetchAll();

// Categories for tile grid
$categories = $pdo->query('SELECT * FROM categories ORDER BY id ASC')->fetchAll();

$pageTitle = 'LAURA — Fashion That Speaks Your Style';
require_once __DIR__ . '/includes/header.php';
?>

<!-- ============ HERO BANNER ============ -->
<section class="hero">
  <div class="hero-content">
    <p class="hero-eyebrow">NEW SEASON EDIT</p>
    <h1>Style That<br>Never Sleeps</h1>
    <p class="hero-sub">Fresh drops every week. Trend-driven fashion at prices you'll love.</p>
    <a href="<?= url('shop.php') ?>" class="btn btn-primary btn-lg">Shop Now</a>
  </div>
</section>

<!-- ============ CATEGORY TILES ============ -->
<section class="section container">
  <h2 class="section-title">Shop By Category</h2>
  <div class="category-grid">
    <?php foreach ($categories as $i => $cat):
      $bannerPath = null;
      foreach (['jpg', 'jpeg', 'png', 'webp'] as $bext) {
          $candidate = __DIR__ . '/assets/images/banners/' . $cat['slug'] . '.' . $bext;
          if (file_exists($candidate)) { $bannerPath = asset('images/banners/' . $cat['slug'] . '.' . $bext); break; }
      }
    ?>
      <a href="<?= url('shop.php?category=' . $cat['id']) ?>" class="category-tile cat-tile-<?= $i % 5 ?>" <?= $bannerPath ? 'style="background-image: url(\'' . e($bannerPath) . '\');"' : '' ?>>
        <span class="category-tile-name"><?= e($cat['name']) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- ============ FEATURED PRODUCTS ============ -->
<section class="section container">
  <div class="section-header-row">
    <h2 class="section-title">Featured Picks</h2>
    <a href="<?= url('shop.php') ?>" class="see-all-link">See All &rarr;</a>
  </div>
  <div class="product-grid" data-lazy-grid>
    <?php foreach ($featured as $product): include __DIR__ . '/includes/product-card.php'; endforeach; ?>
  </div>
</section>

<!-- ============ PROMO BANNER ============ -->
<section class="promo-banner">
  <div class="promo-content">
    <h2>UP TO 40% OFF</h2>
    <p>Selected styles. Limited time only.</p>
    <a href="<?= url('shop.php?sale=1') ?>" class="btn btn-dark">Shop the Sale</a>
  </div>
</section>

<!-- ============ BEST SELLERS ============ -->
<section class="section container">
  <div class="section-header-row">
    <h2 class="section-title">Best Sellers</h2>
    <a href="<?= url('shop.php?sort=popular') ?>" class="see-all-link">See All &rarr;</a>
  </div>
  <div class="product-grid" data-lazy-grid>
    <?php foreach ($bestSellers as $product): include __DIR__ . '/includes/product-card.php'; endforeach; ?>
  </div>
</section>

<!-- ============ NEW ARRIVALS ============ -->
<section class="section container">
  <div class="section-header-row">
    <h2 class="section-title">New Arrivals</h2>
    <a href="<?= url('shop.php?sort=newest') ?>" class="see-all-link">See All &rarr;</a>
  </div>
  <div class="product-grid" data-lazy-grid>
    <?php foreach ($newArrivals as $product): include __DIR__ . '/includes/product-card.php'; endforeach; ?>
  </div>
</section>

<!-- ============ TRUST STRIP ============ -->
<section class="trust-strip container">
  <div class="trust-item"><span>🚚</span><p>Free shipping over <?= formatPrice(FREE_SHIPPING_THRESHOLD) ?></p></div>
  <div class="trust-item"><span>↩️</span><p>Easy 30-day returns</p></div>
  <div class="trust-item"><span>🔒</span><p>Secure checkout</p></div>
  <div class="trust-item"><span>💬</span><p>24/7 customer support</p></div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
