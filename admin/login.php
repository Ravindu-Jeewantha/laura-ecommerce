<?php
/**
 * admin/login.php — Dedicated Admin Login
 * ---------------------------------------------------------------
 * A separate login entry point for staff, kept apart from the
 * customer-facing login.php. Rejects any account whose role is
 * not 'admin', even if the email/password are correct — this
 * keeps admin authentication fully separate from customer auth.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';

if (isLoggedIn() && isAdmin()) {
    redirect('dashboard.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();

    $email    = cleanInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $pdo = getDBConnection();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email AND role = "admin" LIMIT 1');
    $stmt->execute([':email' => $email]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {
        logUserIn($admin, false);
        setFlash('success', 'Welcome back, ' . $admin['full_name'] . '.');
        redirect('dashboard.php');
    } else {
        $errors[] = 'Invalid admin credentials.';
    }
}

$pageTitle = 'Admin Login — LAURA';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container auth-page">
  <div class="auth-box">
    <h1>Admin Login</h1>
    <p class="auth-sub">Staff access only</p>

    <?php if (!empty($errors)): ?>
      <div class="form-errors"><?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?></div>
    <?php endif; ?>

    <form action="login.php" method="post" class="auth-form">
      <?= csrfField() ?>
      <div class="form-row">
        <label for="email">Admin Email</label>
        <input type="email" id="email" name="email" required autofocus>
      </div>
      <div class="form-row">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>
      </div>
      <button type="submit" class="btn btn-primary btn-block btn-lg">Log In</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
