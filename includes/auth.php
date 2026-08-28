<?php
/**
 * auth.php
 * ---------------------------------------------------------------
 * All authentication-related helpers: login state checks, guards
 * for protected pages, and the "Remember Me" auto-login flow.
 * Uses native PHP sessions (NOT JWT) per project requirements.
 * ---------------------------------------------------------------
 */

/** Is anyone (customer or admin) logged in? */
function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

/** Is the logged-in user an admin? */
function isAdmin(): bool
{
    return isLoggedIn() && ($_SESSION['user_role'] ?? '') === 'admin';
}

function currentUserId(): ?int
{
    return $_SESSION['user_id'] ?? null;
}

function currentUserName(): string
{
    return $_SESSION['user_name'] ?? '';
}

/**
 * Call at the top of any page that requires a logged-in customer.
 * Redirects to login and remembers where to return to afterward.
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? 'index.php';
        setFlash('error', 'Please log in to continue.');
        redirect('login.php');
    }
}

/**
 * Call at the top of any admin page.
 */
function requireAdmin(): void
{
    if (!isLoggedIn() || !isAdmin()) {
        setFlash('error', 'Admin access required.');
        redirect('login.php');
    }
}

/**
 * Log a user in: sets session variables and (optionally) a
 * "remember me" token stored in both a cookie and the DB.
 */
function logUserIn(array $user, bool $remember = false): void
{
    // Regenerate session ID on privilege change to prevent session fixation.
    session_regenerate_id(true);

    $_SESSION['user_id']   = (int)$user['id'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_role'] = $user['role'];

    if ($remember) {
        $selector   = bin2hex(random_bytes(9));
        $validator  = bin2hex(random_bytes(33));
        $tokenHash  = hash('sha256', $validator);

        $pdo = getDBConnection();
        $stmt = $pdo->prepare('UPDATE users SET remember_token = :token WHERE id = :id');
        $stmt->execute([':token' => $selector . ':' . $tokenHash, ':id' => $user['id']]);

        // Cookie lives 30 days; httponly prevents JS access.
        setcookie('remember_me', $selector . ':' . $validator, [
            'expires'  => time() + (30 * 24 * 60 * 60),
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    // Merge any guest-session cart into the user's persisted DB cart.
    syncGuestCartToDb((int)$user['id']);
}

/**
 * Log the current user out: clears session and remember-me cookie/token.
 */
function logUserOut(): void
{
    if (isLoggedIn()) {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare('UPDATE users SET remember_token = NULL WHERE id = :id');
        $stmt->execute([':id' => currentUserId()]);
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path']);
    }
    session_destroy();

    if (!empty($_COOKIE['remember_me'])) {
        setcookie('remember_me', '', time() - 3600, '/');
    }
}

/**
 * If the user isn't logged in but has a valid "remember me" cookie,
 * transparently log them back in. Called on every page load.
 */
function autoLoginFromRememberToken(): void
{
    if (isLoggedIn() || empty($_COOKIE['remember_me'])) {
        return;
    }

    $parts = explode(':', $_COOKIE['remember_me']);
    if (count($parts) !== 2) {
        return;
    }
    [$selector, $validator] = $parts;

    $pdo = getDBConnection();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE remember_token LIKE :sel LIMIT 1');
    $stmt->execute([':sel' => $selector . ':%']);
    $user = $stmt->fetch();

    if ($user) {
        [, $storedHash] = explode(':', $user['remember_token']);
        if (hash_equals($storedHash, hash('sha256', $validator))) {
            logUserIn($user, true); // refresh token/cookie
        }
    }
}

/**
 * When a guest with items in their session cart logs in, merge those
 * lines into their persisted DB cart so nothing is lost.
 */
function syncGuestCartToDb(int $userId): void
{
    $cart = getCart();
    if (empty($cart)) {
        // Nothing in the session — instead, load their existing DB cart into the session.
        loadDbCartIntoSession($userId);
        return;
    }
    foreach ($cart as $line) {
        persistCartItemToDb($line['product_id'], $line['quantity'], $line['size'] ?? '', $line['color'] ?? '', true);
    }
    loadDbCartIntoSession($userId);
}

/**
 * Refresh the session cart array from the DB `cart` table (source of truth
 * for logged-in users after merge).
 */
function loadDbCartIntoSession(int $userId): void
{
    $pdo = getDBConnection();
    $stmt = $pdo->prepare('SELECT product_id, quantity, size, color FROM cart WHERE user_id = :uid');
    $stmt->execute([':uid' => $userId]);

    $cart = [];
    foreach ($stmt->fetchAll() as $row) {
        $key = cartLineKey((int)$row['product_id'], $row['size'] ?? '', $row['color'] ?? '');
        $cart[$key] = [
            'product_id' => (int)$row['product_id'],
            'quantity'   => (int)$row['quantity'],
            'size'       => $row['size'] ?? '',
            'color'      => $row['color'] ?? '',
        ];
    }
    $_SESSION['cart'] = $cart;
}
