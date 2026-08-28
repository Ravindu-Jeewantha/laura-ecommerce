<?php
/**
 * newsletter.php
 * ---------------------------------------------------------------
 * Handles the footer newsletter signup form. Stores unique emails
 * in `newsletter_subscribers`. Silently ignores duplicate emails
 * (still shows a friendly success message either way).
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
verifyCsrfToken();

$email = cleanInput($_POST['email'] ?? '');
$referrer = $_SERVER['HTTP_REFERER'] ?? 'index.php';

if (!isValidEmail($email)) {
    setFlash('error', 'Please enter a valid email address.');
    redirect($referrer);
}

$pdo = getDBConnection();
try {
    $stmt = $pdo->prepare('INSERT INTO newsletter_subscribers (email) VALUES (:email)');
    $stmt->execute([':email' => $email]);
} catch (PDOException $e) {
    // Duplicate email (unique constraint) — not an error from the user's perspective.
}

setFlash('success', 'Thanks for subscribing! Watch your inbox for exclusive deals.');
redirect($referrer);
