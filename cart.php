<?php
/**
 * cart.php — Shopping Cart Page
 * ---------------------------------------------------------------
 * Displays all cart lines with quantity steppers and remove
 * buttons, an order summary, and a checkout CTA. Cart data is
 * read from the PHP session (see includes/functions.php) and is
 * also mirrored to localStorage client-side by assets/js/cart.js
 * purely so the cart badge can update instantly without a reload.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/config/config.php';

$cartDetails = getCartDetails();
$totals = getCartTotals();

$pageTitle = 'Your Shopping Bag — LAURA';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container cart-page">
  <h1>Your Shopping Bag</h1>

  <?php if (empty($cartDetails)): ?>
    <div class="empty-state">
      <p>Your bag is empty. Let's fix that!</p>
      <a href="<?= url('shop.php') ?>" class="btn btn-primary">Start Shopping</a>
    </div>
  <?php else: ?>
    <div class="cart-layout">
      <div class="cart-items">
        <?php foreach ($cartDetails as $item): $product = $item['product']; ?>
          <div class="cart-item" data-cart-key="<?= e($item['key']) ?>">
            <a href="<?= url('product.php?slug=' . urlencode($product['slug'])) ?>">
              <img src="<?= e(firstProductImage($product['images'])) ?>" alt="<?= e($product['name']) ?>" class="cart-item-img">
            </a>
            <div class="cart-item-info">
              <a href="<?= url('product.php?slug=' . urlencode($product['slug'])) ?>" class="cart-item-name"><?= e($product['name']) ?></a>
              <p class="cart-item-variant">
                <?php if ($item['size']): ?>Size: <?= e($item['size']) ?><?php endif; ?>
                <?php if ($item['color']): ?> &nbsp;|&nbsp; Color: <?= e($item['color']) ?><?php endif; ?>
              </p>
              <p class="cart-item-price"><?= formatPrice($item['unit_price']) ?></p>

              <form action="cart-actions.php" method="post" class="cart-qty-form">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="key" value="<?= e($item['key']) ?>">
                <div class="qty-stepper">
                  <button type="button" class="qty-btn" data-qty-decrease>&minus;</button>
                  <input type="number" name="quantity" value="<?= (int)$item['quantity'] ?>" min="1" data-cart-qty-input>
                  <button type="button" class="qty-btn" data-qty-increase>+</button>
                </div>
                <button type="submit" class="link-btn update-qty-btn">Update</button>
              </form>
            </div>
            <div class="cart-item-actions">
              <p class="cart-item-total"><?= formatPrice($item['line_total']) ?></p>
              <form action="cart-actions.php" method="post">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="key" value="<?= e($item['key']) ?>">
                <button type="submit" class="link-btn remove-btn">Remove</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="cart-summary">
        <h2>Order Summary</h2>
        <div class="summary-row"><span>Subtotal</span><span><?= formatPrice($totals['subtotal']) ?></span></div>
        <div class="summary-row">
          <span>Shipping</span>
          <span><?= $totals['shipping'] > 0 ? formatPrice($totals['shipping']) : 'FREE' ?></span>
        </div>
        <?php if ($totals['shipping'] > 0): ?>
          <p class="free-shipping-note">Add <?= formatPrice(FREE_SHIPPING_THRESHOLD - $totals['subtotal']) ?> more for free shipping!</p>
        <?php endif; ?>
        <div class="summary-row summary-total"><span>Total</span><span><?= formatPrice($totals['total']) ?></span></div>
        <a href="<?= url('checkout.php') ?>" class="btn btn-primary btn-block btn-lg">Proceed to Checkout</a>
        <a href="<?= url('shop.php') ?>" class="continue-shopping-link">&larr; Continue Shopping</a>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
