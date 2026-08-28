<?php
/**
 * review-submit.php
 * ---------------------------------------------------------------
 * Handles submission of a product review. Requires login.
 * Recalculates the product's aggregate rating/rating_count after
 * insert so product cards & detail pages stay accurate.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/config/config.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
verifyCsrfToken();

$pdo = getDBConnection();

$productId = (int)($_POST['product_id'] ?? 0);
$rating    = (int)($_POST['rating'] ?? 0);
$comment   = cleanInput($_POST['comment'] ?? '');

// Fetch product slug for redirect + validation that it exists
$stmt = $pdo->prepare('SELECT id, slug FROM products WHERE id = :id');
$stmt->execute([':id' => $productId]);
$product = $stmt->fetch();

if (!$product) {
    setFlash('error', 'Product not found.');
    redirect('shop.php');
}

if ($rating < 1 || $rating > 5 || $comment === '') {
    setFlash('error', 'Please provide a rating and a comment.');
    redirect('product.php?slug=' . urlencode($product['slug']));
}

// Insert the review
$insert = $pdo->prepare('INSERT INTO reviews (user_id, product_id, rating, comment) VALUES (:uid, :pid, :rating, :comment)');
$insert->execute([
    ':uid'     => currentUserId(),
    ':pid'     => $productId,
    ':rating'  => $rating,
    ':comment' => $comment,
]);

// Recalculate aggregate rating for the product
$agg = $pdo->prepare('SELECT AVG(rating) AS avg_rating, COUNT(*) AS cnt FROM reviews WHERE product_id = :pid');
$agg->execute([':pid' => $productId]);
$result = $agg->fetch();

$update = $pdo->prepare('UPDATE products SET rating = :rating, rating_count = :cnt WHERE id = :id');
$update->execute([
    ':rating' => round((float)$result['avg_rating'], 1),
    ':cnt'    => (int)$result['cnt'],
    ':id'     => $productId,
]);

setFlash('success', 'Thanks for your review!');
redirect('product.php?slug=' . urlencode($product['slug']));
