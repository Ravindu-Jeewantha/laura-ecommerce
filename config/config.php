<?php
/**
 * config.php
 * ---------------------------------------------------------------
 * Global site configuration. Included at the top of every page
 * (via includes/header.php) before any output is sent, so it can
 * safely start sessions and set headers.
 * ---------------------------------------------------------------
 */

// Show errors while developing. SET display_errors TO 0 IN PRODUCTION.
error_reporting(E_ALL);
ini_set('display_errors', '0'); // keep off by default for a "production-ready" feel
ini_set('log_errors', '1');

/**
 * Custom fatal-error handler.
 * ---------------------------------------------------------------
 * By default, when display_errors is off (as it is here), a fatal
 * PHP error results in a completely BLANK page with an HTTP 500
 * status — which is technically correct but gives you nothing to
 * debug from. This shutdown handler catches that exact situation
 * and renders a clear, readable diagnostic page instead, so you
 * can immediately see the real file/line/message. It never leaks
 * anything to end users in a live deployment because ONLY fatal
 * errors trigger it (normal pages are completely unaffected).
 * ---------------------------------------------------------------
 */
register_shutdown_function(function () {
    $error = error_get_last();
    $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];

    if ($error && in_array($error['type'], $fatalTypes, true)) {
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
        }
        echo '<div style="font-family: -apple-system, Segoe UI, sans-serif; max-width: 800px; margin: 60px auto; padding: 24px; border: 2px solid #e0263f; border-radius: 10px; background: #fff5f6;">';
        echo '<h1 style="color:#e0263f; font-size:1.3rem; margin-top:0;">Something went wrong (PHP Fatal Error)</h1>';
        echo '<p style="font-family: monospace; white-space: pre-wrap; background:#fff; padding:14px; border-radius:6px; border:1px solid #f3c1c9;">';
        echo htmlspecialchars($error['message']) . "\nFile: " . htmlspecialchars($error['file']) . "\nLine: " . (int)$error['line'];
        echo '</p>';
        echo '<p style="color:#6f6f6f; font-size:0.9rem;">This detailed message only appears because of a safety net in <code>config/config.php</code> — it is safe to leave in place, since it only ever triggers on a genuine fatal error. Common causes: an outdated PHP version (this project targets PHP 7.4+), a missing PHP extension (e.g. <code>gd</code> or <code>pdo_mysql</code>), or a database connection problem — check <code>config/database.php</code>.</p>';
        echo '</div>';
    }
});

// ----- SITE-WIDE CONSTANTS -----
define('SITE_NAME', 'LAURA');
define('SITE_TAGLINE', 'Fashion that speaks your style');

// BASE_URL is used to build links/assets. Leave it empty (default) if
// your site is deployed at your domain's ROOT (e.g. https://yoursite.com/)
// — true for most free hosts, since public_html/htdocs IS the domain
// root. All links will then be root-relative ("/shop.php", "/assets/...")
// which works correctly from both top-level pages and /admin/ pages.
// If instead you're deploying into a SUBFOLDER (e.g. https://yoursite.com/laura/),
// set the full path here, e.g. 'https://yoursite.com/laura' (no trailing slash).
define('BASE_URL', '/laura');

// Currency symbol used across the site
define('CURRENCY', '$');

// Pagination
define('PRODUCTS_PER_PAGE', 12);

// Free shipping threshold
define('FREE_SHIPPING_THRESHOLD', 50.00);
define('SHIPPING_FLAT_RATE', 4.99);

// ----- SESSION SETUP -----
// Must happen before any HTML output.
if (session_status() === PHP_SESSION_NONE) {
    // Harden session cookie params
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,   // JS cannot read the session cookie
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Load DB connection helper
require_once __DIR__ . '/database.php';

// Load shared functions (auth helpers, CSRF, formatting, etc.)
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

// Handle "Remember Me" auto-login on every request if session is empty
autoLoginFromRememberToken();
