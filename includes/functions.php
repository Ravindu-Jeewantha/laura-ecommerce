<?php
/**
 * functions.php
 * ---------------------------------------------------------------
 * General-purpose helper functions used across the whole site:
 * sanitization, formatting, redirects, flash messages, etc.
 * ---------------------------------------------------------------
 */

/**
 * Escape a string for safe HTML output. Use this EVERY time you
 * print user-supplied or database data into HTML.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Trim + strip tags from raw input (form fields, query strings).
 */
function cleanInput(?string $value): string
{
    return trim(strip_tags($value ?? ''));
}

/**
 * Format a number as a price string, e.g. 1234.5 -> "$1,234.50"
 */
function formatPrice(float $amount): string
{
    return CURRENCY . number_format($amount, 2);
}

/**
 * Redirect the browser to another page and stop execution.
 * Must be called before any HTML output.
 */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/**
 * Flash messages: store a one-time message in the session to be
 * displayed on the NEXT page load (e.g. after a redirect), then
 * consumed (removed) once read.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function getFlashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/**
 * Turn a product name into a URL-friendly slug.
 * e.g. "Floral Wrap Dress" -> "floral-wrap-dress"
 */
function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

/**
 * Split a comma-separated DB field ("XS,S,M,L") into a clean array.
 */
function splitCsv(?string $value): array
{
    if (empty($value)) {
        return [];
    }
    return array_filter(array_map('trim', explode(',', $value)));
}

/**
 * Get the first image path for a product's "images" CSV field.
 * Falls back to a placeholder graphic if none is set.
 */
function firstProductImage(?string $images): string
{
    $list = splitCsv($images);
    return !empty($list) ? asset('images/' . $list[0]) : asset('images/products/placeholder-dress1.svg');
}

/**
 * Build a full list of image URLs for a product gallery.
 */
function productImageList(?string $images): array
{
    $list = splitCsv($images);
    if (empty($list)) {
        return [asset('images/products/placeholder-dress1.svg')];
    }
    return array_map(fn($img) => asset('images/' . $img), $list);
}

/**
 * Build a URL to a static asset, respecting BASE_URL if it's set.
 * IMPORTANT: when BASE_URL is empty we return a ROOT-RELATIVE path
 * (leading "/"), not a page-relative one. This is what makes links
 * and asset tags work correctly both from top-level pages (e.g.
 * /index.php) AND from the /admin/ subdirectory (e.g.
 * /admin/dashboard.php) without duplicating templates. This assumes
 * the site is deployed at your domain's root (true for most free
 * hosts, where public_html/htdocs IS the domain root). If you
 * deploy into a subfolder instead, set BASE_URL in config/config.php.
 */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    return (defined('BASE_URL') && BASE_URL !== '') ? BASE_URL . '/assets/' . $path : '/assets/' . $path;
}

/**
 * Build a site-relative URL, respecting BASE_URL if set.
 * See the note on asset() above regarding root-relative paths.
 */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return (defined('BASE_URL') && BASE_URL !== '') ? BASE_URL . '/' . $path : '/' . $path;
}

/**
 * Calculate the effective (displayed) price of a product row,
 * taking sale_price into account if present and lower than price.
 */
function effectivePrice(array $product): float
{
    if (!empty($product['sale_price']) && (float)$product['sale_price'] > 0 && (float)$product['sale_price'] < (float)$product['price']) {
        return (float)$product['sale_price'];
    }
    return (float)$product['price'];
}

/**
 * Percentage discount for a product, or 0 if not on sale.
 */
function discountPercent(array $product): int
{
    if (!empty($product['sale_price']) && (float)$product['sale_price'] > 0 && (float)$product['sale_price'] < (float)$product['price']) {
        return (int)round((1 - ((float)$product['sale_price'] / (float)$product['price'])) * 100);
    }
    return 0;
}

/**
 * Generate a unique, human-friendly order number, e.g. LAURA-20260723-4821
 */
function generateOrderNumber(): string
{
    return 'LAURA-' . date('Ymd') . '-' . random_int(1000, 9999);
}

/**
 * Validate an email address.
 */
