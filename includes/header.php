<?php
/**
 * header.php
 * ---------------------------------------------------------------
 * Shared HTML head + top navigation, included at the top of every
 * public-facing page. Expects config.php to already be loaded by
 * the calling page (which starts the session/DB connection).
 *
 * Optional variables a page can set BEFORE including this file:
 *   $pageTitle       (string) - browser tab title
 *   $pageDescription (string) - meta description
 * ---------------------------------------------------------------
 */

$pageTitle       = $pageTitle ?? SITE_NAME . ' — ' . SITE_TAGLINE;
$pageDescription = $pageDescription ?? 'Shop the latest women\'s fashion at LAURA — dresses, tops, bottoms, outerwear and accessories at unbeatable prices.';

// Fetch categories for the nav bar (used on every page, so it lives here).
$pdo = getDBConnection();
$navCategories = $pdo->query('SELECT id, name, slug FROM categories ORDER BY name ASC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDescription) ?>">
<link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22 fill=%22%23ff2d6f%22>L</text></svg>">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body>

<!-- ============ TOP ANNOUNCEMENT BAR ============ -->
<div class="announcement-bar">FREE SHIPPING on orders over <?= formatPrice(FREE_SHIPPING_THRESHOLD) ?> &nbsp;|&nbsp; NEW ARRIVALS DROPPED WEEKLY</div>

<!-- ============ TOASTS CONTAINER (JS fills this) ============ -->
<div id="toast-container" class="toast-container"></div>

<!-- ============ SITE HEADER ============ -->
<header class="site-header">
  <div class="header-inner container">
    <button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Open menu">
      <span></span><span></span><span></span>
    </button>

    <a href="<?= url('index.php') ?>" class="logo">LAURA</a>

    <nav class="main-nav" id="mainNav">
      <a href="<?= url('index.php') ?>">Home</a>
      <?php foreach ($navCategories as $cat): ?>
        <a href="<?= url('shop.php?category=' . $cat['id']) ?>"><?= e($cat['name']) ?></a>
      <?php endforeach; ?>
      <a href="<?= url('shop.php?sale=1') ?>" class="nav-sale">Sale</a>
      <a href="<?= url('about.php') ?>">About</a>
      <a href="<?= url('contact.php') ?>">Contact</a>
    </nav>

    <div class="header-actions">
      <form action="<?= url('shop.php') ?>" method="get" class="search-form" id="searchForm" autocomplete="off">
        <input type="text" name="search" id="searchInput" placeholder="Search products..." aria-label="Search">
        <button type="submit" aria-label="Search">🔍</button>
        <div id="searchSuggestions" class="search-suggestions"></div>
      </form>

      <a href="<?= url(isLoggedIn() ? 'profile.php' : 'login.php') ?>" class="icon-link" aria-label="Account">👤</a>
      <a href="<?= url('wishlist.php') ?>" class="icon-link" aria-label="Wishlist">♡</a>
      <a href="<?= url('cart.php') ?>" class="icon-link cart-icon" aria-label="Cart">
        🛍️ <span class="cart-count" id="cartCount"><?= cartItemCount() ?></span>
      </a>
    </div>
  </div>
</header>

<?php $flashes = getFlashes(); if (!empty($flashes)): ?>
  <div class="flash-messages container">
    <?php foreach ($flashes as $flash): ?>
      <div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<main class="site-main">
