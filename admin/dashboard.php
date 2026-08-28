<?php
/**
 * admin/dashboard.php
 * ---------------------------------------------------------------
 * Basic analytics overview: total sales, order counts by status,
 * and a top-5 popular products table — all computed with simple
 * aggregate SQL queries (no external charting library needed to
 * keep hosting requirements minimal).
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$pdo = getDBConnection();

$totalSales   = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status != 'cancelled'")->fetchColumn();
$totalOrders  = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalProducts = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalCustomers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();

$pendingOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$lowStock = $pdo->query('SELECT * FROM products WHERE stock <= 10 ORDER BY stock ASC LIMIT 5')->fetchAll();

$topProducts = $pdo->query('SELECT * FROM products ORDER BY sold_count DESC LIMIT 5')->fetchAll();

$recentOrders = $pdo->query(
    'SELECT o.*, u.email FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC LIMIT 8'
)->fetchAll();

// Simple sales-by-day for the last 7 days (used to draw a lightweight bar chart in pure CSS)
$salesByDay = $pdo->query(
    "SELECT DATE(created_at) AS day, SUM(total) AS total
     FROM orders WHERE status != 'cancelled' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
     GROUP BY DATE(created_at) ORDER BY day ASC"
)->fetchAll();
$maxDaySale = max(array_map(fn($r) => (float)$r['total'], $salesByDay) ?: [0, 1]);

$adminPageTitle = 'Dashboard';
require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="stat-cards">
  <div class="stat-card">
    <p class="stat-label">Total Sales</p>
    <p class="stat-value"><?= formatPrice($totalSales) ?></p>
  </div>
  <div class="stat-card">
    <p class="stat-label">Total Orders</p>
    <p class="stat-value"><?= $totalOrders ?></p>
  </div>
  <div class="stat-card">
    <p class="stat-label">Products</p>
    <p class="stat-value"><?= $totalProducts ?></p>
  </div>
  <div class="stat-card">
    <p class="stat-label">Customers</p>
    <p class="stat-value"><?= $totalCustomers ?></p>
  </div>
  <div class="stat-card stat-card-alert">
    <p class="stat-label">Pending Orders</p>
    <p class="stat-value"><?= $pendingOrders ?></p>
  </div>
</div>

<div class="admin-grid-2">
  <div class="admin-panel">
    <h2>Sales — Last 7 Days</h2>
    <div class="mini-bar-chart">
      <?php if (empty($salesByDay)): ?>
        <p class="empty-state-inline">No sales recorded in the last 7 days.</p>
      <?php else: ?>
        <?php foreach ($salesByDay as $row): ?>
          <div class="mini-bar-col">
            <div class="mini-bar" style="height: <?= $maxDaySale > 0 ? max(4, (int)(($row['total'] / $maxDaySale) * 100)) : 4 ?>%"></div>
            <span class="mini-bar-label"><?= date('M j', strtotime($row['day'])) ?></span>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <div class="admin-panel">
    <h2>Top Selling Products</h2>
    <table class="admin-table">
      <thead><tr><th>Product</th><th>Sold</th><th>Stock</th></tr></thead>
      <tbody>
        <?php foreach ($topProducts as $p): ?>
          <tr>
            <td><?= e($p['name']) ?></td>
            <td><?= (int)$p['sold_count'] ?></td>
            <td><?= (int)$p['stock'] ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="admin-grid-2">
  <div class="admin-panel">
    <h2>Recent Orders</h2>
    <table class="admin-table">
      <thead><tr><th>Order #</th><th>Customer</th><th>Total</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($recentOrders as $o): ?>
          <tr>
            <td><a href="order-detail.php?id=<?= (int)$o['id'] ?>"><?= e($o['order_number']) ?></a></td>
            <td><?= e($o['email']) ?></td>
            <td><?= formatPrice($o['total']) ?></td>
            <td><span class="status-badge status-<?= e($o['status']) ?>"><?= ucfirst($o['status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <a href="orders.php" class="see-all-link">View all orders &rarr;</a>
  </div>

  <div class="admin-panel">
    <h2>Low Stock Alert</h2>
    <table class="admin-table">
      <thead><tr><th>Product</th><th>Stock</th></tr></thead>
      <tbody>
        <?php if (empty($lowStock)): ?>
          <tr><td colspan="2">All products are well stocked. 🎉</td></tr>
        <?php endif; ?>
        <?php foreach ($lowStock as $p): ?>
          <tr>
            <td><a href="product-form.php?id=<?= (int)$p['id'] ?>"><?= e($p['name']) ?></a></td>
            <td><span class="stock-warning"><?= (int)$p['stock'] ?> left</span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
