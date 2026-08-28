<?php
/**
 * checkout.php — Checkout Page
 * ---------------------------------------------------------------
 * Protected route: requires login. Shows a shipping-details form
 * pre-filled from the user's profile, plus an order summary.
 * On POST: validates input, creates the order + order_items rows
 * inside a DB transaction, decrements stock, clears the cart, and
 * redirects to order-success.php. No payment gateway is
 * integrated per project scope — this is an "order summary only"
 * checkout flow.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/config/config.php';
requireLogin();

$pdo = getDBConnection();
$cartDetails = getCartDetails();

if (empty($cartDetails)) {
    setFlash('error', 'Your bag is empty. Add something before checking out!');
    redirect('shop.php');
}

$totals = getCartTotals();

// Pre-fill shipping form from the logged-in user's saved profile info
$userStmt = $pdo->prepare('SELECT * FROM users WHERE id = :id');
$userStmt->execute([':id' => currentUserId()]);
$user = $userStmt->fetch();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();

    $fullName = cleanInput($_POST['full_name'] ?? '');
    $address  = cleanInput($_POST['address'] ?? '');
    $city     = cleanInput($_POST['city'] ?? '');
    $postal   = cleanInput($_POST['postal_code'] ?? '');
    $country  = cleanInput($_POST['country'] ?? '');
    $phone    = cleanInput($_POST['phone'] ?? '');
    $notes    = cleanInput($_POST['notes'] ?? '');

    if ($fullName === '') $errors[] = 'Full name is required.';
    if ($address === '')  $errors[] = 'Shipping address is required.';
    if ($city === '')     $errors[] = 'City is required.';
    if ($postal === '')   $errors[] = 'Postal code is required.';
    if ($country === '')  $errors[] = 'Country is required.';
    if ($phone === '')    $errors[] = 'Phone number is required.';

    // Re-check stock right before placing the order to avoid overselling
    foreach ($cartDetails as $item) {
        if ($item['quantity'] > (int)$item['product']['stock']) {
            $errors[] = 'Not enough stock for "' . $item['product']['name'] . '". Only ' . $item['product']['stock'] . ' left.';
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $orderNumber = generateOrderNumber();
            $orderStmt = $pdo->prepare(
                'INSERT INTO orders (order_number, user_id, total, status, shipping_full_name, shipping_address, shipping_city, shipping_postal_code, shipping_country, shipping_phone, notes)
                 VALUES (:num, :uid, :total, "pending", :fname, :addr, :city, :postal, :country, :phone, :notes)'
            );
            $orderStmt->execute([
                ':num'     => $orderNumber,
                ':uid'     => currentUserId(),
                ':total'   => $totals['total'],
                ':fname'   => $fullName,
                ':addr'    => $address,
                ':city'    => $city,
                ':postal'  => $postal,
                ':country' => $country,
                ':phone'   => $phone,
                ':notes'   => $notes,
            ]);
            $orderId = (int)$pdo->lastInsertId();

            $itemStmt = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, quantity, price, size, color)
                 VALUES (:oid, :pid, :pname, :qty, :price, :size, :color)'
            );
            $stockStmt = $pdo->prepare('UPDATE products SET stock = stock - :qty, sold_count = sold_count + :qty2 WHERE id = :id');

            foreach ($cartDetails as $item) {
                $itemStmt->execute([
                    ':oid'   => $orderId,
                    ':pid'   => $item['product']['id'],
                    ':pname' => $item['product']['name'],
                    ':qty'   => $item['quantity'],
                    ':price' => $item['unit_price'],
                    ':size'  => $item['size'],
                    ':color' => $item['color'],
                ]);
                $stockStmt->execute([':qty' => $item['quantity'], ':qty2' => $item['quantity'], ':id' => $item['product']['id']]);
            }

            $pdo->commit();
            clearCart();

            redirect('order-success.php?order=' . urlencode($orderNumber));
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Order placement failed: ' . $e->getMessage());
            $errors[] = 'Something went wrong placing your order. Please try again.';
        }
    }
}

$pageTitle = 'Checkout — LAURA';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container checkout-page">
  <h1>Checkout</h1>

  <?php if (!empty($errors)): ?>
    <div class="form-errors">
      <?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="checkout-layout">
    <form action="checkout.php" method="post" class="checkout-form">
      <?= csrfField() ?>
      <h2>Shipping Details</h2>

      <div class="form-row">
        <label for="full_name">Full Name</label>
        <input type="text" id="full_name" name="full_name" value="<?= e($_POST['full_name'] ?? $user['full_name']) ?>" required>
      </div>

      <div class="form-row">
        <label for="address">Street Address</label>
        <input type="text" id="address" name="address" value="<?= e($_POST['address'] ?? $user['address'] ?? '') ?>" required>
      </div>

      <div class="form-row form-row-split">
        <div>
          <label for="city">City</label>
          <input type="text" id="city" name="city" value="<?= e($_POST['city'] ?? $user['city'] ?? '') ?>" required>
        </div>
        <div>
          <label for="postal_code">Postal Code</label>
          <input type="text" id="postal_code" name="postal_code" value="<?= e($_POST['postal_code'] ?? $user['postal_code'] ?? '') ?>" required>
        </div>
      </div>

      <div class="form-row form-row-split">
        <div>
          <label for="country">Country</label>
          <input type="text" id="country" name="country" value="<?= e($_POST['country'] ?? $user['country'] ?? '') ?>" required>
        </div>
        <div>
          <label for="phone">Phone Number</label>
          <input type="tel" id="phone" name="phone" value="<?= e($_POST['phone'] ?? $user['phone'] ?? '') ?>" required>
        </div>
      </div>

      <div class="form-row">
        <label for="notes">Order Notes (optional)</label>
        <textarea id="notes" name="notes" rows="3" placeholder="Delivery instructions, gift notes, etc."><?= e($_POST['notes'] ?? '') ?></textarea>
      </div>

      <div class="payment-note">
        <p>💳 <strong>Payment on Delivery / Manual Confirmation:</strong> Your order will be recorded and reviewed by our team before shipping.</p>
      </div>

      <button type="submit" class="btn btn-primary btn-lg btn-block">Place Order — <?= formatPrice($totals['total']) ?></button>
    </form>

    <div class="checkout-summary">
      <h2>Order Summary</h2>
      <?php foreach ($cartDetails as $item): ?>
        <div class="checkout-summary-item">
          <img src="<?= e(firstProductImage($item['product']['images'])) ?>" alt="<?= e($item['product']['name']) ?>">
          <div>
            <p class="item-name"><?= e($item['product']['name']) ?></p>
            <p class="item-variant">
              <?php if ($item['size']): ?>Size <?= e($item['size']) ?><?php endif; ?>
              <?php if ($item['color']): ?> · <?= e($item['color']) ?><?php endif; ?>
              · Qty <?= (int)$item['quantity'] ?>
            </p>
          </div>
          <p class="item-total"><?= formatPrice($item['line_total']) ?></p>
        </div>
      <?php endforeach; ?>

      <div class="summary-row"><span>Subtotal</span><span><?= formatPrice($totals['subtotal']) ?></span></div>
      <div class="summary-row"><span>Shipping</span><span><?= $totals['shipping'] > 0 ? formatPrice($totals['shipping']) : 'FREE' ?></span></div>
      <div class="summary-row summary-total"><span>Total</span><span><?= formatPrice($totals['total']) ?></span></div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
