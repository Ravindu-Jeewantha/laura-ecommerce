<?php
/**
 * wishlist.php — Save For Later Page
 * ---------------------------------------------------------------
 * Requires login (a session-only wishlist for guests would be
 * possible, but persisting to DB gives users a durable wishlist
 * across devices, which is the more useful/professional choice).
 * This file also serves as the AJAX endpoint for adding/removing
 * wishlist items when POSTed to with action=toggle.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/config/config.php';

// ----- Handle AJAX toggle (add/remove) -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();

    if (!isLoggedIn()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'login_required']);
        exit;
    }

    $productId = (int)($_POST['product_id'] ?? 0);
    $pdo = getDBConnection();

    $check = $pdo->prepare('SELECT id FROM wishlist WHERE user_id = :uid AND product_id = :pid');
    $check->execute([':uid' => currentUserId(), ':pid' => $productId]);
    $existing = $check->fetch();

    if ($existing) {
        $del = $pdo->prepare('DELETE FROM wishlist WHERE id = :id');
        $del->execute([':id' => $existing['id']]);
        $inWishlist = false;
    } else {
        $ins = $pdo->prepare('INSERT INTO wishlist (user_id, product_id) VALUES (:uid, :pid)');
        $ins->execute([':uid' => currentUserId(), ':pid' => $productId]);
        $inWishlist = true;
    }

    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'in_wishlist' => $inWishlist]);
    exit;
}

// ----- Normal page view -----
requireLogin();

$pdo = getDBConnection();
$stmt = $pdo->prepare(
    'SELECT p.* FROM wishlist w JOIN products p ON p.id = w.product_id
     WHERE w.user_id = :uid ORDER BY w.created_at DESC'
);
$stmt->execute([':uid' => currentUserId()]);
$wishlistProducts = $stmt->fetchAll();

$pageTitle = 'My Wishlist — LAURA';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <h1>My Wishlist</h1>

  <?php if (empty($wishlistProducts)): ?>
    <div class="empty-state">
      <p>Your wishlist is empty. Tap the ♡ on any product to save it here.</p>
      <a href="<?= url('shop.php') ?>" class="btn btn-primary">Explore Products</a>
    </div>
  <?php else: ?>
    <div class="product-grid" data-lazy-grid>
      <?php foreach ($wishlistProducts as $product): include __DIR__ . '/includes/product-card.php'; endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
