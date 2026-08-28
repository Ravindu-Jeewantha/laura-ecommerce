<?php
/**
 * login.php — Customer & Admin Login
 * ---------------------------------------------------------------
 * Single login form for both roles; after authenticating we check
 * the user's `role` and redirect admins to the admin dashboard,
 * customers back to wherever they came from (or the homepage).
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/config/config.php';

if (isLoggedIn()) {
    redirect(isAdmin() ? 'admin/dashboard.php' : 'index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();

    $email    = cleanInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if ($email === '' || $password === '') {
        $errors[] = 'Please enter both email and password.';
    } else {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            logUserIn($user, $remember);
            setFlash('success', 'Welcome back, ' . explode(' ', $user['full_name'])[0] . '!');

            if ($user['role'] === 'admin') {
                redirect('admin/dashboard.php');
            }

            $redirectTo = $_SESSION['redirect_after_login'] ?? 'index.php';
            unset($_SESSION['redirect_after_login']);
            redirect($redirectTo);
        } else {
            $errors[] = 'Incorrect email or password.';
        }
    }
}

$pageTitle = 'Login — LAURA';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container auth-page">
  <div class="auth-box">
    <h1>Welcome Back</h1>
    <p class="auth-sub">Log in to your LAURA account</p>

    <?php if (!empty($errors)): ?>
      <div class="form-errors"><?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?></div>
    <?php endif; ?>

    <form action="login.php" method="post" class="auth-form">
      <?= csrfField() ?>
      <div class="form-row">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
      </div>
      <div class="form-row">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>
      </div>
      <div class="form-row form-row-inline">
        <label class="filter-checkbox"><input type="checkbox" name="remember"> Remember me</label>
        <a href="<?= url('forgot-password.php') ?>" class="forgot-link">Forgot password?</a>
      </div>
      <button type="submit" class="btn btn-primary btn-block btn-lg">Log In</button>
    </form>

    <p class="auth-switch">Don't have an account? <a href="<?= url('register.php') ?>">Sign up</a></p>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