function isValidEmail(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Get current cart contents. Guests use a PHP session array;
 * logged-in users use the session too (kept in sync with the
 * `cart` DB table on login/logout) so checkout logic is identical
 * either way. See includes/auth.php for the sync logic.
 *
 * Cart item shape:
 * ['product_id' => int, 'quantity' => int, 'size' => string, 'color' => string]
 */
function &getCart(): array
{
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    return $_SESSION['cart'];
}

/**
 * Build a unique key for a cart line based on product+size+color,
 * so the same product in a different size/color is a separate line.
 */
function cartLineKey(int $productId, string $size, string $color): string
{
    return $productId . '|' . $size . '|' . $color;
}

/**
 * Add an item to the session cart (and persists to DB if logged in).
 */
function addToCart(int $productId, int $qty, string $size = '', string $color = ''): void
{
    $cart = &getCart();
    $key = cartLineKey($productId, $size, $color);

    if (isset($cart[$key])) {
        $cart[$key]['quantity'] += $qty;
    } else {
        $cart[$key] = [
            'product_id' => $productId,
            'quantity'   => $qty,
            'size'       => $size,
            'color'      => $color,
        ];
    }

    if (isLoggedIn()) {
        persistCartItemToDb($productId, $cart[$key]['quantity'], $size, $color, true);
    }
}

/**
 * Update quantity for a specific cart line.
 */
function updateCartQuantity(string $key, int $qty): void
{
    $cart = &getCart();
    if (!isset($cart[$key])) {
        return;
    }
    if ($qty <= 0) {
        removeCartLine($key);
        return;
    }
    $cart[$key]['quantity'] = $qty;

    if (isLoggedIn()) {
        persistCartItemToDb($cart[$key]['product_id'], $qty, $cart[$key]['size'], $cart[$key]['color'], false);
    }
}

/**
 * Remove one line item from the cart.
 */
function removeCartLine(string $key): void
{
    $cart = &getCart();
    if (isset($cart[$key])) {
        $item = $cart[$key];
        unset($cart[$key]);
        if (isLoggedIn()) {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare('DELETE FROM cart WHERE user_id = :uid AND product_id = :pid AND size <=> :size AND color <=> :color');
            $stmt->execute([
                ':uid' => currentUserId(),
                ':pid' => $item['product_id'],
                ':size' => $item['size'],
                ':color' => $item['color'],
            ]);
        }
    }
}

/**
 * Save/update a single cart line to the `cart` table for a logged-in user.
 */
function persistCartItemToDb(int $productId, int $qty, string $size, string $color, bool $increment): void
{
    $pdo = getDBConnection();
    $uid = currentUserId();

    $stmt = $pdo->prepare('SELECT id, quantity FROM cart WHERE user_id = :uid AND product_id = :pid AND size <=> :size AND color <=> :color');
    $stmt->execute([':uid' => $uid, ':pid' => $productId, ':size' => $size, ':color' => $color]);
    $existing = $stmt->fetch();

    if ($existing) {
        $newQty = $increment ? $existing['quantity'] + $qty : $qty;
        $upd = $pdo->prepare('UPDATE cart SET quantity = :qty WHERE id = :id');
        $upd->execute([':qty' => $newQty, ':id' => $existing['id']]);
    } else {
        $ins = $pdo->prepare('INSERT INTO cart (user_id, product_id, quantity, size, color) VALUES (:uid, :pid, :qty, :size, :color)');
        $ins->execute([':uid' => $uid, ':pid' => $productId, ':qty' => $qty, ':size' => $size, ':color' => $color]);
    }
}

/**
 * Total number of items (sum of quantities) currently in the cart.
 */
function cartItemCount(): int
{
    $cart = getCart();
    return array_sum(array_column($cart, 'quantity'));
}

/**
 * Empty the cart (session + DB row for logged-in users). Called after checkout.
 */
function clearCart(): void
{
    $_SESSION['cart'] = [];
    if (isLoggedIn()) {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare('DELETE FROM cart WHERE user_id = :uid');
        $stmt->execute([':uid' => currentUserId()]);
    }
}

/**
 * Fetch full product rows for every line currently in the cart,
 * merged with quantity/size/color, ready for display on cart/checkout pages.
 */
function getCartDetails(): array
{
    $cart = getCart();
    if (empty($cart)) {
        return [];
    }

    $pdo = getDBConnection();
    $ids = array_unique(array_column($cart, 'product_id'));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute(array_values($ids));
    $products = [];
    foreach ($stmt->fetchAll() as $row) {
        $products[$row['id']] = $row;
    }

    $details = [];
    foreach ($cart as $key => $line) {
        if (!isset($products[$line['product_id']])) {
            continue; // product may have been deleted
        }
        $product = $products[$line['product_id']];
        $price = effectivePrice($product);
        $details[] = [
            'key'        => $key,
            'product'    => $product,
            'quantity'   => $line['quantity'],
            'size'       => $line['size'],
            'color'      => $line['color'],
            'unit_price' => $price,
            'line_total' => $price * $line['quantity'],
        ];
    }
    return $details;
}

/**
 * Calculate cart subtotal, shipping, and grand total.
 */
function getCartTotals(): array
{
    $details = getCartDetails();
    $subtotal = array_sum(array_column($details, 'line_total'));
    $shipping = ($subtotal >= FREE_SHIPPING_THRESHOLD || $subtotal == 0) ? 0 : SHIPPING_FLAT_RATE;
    $total = $subtotal + $shipping;
    return ['subtotal' => $subtotal, 'shipping' => $shipping, 'total' => $total];
}

/**
 * Star rating HTML helper — renders filled/empty stars for a numeric rating.
 */
function renderStars(float $rating): string
{
    $full = (int)floor($rating);
    $half = ($rating - $full) >= 0.5 ? 1 : 0;
    $empty = 5 - $full - $half;
    $html = str_repeat('<i class="fa-star filled">★</i>', $full);
    if ($half) {
        $html .= '<i class="fa-star half">★</i>';
    }
    $html .= str_repeat('<i class="fa-star">☆</i>', $empty);
    return $html;
}

/**
 * Simple time-ago formatter for reviews/orders.
 */
function timeAgo(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hr ago';
    if ($diff < 2592000) return floor($diff / 86400) . ' days ago';
    return date('M j, Y', strtotime($datetime));
}

/**
 * resizeAndSaveImage()
 * ---------------------------------------------------------------
 * Resizes an uploaded product photo down to a sensible max size and
 * re-saves it at a reasonable compression quality, so large phone-
 * camera photos don't bloat page load times. Preserves aspect ratio
 * (never upscales). Requires the GD extension, which ships enabled
 * by default on WAMP and virtually all PHP hosts (including free
 * ones like InfinityFree/000webhost). SVGs are vector graphics and
 * are copied through unchanged rather than rasterized.
 *
 * @param string $tmpPath      The PHP temp upload path ($_FILES[...]['tmp_name'])
 * @param string $destination  Full filesystem path to save the final file to
 * @param string $ext          File extension (jpg/jpeg/png/webp/svg), lowercase
 * @param int    $maxWidth     Max output width in pixels
 * @param int    $maxHeight    Max output height in pixels
 * @param int    $quality      JPEG/WEBP quality 0-100 (ignored for PNG, which uses compression level instead)
 * @return bool                True on success
 */
function resizeAndSaveImage(string $tmpPath, string $destination, string $ext, int $maxWidth = 900, int $maxHeight = 1125, int $quality = 82): bool
{
    // SVGs are vector — just copy them through as-is, no rasterizing needed.
    if ($ext === 'svg') {
        return copy($tmpPath, $destination);
    }

    // If GD isn't available for some reason, fall back to a plain copy
    // rather than failing the whole upload.
    if (!extension_loaded('gd')) {
        return copy($tmpPath, $destination);
    }

    $imageInfo = @getimagesize($tmpPath);
    if ($imageInfo === false) {
        return false;
    }
    [$origWidth, $origHeight] = $imageInfo;

    // Create a GD image resource from the uploaded file based on its type.
    switch ($ext) {
        case 'jpg':
        case 'jpeg':
            $source = @imagecreatefromjpeg($tmpPath);
            break;
        case 'png':
            $source = @imagecreatefrompng($tmpPath);
            break;
        case 'webp':
            $source = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmpPath) : false;
            break;
        default:
            $source = false;
    }

    if (!$source) {
        // Unsupported/corrupt image — fall back to a plain copy so the
        // upload doesn't fail outright.
        return copy($tmpPath, $destination);
    }

    // Work out target dimensions, never upscaling beyond the original.
    $ratio = min($maxWidth / $origWidth, $maxHeight / $origHeight, 1);
    $newWidth = (int)round($origWidth * $ratio);
    $newHeight = (int)round($origHeight * $ratio);

    $resized = imagecreatetruecolor($newWidth, $newHeight);

    // Preserve transparency for PNG/WEBP instead of turning it black.
    if ($ext === 'png' || $ext === 'webp') {
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
        imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, $transparent);
    }

    imagecopyresampled($resized, $source, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);

    $saved = false;
    switch ($ext) {
        case 'jpg':
        case 'jpeg':
            $saved = imagejpeg($resized, $destination, $quality);
            break;
        case 'png':
            // PNG compression is 0 (none) to 9 (max); map our 0-100 quality roughly onto that scale.
            $pngCompression = (int)round((100 - $quality) / 10);
            $saved = imagepng($resized, $destination, max(0, min(9, $pngCompression)));
            break;
        case 'webp':
            $saved = function_exists('imagewebp') ? imagewebp($resized, $destination, $quality) : false;
            break;
    }

    imagedestroy($source);
    imagedestroy($resized);

    return $saved;
}
