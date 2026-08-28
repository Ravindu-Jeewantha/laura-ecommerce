<?php
/**
 * product.php — Product Detail Page
 * ---------------------------------------------------------------
 * Shows full product info, image gallery, size/color selectors,
 * add-to-cart form, customer reviews, and related products from
 * the same category.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/config/config.php';
$pdo = getDBConnection();

$slug = cleanInput($_GET['slug'] ?? '');
if ($slug === '') {
    redirect('shop.php');
}

$stmt = $pdo->prepare('SELECT * FROM products WHERE slug = :slug LIMIT 1');
$stmt->execute([':slug' => $slug]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product Not Found — LAURA';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container empty-state"><p>Sorry, this product could not be found.</p><a href="' . url('shop.php') . '" class="btn btn-primary">Back to Shop</a></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Reviews for this product, most recent first, with reviewer name
$reviewStmt = $pdo->prepare(
    'SELECT r.*, u.full_name FROM reviews r
     JOIN users u ON u.id = r.user_id
     WHERE r.product_id = :pid ORDER BY r.created_at DESC'
);
$reviewStmt->execute([':pid' => $product['id']]);
$reviews = $reviewStmt->fetchAll();

// Related products: same category, excluding this one
$relStmt = $pdo->prepare('SELECT * FROM products WHERE category_id = :cat AND id != :id ORDER BY RAND() LIMIT 4');
$relStmt->execute([':cat' => $product['category_id'], ':id' => $product['id']]);
$related = $relStmt->fetchAll();

$images = productImageList($product['images']);
$sizes  = splitCsv($product['sizes']);
$colors = splitCsv($product['colors']);
$discount = discountPercent($product);
$price = effectivePrice($product);

$pageTitle = $product['name'] . ' — LAURA';
$pageDescription = mb_substr(strip_tags($product['description']), 0, 155);
$extraScripts = ['product.js'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="container product-detail">
  <nav class="breadcrumb">
    <a href="<?= url('index.php') ?>">Home</a> /
    <a href="<?= url('shop.php') ?>">Shop</a> /
    <span><?= e($product['name']) ?></span>
  </nav>

  <div class="product-detail-layout">
    <!-- ============ IMAGE GALLERY ============ -->
    <div class="product-gallery">
      <div class="gallery-main">
        <?php if ($discount > 0): ?><span class="badge badge-sale badge-lg">-<?= $discount ?>%</span><?php endif; ?>
        <img src="<?= e($images[0]) ?>" alt="<?= e($product['name']) ?>" id="mainProductImage">
      </div>
      <?php if (count($images) > 1): ?>
        <div class="gallery-thumbs">
          <?php foreach ($images as $i => $img): ?>
            <img src="<?= e($img) ?>" alt="<?= e($product['name']) ?> view <?= $i + 1 ?>" class="gallery-thumb <?= $i === 0 ? 'active' : '' ?>" data-gallery-thumb>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- ============ PRODUCT INFO / ADD TO CART ============ -->
    <div class="product-info">
      <h1><?= e($product['name']) ?></h1>
      <div class="product-rating-row">
        <span class="stars"><?= renderStars((float)$product['rating']) ?></span>
        <span class="rating-count"><?= (int)$product['rating_count'] ?> reviews</span>
        <span class="sold-count"><?= (int)$product['sold_count'] ?> sold</span>
      </div>

      <div class="product-price-row">
        <span class="price-current"><?= formatPrice($price) ?></span>
        <?php if ($discount > 0): ?>
          <span class="price-original"><?= formatPrice((float)$product['price']) ?></span>
          <span class="badge badge-sale">-<?= $discount ?>%</span>
        <?php endif; ?>
      </div>

      <p class="product-description"><?= nl2br(e($product['description'])) ?></p>

      <form id="addToCartForm" action="cart-actions.php" method="post">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">

        <?php if (!empty($sizes)): ?>
          <div class="option-group">
            <div class="option-group-header">
              <span>Size</span>
              <button type="button" class="size-guide-link" data-open-modal="sizeGuideModal">Size Guide</button>
            </div>
            <div class="option-pills">
              <?php foreach ($sizes as $i => $size): ?>
                <label class="option-pill">
                  <input type="radio" name="size" value="<?= e($size) ?>" <?= $i === 0 ? 'checked' : '' ?> required>
                  <span><?= e($size) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if (!empty($colors)): ?>
          <div class="option-group">
            <div class="option-group-header"><span>Color</span></div>
            <div class="option-pills">
              <?php foreach ($colors as $i => $color): ?>
                <label class="option-pill">
                  <input type="radio" name="color" value="<?= e($color) ?>" <?= $i === 0 ? 'checked' : '' ?> required>
                  <span><?= e($color) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <div class="option-group">
          <div class="option-group-header"><span>Quantity</span></div>
          <div class="qty-stepper">
            <button type="button" class="qty-btn" data-qty-decrease>&minus;</button>
            <input type="number" name="quantity" id="quantityInput" value="1" min="1" max="<?= (int)$product['stock'] ?>">
            <button type="button" class="qty-btn" data-qty-increase>+</button>
          </div>
          <p class="stock-note"><?= (int)$product['stock'] > 0 ? (int)$product['stock'] . ' in stock' : 'Out of stock' ?></p>
        </div>

        <div class="product-actions">
          <button type="submit" class="btn btn-primary btn-lg" <?= (int)$product['stock'] <= 0 ? 'disabled' : '' ?> id="addToCartBtn">
            <?= (int)$product['stock'] > 0 ? 'Add to Cart' : 'Out of Stock' ?>
          </button>
          <button type="button" class="btn btn-outline btn-icon" data-wishlist-toggle data-product-id="<?= (int)$product['id'] ?>" aria-label="Add to wishlist">♡</button>
        </div>
      </form>

      <div class="product-meta-icons">
        <p>🚚 Free shipping on orders over <?= formatPrice(FREE_SHIPPING_THRESHOLD) ?></p>
        <p>↩️ 30-day easy returns</p>
        <p>🔒 Secure checkout</p>
      </div>
    </div>
  </div>

  <!-- ============ REVIEWS SECTION ============ -->
  <section class="reviews-section">
    <h2>Customer Reviews (<?= count($reviews) ?>)</h2>

    <?php if (isLoggedIn()): ?>
      <form action="review-submit.php" method="post" class="review-form">
        <?= csrfField() ?>
        <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
        <h3>Write a Review</h3>
        <div class="star-input" data-star-input>
          <?php for ($i = 5; $i >= 1; $i--): ?>
            <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" <?= $i === 5 ? 'checked' : '' ?>>
            <label for="star<?= $i ?>">★</label>
          <?php endfor; ?>
        </div>
        <textarea name="comment" rows="3" placeholder="Share your thoughts about this product..." required></textarea>
        <button type="submit" class="btn btn-primary">Submit Review</button>
      </form>
    <?php else: ?>
      <p class="review-login-prompt"><a href="<?= url('login.php') ?>">Log in</a> to write a review.</p>
    <?php endif; ?>

    <div class="reviews-list">
      <?php if (empty($reviews)): ?>
        <p class="empty-state-inline">No reviews yet. Be the first to review this product!</p>
      <?php endif; ?>
      <?php foreach ($reviews as $review): ?>
        <div class="review-item">
          <div class="review-header">
            <strong><?= e($review['full_name']) ?></strong>
            <span class="stars"><?= renderStars((float)$review['rating']) ?></span>
            <span class="review-date"><?= timeAgo($review['created_at']) ?></span>
          </div>
          <p><?= nl2br(e($review['comment'])) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- ============ RELATED PRODUCTS ============ -->
  <?php if (!empty($related)): ?>
    <section class="section">
      <h2 class="section-title">You May Also Like</h2>
      <div class="product-grid" data-lazy-grid>
        <?php foreach ($related as $product): include __DIR__ . '/includes/product-card.php'; endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
