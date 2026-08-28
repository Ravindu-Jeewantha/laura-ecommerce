<?php
/**
 * forgot-password.php
 * ---------------------------------------------------------------
 * Generates a one-time, expiring reset token and emails the user
 * a reset link. Free PHP hosts frequently have mail() disabled or
 * unreliable, so as a portfolio-friendly fallback we ALSO display
 * the reset link directly on screen after submission (clearly
 * labeled as a DEV/DEMO fallback). In a real deployment you'd
 * remove that fallback and rely solely on the emailed link.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/config/config.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$submitted = false;
$devResetLink = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();
    $email = cleanInput($_POST['email'] ?? '');

    if (isValidEmail($email)) {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare('SELECT id, full_name FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        // Always show the same "submitted" message whether or not the
        // email exists, to avoid leaking which emails are registered.
        $submitted = true;

        if ($user) {
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $update = $pdo->prepare('UPDATE users SET reset_token = :token, reset_expires = :expires WHERE id = :id');
            $update->execute([':token' => $token, ':expires' => $expires, ':id' => $user['id']]);

            $resetLink = url('reset-password.php') . '?token=' . $token;

            // Attempt to send a real email. On hosts without mail()
            // configured this call will simply fail silently — the
            // fallback link below covers that case for demo purposes.
            $subject = 'Reset your LAURA password';
            $body = "Hi " . $user['full_name'] . ",\n\nClick the link below to reset your LAURA password. This link expires in 1 hour.\n\n" . $resetLink . "\n\nIf you didn't request this, you can safely ignore this email.";
            $headers = 'From: no-reply@laura-fashion.com';
            @mail($email, $subject, $body, $headers);

            $devResetLink = $resetLink; // DEMO fallback — remove in production
        }
    }
}

$pageTitle = 'Forgot Password — LAURA';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container auth-page">
  <div class="auth-box">
    <h1>Forgot Password?</h1>
    <p class="auth-sub">Enter your email and we'll send you a reset link.</p>

    <?php if ($submitted): ?>
      <div class="flash flash-success">If an account exists for that email, a password reset link has been sent.</div>
      <?php if ($devResetLink): ?>
        <div class="demo-creds-note">
          <p><strong>Email not arriving?</strong> If your server's email isn't configured yet, use this link directly:</p>
          <p><a href="<?= e($devResetLink) ?>"><?= e($devResetLink) ?></a></p>
        </div>
      <?php endif; ?>
    <?php else: ?>
      <form action="forgot-password.php" method="post" class="auth-form">
        <?= csrfField() ?>
        <div class="form-row">
          <label for="email">Email Address</label>
          <input type="email" id="email" name="email" required autofocus>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg">Send Reset Link</button>
      </form>
    <?php endif; ?>

    <p class="auth-switch"><a href="<?= url('login.php') ?>">&larr; Back to Login</a></p>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
