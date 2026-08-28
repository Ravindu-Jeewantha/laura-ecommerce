<?php
/**
 * csrf.php
 * ---------------------------------------------------------------
 * Simple CSRF (Cross-Site Request Forgery) protection.
 * Every form on the site includes a hidden token generated here;
 * every POST handler must call verifyCsrfToken() before doing
 * anything with the submitted data.
 * ---------------------------------------------------------------
 */

/**
 * Return the current CSRF token, generating one if it doesn't exist yet.
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Echo a ready-to-use hidden <input> field for forms.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/**
 * Verify a submitted token against the session token.
 * Uses hash_equals() to prevent timing attacks.
 * On failure, kills the request with a 403.
 */
function verifyCsrfToken(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submitted)) {
        http_response_code(403);
        die('Security check failed. Please go back, refresh the page, and try again.');
    }
}
