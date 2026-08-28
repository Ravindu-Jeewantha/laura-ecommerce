<?php
/**
 * admin/orders.php — Order Management
 * ---------------------------------------------------------------
 * Lists all orders with filtering by status, and allows quick
 * status updates directly from the list (also available on the
 * order-detail.php page for a full view of line items).
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$pdo = getDBConnection();

// ----- Handle inline status update -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    verifyCsrfToken();
    $orderId = (int)($_POST['order_id'] ?? 0);
    $status = cleanInput($_POST['status'] ?? '');
    $allowedStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];

    if (in_array($status, $allowedStatuses, true)) {
        $stmt = $pdo->prepare('UPDATE orders SET status = :status WHERE id = :id');
        $stmt->execute([':status' => $status, ':id' => $orderId]);
        setFlash('success', 'Order status updated.');
    }
    redirect('orders.php' . (isset($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
}

// ----- Filter -----
$statusFilter = cleanInput($_GET['status'] ?? '');
$where = '';
$params = [];
if ($statusFilter !== '' && in_array($statusFilter, ['pending', 'processing', 'shipped', 'delivered', 'cancelled'], true)) {
    $where = 'WHERE o.status = :status';
    $params[':status'] = $statusFilter;
}

$stmt = $pdo->prepare("SELECT o.*, u.email, u.full_name FROM orders o JOIN users u ON u.id = o.user_id $where ORDER BY o.created_at DESC");
$stmt->execute($params);
$orders = $stmt->fetchAll();

$adminPageTitle = 'Orders';
require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-toolbar">
  <div class="status-filter-tabs">
    <a href="orders.php" class="<?= $statusFilter === '' ? 'active' : '' ?>">All</a>
    <?php foreach (['pending', 'processing', 'shipped', 'delivered', 'cancelled'] as $s): ?>
      <a href="?status=<?= $s ?>" class="<?= $statusFilter === $s ? 'active' : '' ?>"><?= ucfirst($s) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<div class="admin-panel">
  <table class="admin-table">
    <thead><tr><th>Order #</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php if (empty($orders)): ?>
        <tr><td colspan="6">No orders found.</td></tr>
      <?php endif; ?>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td><a href="order-detail.php?id=<?= (int)$o['id'] ?>"><?= e($o['order_number']) ?></a></td>
          <td><?= e($o['full_name']) ?><br><small><?= e($o['email']) ?></small></td>
          <td><?= date('M j, Y', strtotime($o['created_at'])) ?></td>
          <td><?= formatPrice($o['total']) ?></td>
          <td><span class="status-badge status-<?= e($o['status']) ?>"><?= ucfirst($o['status']) ?></span></td>
          <td>
            <form method="post" class="inline-status-form">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="update_status">
              <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
              <select name="status" onchange="this.form.submit()">
                <?php foreach (['pending', 'processing', 'shipped', 'delivered', 'cancelled'] as $s): ?>
                  <option value="<?= $s ?>" <?= $o['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
              </select>
            </form>
            <a href="order-detail.php?id=<?= (int)$o['id'] ?>" class="btn btn-sm btn-outline">View</a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
