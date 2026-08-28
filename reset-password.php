<?php
/**
 * reset-password.php
 * ---------------------------------------------------------------
 * Validates the reset token from the emailed link (must exist and
 * not be expired), then lets the user set a new password. The
 * token is cleared immediately after a successful reset so it
 * cannot be reused.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/config/config.php';

$pdo = getDBConnection();
$token = cleanInput($_GET['token'] ?? $_POST['token'] ?? '');
$errors = [];
$success = false;

// Look up a user with this exact, non-expired token
$stmt = $pdo->prepare('SELECT * FROM users WHERE reset_token = :token AND reset_expires > NOW() LIMIT 1');
$stmt->execute([':token' => $token]);
$user = $stmt->fetch();

if (!$user) {
    $errors[] = 'This password reset link is invalid or has expired. Please request a new one.';
}

if ($user && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (mb_strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must be at least 8 characters and include letters and numbers.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $update = $pdo->prepare('UPDATE users SET password_hash = :hash, reset_token = NULL, reset_expires = NULL WHERE id = :id');
        $update->execute([':hash' => $hash, ':id' => $user['id']]);
        $success = true;
    }
}

$pageTitle = 'Reset Password — LAURA';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container auth-page">
  <div class="auth-box">
    <h1>Reset Password</h1>

    <?php if ($success): ?>
      <div class="flash flash-success">Your password has been updated! You can now log in.</div>
      <p class="auth-switch"><a href="<?= url('login.php') ?>" class="btn btn-primary btn-block">Go to Login</a></p>
    <?php else: ?>
      <?php if (!empty($errors)): ?>
        <div class="form-errors"><?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?></div>
      <?php endif; ?>

      <?php if ($user): ?>
        <form action="reset-password.php" method="post" class="auth-form">
          <?= csrfField() ?>
          <input type="hidden" name="token" value="<?= e($token) ?>">
          <div class="form-row">
            <label for="password">New Password</label>
            <input type="password" id="password" name="password" required minlength="8">
          </div>
          <div class="form-row">
            <label for="confirm_password">Confirm New Password</label>
            <input type="password" id="confirm_password" name="confirm_password" required minlength="8">
          </div>
          <button type="submit" class="btn btn-primary btn-block btn-lg">Update Password</button>
        </form>
      <?php else: ?>
        <p class="auth-switch"><a href="<?= url('forgot-password.php') ?>">Request a new reset link</a></p>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
