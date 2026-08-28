<?php
/**
 * admin/products.php — Product Management (list + delete)
 * ---------------------------------------------------------------
 * Lists all products with search + category filter, links out to
 * product-form.php for add/edit, and handles delete via POST.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$pdo = getDBConnection();

// ----- Handle delete -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verifyCsrfToken();
    $id = (int)($_POST['id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
    $stmt->execute([':id' => $id]);
    setFlash('success', 'Product deleted.');
    redirect('products.php');
}

// ----- Filters -----
$search = cleanInput($_GET['search'] ?? '');
$categoryId = (int)($_GET['category'] ?? 0);

$where = [];
$params = [];
if ($search !== '') {
    $where[] = 'p.name LIKE :search';
    $params[':search'] = '%' . $search . '%';
}
if ($categoryId > 0) {
    $where[] = 'p.category_id = :cat';
    $params[':cat'] = $categoryId;
}
$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id $whereSql ORDER BY p.created_at DESC");
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();

$adminPageTitle = 'Products';
require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-toolbar">
  <form method="get" class="admin-filter-form">
    <input type="text" name="search" placeholder="Search products..." value="<?= e($search) ?>">
    <select name="category" onchange="this.form.submit()">
      <option value="0">All Categories</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?= (int)$cat['id'] ?>" <?= $categoryId === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-outline">Filter</button>
  </form>
  <a href="product-form.php" class="btn btn-primary">+ Add Product</a>
</div>

<div class="admin-panel">
  <table class="admin-table">
    <thead>
      <tr><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Rating</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php if (empty($products)): ?>
        <tr><td colspan="7">No products found.</td></tr>
      <?php endif; ?>
      <?php foreach ($products as $p): ?>
        <tr>
          <td><img src="<?= e(firstProductImage($p['images'])) ?>" alt="" class="admin-table-thumb"></td>
          <td><?= e($p['name']) ?></td>
          <td><?= e($p['category_name']) ?></td>
          <td>
            <?= formatPrice(effectivePrice($p)) ?>
            <?php if (discountPercent($p) > 0): ?><br><s class="price-original"><?= formatPrice($p['price']) ?></s><?php endif; ?>
          </td>
          <td><?= (int)$p['stock'] <= 10 ? '<span class="stock-warning">' . (int)$p['stock'] . '</span>' : (int)$p['stock'] ?></td>
          <td><?= number_format((float)$p['rating'], 1) ?> ★</td>
          <td class="admin-table-actions">
            <a href="product-form.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
            <form method="post" onsubmit="return confirm('Delete this product permanently?');" style="display:inline;">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
              <button type="submit" class="btn btn-sm btn-danger">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
