<?php
/**
 * cart-actions.php
 * ---------------------------------------------------------------
 * Single POST endpoint that handles all cart mutations:
 *   action=add     -> product_id, quantity, size, color
 *   action=update  -> key, quantity
 *   action=remove  -> key
 * Redirects back to the referring page with a flash message.
 * Also supports being called via fetch()/AJAX (returns JSON) when
 * the request has an X-Requested-With: XMLHttpRequest header.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/config/config.php';

$isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest');

function respond(bool $success, string $message, bool $isAjax, string $redirectTo = 'cart.php'): void
{
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success'    => $success,
            'message'    => $message,
            'cart_count' => cartItemCount(),
        ]);
        exit;
    }
    setFlash($success ? 'success' : 'error', $message);
    redirect($redirectTo);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cart.php');
}

verifyCsrfToken();

$action = $_POST['action'] ?? '';
$pdo = getDBConnection();
$referrer = $_SERVER['HTTP_REFERER'] ?? 'cart.php';

switch ($action) {

    case 'add':
        $productId = (int)($_POST['product_id'] ?? 0);
        $quantity  = max(1, (int)($_POST['quantity'] ?? 1));
        $size      = cleanInput($_POST['size'] ?? '');
        $color     = cleanInput($_POST['color'] ?? '');

        $stmt = $pdo->prepare('SELECT id, stock FROM products WHERE id = :id');
        $stmt->execute([':id' => $productId]);
        $product = $stmt->fetch();

        if (!$product) {
            respond(false, 'Product not found.', $isAjax, $referrer);
        }
        if ($product['stock'] <= 0) {
            respond(false, 'Sorry, this item is out of stock.', $isAjax, $referrer);
        }

        addToCart($productId, $quantity, $size, $color);
        respond(true, 'Added to your bag!', $isAjax, $referrer);
        break;

    case 'update':
        $key = cleanInput($_POST['key'] ?? '');
        $quantity = (int)($_POST['quantity'] ?? 1);
        updateCartQuantity($key, $quantity);
        respond(true, 'Cart updated.', $isAjax, 'cart.php');
        break;

    case 'remove':
        $key = cleanInput($_POST['key'] ?? '');
        removeCartLine($key);
        respond(true, 'Item removed from your bag.', $isAjax, 'cart.php');
        break;

    default:
        respond(false, 'Unknown cart action.', $isAjax, 'cart.php');
}
