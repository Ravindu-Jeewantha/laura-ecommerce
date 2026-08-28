<?php
/**
 * product-card.php
 * ---------------------------------------------------------------
 * Reusable partial for rendering one product tile in a grid.
 * Expects a $product associative array (a row from `products`)
 * to already be set in scope before this file is included.
 * ---------------------------------------------------------------
 */
$discount = discountPercent($product);
$price    = effectivePrice($product);
?>
<div class="product-card" data-product-id="<?= (int)$product['id'] ?>">
  <a href="<?= url('product.php?slug=' . urlencode($product['slug'])) ?>" class="product-card-img-link">
    <img src="<?= e(firstProductImage($product['images'])) ?>" alt="<?= e($product['name']) ?>" class="product-card-img" loading="lazy">
    <?php if ($discount > 0): ?><span class="badge badge-sale">-<?= $discount ?>%</span><?php endif; ?>
    <button class="wishlist-btn" data-wishlist-toggle data-product-id="<?= (int)$product['id'] ?>" aria-label="Add to wishlist" type="button">♡</button>
  </a>
  <div class="product-card-body">
    <a href="<?= url('product.php?slug=' . urlencode($product['slug'])) ?>" class="product-card-name"><?= e($product['name']) ?></a>
    <div class="product-card-rating">
      <span class="stars"><?= renderStars((float)$product['rating']) ?></span>
      <span class="rating-count">(<?= (int)$product['rating_count'] ?>)</span>
    </div>
    <div class="product-card-price">
      <span class="price-current"><?= formatPrice($price) ?></span>
      <?php if ($discount > 0): ?><span class="price-original"><?= formatPrice((float)$product['price']) ?></span><?php endif; ?>
    </div>
  </div>
</div>
