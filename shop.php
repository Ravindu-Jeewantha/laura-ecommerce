<?php
/**
 * shop.php — Product Listing Page
 * ---------------------------------------------------------------
 * Supports:
 *  - Category filter (?category=ID)
 *  - Price range filter (?min_price=&max_price=)
 *  - Rating filter (?rating=4)
 *  - Sale-only filter (?sale=1)
 *  - Text search (?search=)
 *  - Sorting (?sort=newest|price_low|price_high|popular|rating)
 *  - Pagination (?page=N)
 * All inputs are validated/cast to safe types and queried using
 * prepared statements — never raw string concatenation of user input.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/config/config.php';
$pdo = getDBConnection();

// ----- Read + sanitize filters from the query string -----
$categoryId = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$minPrice   = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$maxPrice   = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 0;
$minRating  = isset($_GET['rating']) ? (float)$_GET['rating'] : 0;
$saleOnly   = isset($_GET['sale']) && $_GET['sale'] == '1';
$search     = isset($_GET['search']) ? cleanInput($_GET['search']) : '';
$sort       = isset($_GET['sort']) ? cleanInput($_GET['sort']) : 'newest';
$page       = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

$allowedSorts = ['newest', 'price_low', 'price_high', 'popular', 'rating'];
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'newest';
}

// ----- Build the WHERE clause dynamically but SAFELY (bound params only) -----
$where  = [];
$params = [];

if ($categoryId > 0) {
    $where[] = 'category_id = :category_id';
    $params[':category_id'] = $categoryId;
}
if ($minPrice > 0) {
    $where[] = 'COALESCE(sale_price, price) >= :min_price';
    $params[':min_price'] = $minPrice;
}
if ($maxPrice > 0) {
    $where[] = 'COALESCE(sale_price, price) <= :max_price';
    $params[':max_price'] = $maxPrice;
}
if ($minRating > 0) {
    $where[] = 'rating >= :min_rating';
    $params[':min_rating'] = $minRating;
}
if ($saleOnly) {
    $where[] = 'sale_price IS NOT NULL AND sale_price > 0 AND sale_price < price';
}
if ($search !== '') {
    $where[] = '(name LIKE :search OR description LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}

$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// ----- Sorting -----
if ($sort === 'price_low') {
    $orderBy = 'COALESCE(sale_price, price) ASC';
} elseif ($sort === 'price_high') {
    $orderBy = 'COALESCE(sale_price, price) DESC';
} elseif ($sort === 'popular') {
    $orderBy = 'sold_count DESC';
} elseif ($sort === 'rating') {
    $orderBy = 'rating DESC';
} else {
    $orderBy = 'created_at DESC';
}

// ----- Count total matches (for pagination) -----
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products $whereSql");
$countStmt->execute($params);
$totalProducts = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalProducts / PRODUCTS_PER_PAGE));
$page = min($page, $totalPages);
$offset = ($page - 1) * PRODUCTS_PER_PAGE;

// ----- Fetch the page of products -----
$sql = "SELECT * FROM products $whereSql ORDER BY $orderBy LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':limit', PRODUCTS_PER_PAGE, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();

// Categories for filter sidebar
$categories = $pdo->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll();

$pageTitle = $search !== '' ? 'Search results for "' . $search . '" — LAURA' : 'Shop All — LAURA';
require_once __DIR__ . '/includes/header.php';

// Helper to rebuild the query string while overriding one param (for sort links, pagination)
function shopUrlWith(array $override): string
{
    $params = array_merge($_GET, $override);
    return 'shop.php?' . http_build_query($params);
}
?>

<div class="container shop-page">
  <div class="shop-header">
    <h1><?= $search !== '' ? 'Search results for "' . e($search) . '"' : 'Shop All' ?></h1>
    <p class="result-count"><?= $totalProducts ?> product<?= $totalProducts !== 1 ? 's' : '' ?> found</p>
  </div>

  <div class="shop-layout">
    <!-- ============ FILTER SIDEBAR ============ -->
    <aside class="shop-filters">
      <button class="filter-toggle-mobile" id="filterToggleMobile">Filters &amp; Sort ▾</button>
      <form method="get" action="shop.php" id="filterForm" class="filter-form">
        <?php if ($search !== ''): ?><input type="hidden" name="search" value="<?= e($search) ?>"><?php endif; ?>

        <div class="filter-group">
          <h3>Category</h3>
          <label class="filter-radio"><input type="radio" name="category" value="0" <?= $categoryId === 0 ? 'checked' : '' ?>> All</label>
          <?php foreach ($categories as $cat): ?>
            <label class="filter-radio">
              <input type="radio" name="category" value="<?= (int)$cat['id'] ?>" <?= $categoryId === (int)$cat['id'] ? 'checked' : '' ?>>
              <?= e($cat['name']) ?>
            </label>
          <?php endforeach; ?>
        </div>

        <div class="filter-group">
          <h3>Price Range</h3>
          <div class="price-range-inputs">
            <input type="number" name="min_price" placeholder="Min" min="0" value="<?= $minPrice > 0 ? e((string)$minPrice) : '' ?>">
            <span>&ndash;</span>
            <input type="number" name="max_price" placeholder="Max" min="0" value="<?= $maxPrice > 0 ? e((string)$maxPrice) : '' ?>">
          </div>
        </div>

        <div class="filter-group">
          <h3>Minimum Rating</h3>
          <?php foreach ([4, 3, 2] as $r): ?>
            <label class="filter-radio">
              <input type="radio" name="rating" value="<?= $r ?>" <?= (int)$minRating === $r ? 'checked' : '' ?>>
              <?= str_repeat('★', $r) ?><?= str_repeat('☆', 5 - $r) ?> &amp; up
            </label>
          <?php endforeach; ?>
          <label class="filter-radio"><input type="radio" name="rating" value="0" <?= $minRating == 0 ? 'checked' : '' ?>> Any rating</label>
        </div>

        <div class="filter-group">
          <label class="filter-checkbox">
            <input type="checkbox" name="sale" value="1" <?= $saleOnly ? 'checked' : '' ?>> On Sale Only
          </label>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Apply Filters</button>
        <a href="shop.php" class="clear-filters-link">Clear all filters</a>
      </form>
    </aside>

    <!-- ============ PRODUCT GRID ============ -->
    <div class="shop-results">
      <div class="sort-bar">
        <label for="sortSelect">Sort by:</label>
        <select id="sortSelect" onchange="window.location.href=this.value">
          <?php foreach (['newest' => 'Newest', 'price_low' => 'Price: Low to High', 'price_high' => 'Price: High to Low', 'popular' => 'Most Popular', 'rating' => 'Top Rated'] as $val => $label): ?>
            <option value="<?= e(shopUrlWith(['sort' => $val])) ?>" <?= $sort === $val ? 'selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <?php if (empty($products)): ?>
        <div class="empty-state">
          <p>No products matched your filters.</p>
          <a href="shop.php" class="btn btn-outline">Reset Filters</a>
        </div>
      <?php else: ?>
        <div class="product-grid" data-lazy-grid>
          <?php foreach ($products as $product): include __DIR__ . '/includes/product-card.php'; endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
          <div class="pagination">
            <?php if ($page > 1): ?><a href="<?= e(shopUrlWith(['page' => $page - 1])) ?>" class="page-link">&laquo; Prev</a><?php endif; ?>
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
              <a href="<?= e(shopUrlWith(['page' => $p])) ?>" class="page-link <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
            <?php if ($page < $totalPages): ?><a href="<?= e(shopUrlWith(['page' => $page + 1])) ?>" class="page-link">Next &raquo;</a><?php endif; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
