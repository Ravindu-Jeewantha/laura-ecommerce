<?php
/**
 * order-tracking.php — Order Tracking Page
 * ---------------------------------------------------------------
 * Lets anyone look up an order's status by order number + the
 * email address it was placed under (no login required, similar
 * to how most e-commerce guest-tracking pages work). If the user
 * IS logged in, we also let them jump straight to any of their
 * own past orders.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/config/config.php';
$pdo = getDBConnection();

$order = null;
$items = [];
$notFound = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();
    $orderNumber = cleanInput($_POST['order_number'] ?? '');
    $email = cleanInput($_POST['email'] ?? '');

    $stmt = $pdo->prepare(
        'SELECT o.* FROM orders o JOIN users u ON u.id = o.user_id
         WHERE o.order_number = :num AND u.email = :email LIMIT 1'
    );
    $stmt->execute([':num' => $orderNumber, ':email' => $email]);
    $order = $stmt->fetch();

    if ($order) {
        $itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = :oid');
        $itemsStmt->execute([':oid' => $order['id']]);
        $items = $itemsStmt->fetchAll();
    } else {
        $notFound = true;
    }
} elseif (isset($_GET['order']) && isLoggedIn()) {
    // Convenience: logged-in users following the link from order-success.php
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE order_number = :num AND user_id = :uid LIMIT 1');
    $stmt->execute([':num' => cleanInput($_GET['order']), ':uid' => currentUserId()]);
    $order = $stmt->fetch();
    if ($order) {
        $itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = :oid');
        $itemsStmt->execute([':oid' => $order['id']]);
        $items = $itemsStmt->fetchAll();
    }
}

$statusSteps = ['pending' => 1, 'processing' => 2, 'shipped' => 3, 'delivered' => 4];
$currentStep = $order ? ($statusSteps[$order['status']] ?? 1) : 0;

$pageTitle = 'Track Your Order — LAURA';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container tracking-page">
  <h1>Track Your Order</h1>
  <p class="page-intro">Enter your order number and the email address used at checkout.</p>

  <form action="order-tracking.php" method="post" class="tracking-form">
    <?= csrfField() ?>
    <input type="text" name="order_number" placeholder="Order Number (e.g. LAURA-20260723-4821)" value="<?= e($_POST['order_number'] ?? '') ?>" required>
    <input type="email" name="email" placeholder="Email used at checkout" value="<?= e($_POST['email'] ?? '') ?>" required>
    <button type="submit" class="btn btn-primary">Track Order</button>
  </form>

  <?php if ($notFound): ?>
    <p class="empty-state-inline">No order found with that number and email combination. Please double-check and try again.</p>
  <?php endif; ?>

  <?php if ($order): ?>
    <?php if ($order['status'] === 'cancelled'): ?>
      <div class="order-status-box cancelled">
        <p>This order was <strong>cancelled</strong>.</p>
      </div>
    <?php else: ?>
      <div class="tracking-progress">
        <?php foreach (['pending' => 'Order Placed', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered'] as $key => $label): ?>
          <div class="tracking-step <?= $statusSteps[$key] <= $currentStep ? 'completed' : '' ?>">
            <span class="tracking-dot"></span>
            <span class="tracking-label"><?= $label ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="order-details-box">
      <h3>Order #<?= e($order['order_number']) ?></h3>
      <p>Placed on <?= date('F j, Y', strtotime($order['created_at'])) ?></p>
      <?php foreach ($items as $item): ?>
        <div class="summary-row">
          <span><?= e($item['product_name']) ?> &times; <?= (int)$item['quantity'] ?></span>
          <span><?= formatPrice($item['price'] * $item['quantity']) ?></span>
        </div>
      <?php endforeach; ?>
      <div class="summary-row summary-total"><span>Total</span><span><?= formatPrice($order['total']) ?></span></div>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
