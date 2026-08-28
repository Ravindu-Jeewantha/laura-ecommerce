<?php
/**
 * admin/order-detail.php — Single Order Detail / Status Update
 * ---------------------------------------------------------------
 * Full view of one order: customer info, shipping address, every
 * line item, and a status-update form.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$pdo = getDBConnection();
$orderId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT o.*, u.email, u.full_name AS customer_name FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = :id');
$stmt->execute([':id' => $orderId]);
$order = $stmt->fetch();

if (!$order) {
    setFlash('error', 'Order not found.');
    redirect('orders.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();
    $status = cleanInput($_POST['status'] ?? '');
    $allowedStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
    if (in_array($status, $allowedStatuses, true)) {
        $update = $pdo->prepare('UPDATE orders SET status = :status WHERE id = :id');
        $update->execute([':status' => $status, ':id' => $orderId]);
        setFlash('success', 'Order status updated.');
        redirect('order-detail.php?id=' . $orderId);
    }
}

$itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = :oid');
$itemsStmt->execute([':oid' => $orderId]);
$items = $itemsStmt->fetchAll();

$adminPageTitle = 'Order #' . $order['order_number'];
require_once __DIR__ . '/includes/admin-header.php';
?>

<a href="orders.php" class="see-all-link">&larr; Back to Orders</a>

<div class="admin-grid-2" style="margin-top: 16px;">
  <div class="admin-panel">
    <h2>Order Items</h2>
    <table class="admin-table">
      <thead><tr><th>Product</th><th>Size</th><th>Color</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr></thead>
      <tbody>
        <?php foreach ($items as $item): ?>
          <tr>
            <td><?= e($item['product_name']) ?></td>
            <td><?= e($item['size'] ?: '—') ?></td>
            <td><?= e($item['color'] ?: '—') ?></td>
            <td><?= (int)$item['quantity'] ?></td>
            <td><?= formatPrice($item['price']) ?></td>
            <td><?= formatPrice($item['price'] * $item['quantity']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr><td colspan="5" style="text-align:right;"><strong>Total</strong></td><td><strong><?= formatPrice($order['total']) ?></strong></td></tr>
      </tfoot>
    </table>
  </div>

  <div class="admin-panel">
    <h2>Customer &amp; Shipping</h2>
    <p><strong><?= e($order['customer_name']) ?></strong><br><?= e($order['email']) ?></p>
    <hr>
    <p>
      <?= e($order['shipping_full_name']) ?><br>
      <?= e($order['shipping_address']) ?><br>
      <?= e($order['shipping_city']) ?>, <?= e($order['shipping_postal_code']) ?><br>
      <?= e($order['shipping_country']) ?><br>
      📞 <?= e($order['shipping_phone']) ?>
    </p>
    <?php if (!empty($order['notes'])): ?>
      <hr>
      <p><strong>Order Notes:</strong><br><?= nl2br(e($order['notes'])) ?></p>
    <?php endif; ?>

    <hr>
    <form method="post" class="profile-form">
      <?= csrfField() ?>
      <div class="form-row">
        <label for="status">Order Status</label>
        <select id="status" name="status">
          <?php foreach (['pending', 'processing', 'shipped', 'delivered', 'cancelled'] as $s): ?>
            <option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-primary">Update Status</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
