<?php
/**
 * search-suggest.php
 * ---------------------------------------------------------------
 * AJAX endpoint powering the header search-box autocomplete.
 * Called via fetch() from assets/js/main.js as the user types.
 * Returns a small JSON list of matching products (name, slug,
 * image, price) — capped at 6 results to keep the dropdown tidy.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/config/config.php';

header('Content-Type: application/json');

$query = cleanInput($_GET['q'] ?? '');

if (mb_strlen($query) < 2) {
    echo json_encode([]);
    exit;
}

$pdo = getDBConnection();
$stmt = $pdo->prepare(
    'SELECT name, slug, images, price, sale_price FROM products
     WHERE name LIKE :q ORDER BY sold_count DESC LIMIT 6'
);
$stmt->execute([':q' => '%' . $query . '%']);
$results = $stmt->fetchAll();

$output = array_map(function ($p) {
    return [
        'name'  => $p['name'],
        'slug'  => $p['slug'],
        'image' => firstProductImage($p['images']),
        'price' => formatPrice(effectivePrice($p)),
        'url'   => url('product.php?slug=' . urlencode($p['slug'])),
    ];
}, $results);

echo json_encode($output);
