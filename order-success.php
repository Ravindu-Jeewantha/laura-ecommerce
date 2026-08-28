<?php
/**
 * order-success.php — Order Confirmation Page
 * ---------------------------------------------------------------
 * Shown immediately after a successful checkout. Looks up the
 * order by its order_number AND the logged-in user's id, so a
 * user cannot view someone else's order confirmation by guessing
 * the number in the URL.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/config/config.php';
requireLogin();

$pdo = getDBConnection();
$orderNumber = cleanInput($_GET['order'] ?? '');

$stmt = $pdo->prepare('SELECT * FROM orders WHERE order_number = :num AND user_id = :uid LIMIT 1');
$stmt->execute([':num' => $orderNumber, ':uid' => currentUserId()]);
$order = $stmt->fetch();

if (!$order) {
    setFlash('error', 'Order not found.');
    redirect('index.php');
}

$itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = :oid');
$itemsStmt->execute([':oid' => $order['id']]);
$items = $itemsStmt->fetchAll();

$pageTitle = 'Order Confirmed — LAURA';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container order-success-page">
  <div class="order-success-box">
    <div class="success-icon">✓</div>
    <h1>Thank you, <?= e(explode(' ', $order['shipping_full_name'])[0]) ?>!</h1>
    <p>Your order has been placed successfully.</p>
    <p class="order-number">Order #<?= e($order['order_number']) ?></p>

    <div class="order-details-box">
      <h3>Shipping To</h3>
      <p><?= e($order['shipping_full_name']) ?><br>
         <?= e($order['shipping_address']) ?><br>
         <?= e($order['shipping_city']) ?>, <?= e($order['shipping_postal_code']) ?><br>
         <?= e($order['shipping_country']) ?><br>
         <?= e($order['shipping_phone']) ?></p>
    </div>

    <div class="order-details-box">
      <h3>Items</h3>
      <?php foreach ($items as $item): ?>
        <div class="summary-row">
          <span><?= e($item['product_name']) ?> <?= $item['size'] ? '(' . e($item['size']) . ')' : '' ?> &times; <?= (int)$item['quantity'] ?></span>
          <span><?= formatPrice($item['price'] * $item['quantity']) ?></span>
        </div>
      <?php endforeach; ?>
      <div class="summary-row summary-total"><span>Total</span><span><?= formatPrice($order['total']) ?></span></div>
    </div>

    <div class="order-success-actions">
      <a href="<?= url('order-tracking.php?order=' . urlencode($order['order_number'])) ?>" class="btn btn-outline">Track Order</a>
      <a href="<?= url('shop.php') ?>" class="btn btn-primary">Continue Shopping</a>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
