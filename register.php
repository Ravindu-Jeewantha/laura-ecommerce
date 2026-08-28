<?php
/**
 * register.php — Customer Registration
 * ---------------------------------------------------------------
 * Validates full name, email uniqueness, phone, and a reasonably
 * strong password before creating the account. New accounts are
 * always created with role='customer' — admins are only created
 * directly in the database (see database.sql), never via this form.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/config/config.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$errors = [];
$old = ['full_name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();

    $fullName = cleanInput($_POST['full_name'] ?? '');
    $email    = cleanInput($_POST['email'] ?? '');
    $phone    = cleanInput($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    $old = ['full_name' => $fullName, 'email' => $email, 'phone' => $phone];

    // ----- Validation -----
    if (mb_strlen($fullName) < 2) {
        $errors[] = 'Please enter your full name.';
    }
    if (!isValidEmail($email)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (mb_strlen($phone) < 7) {
        $errors[] = 'Please enter a valid phone number.';
    }
    if (mb_strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain both letters and numbers.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $pdo = getDBConnection();

        // Check email uniqueness
        $check = $pdo->prepare('SELECT id FROM users WHERE email = :email');
        $check->execute([':email' => $email]);
        if ($check->fetch()) {
            $errors[] = 'An account with that email already exists.';
        }
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $insert = $pdo->prepare(
            'INSERT INTO users (email, password_hash, full_name, phone, role) VALUES (:email, :hash, :name, :phone, "customer")'
        );
        $insert->execute([
            ':email' => $email,
            ':hash'  => $hash,
            ':name'  => $fullName,
            ':phone' => $phone,
        ]);

        $newUser = [
            'id'        => $pdo->lastInsertId(),
            'full_name' => $fullName,
            'role'      => 'customer',
        ];
        logUserIn($newUser, false);

        setFlash('success', 'Welcome to LAURA, ' . explode(' ', $fullName)[0] . '! Your account has been created.');
        redirect('index.php');
    }
}

$pageTitle = 'Create Account — LAURA';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container auth-page">
  <div class="auth-box">
    <h1>Create Your Account</h1>
    <p class="auth-sub">Join LAURA for exclusive deals and faster checkout</p>

    <?php if (!empty($errors)): ?>
      <div class="form-errors"><?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?></div>
    <?php endif; ?>

    <form action="register.php" method="post" class="auth-form">
      <?= csrfField() ?>
      <div class="form-row">
        <label for="full_name">Full Name</label>
        <input type="text" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" required>
      </div>
      <div class="form-row">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required>
      </div>
      <div class="form-row">
        <label for="phone">Phone Number</label>
        <input type="tel" id="phone" name="phone" value="<?= e($old['phone']) ?>" required>
      </div>
      <div class="form-row">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required minlength="8">
        <small class="field-hint">At least 8 characters, including letters and numbers.</small>
      </div>
      <div class="form-row">
        <label for="confirm_password">Confirm Password</label>
        <input type="password" id="confirm_password" name="confirm_password" required minlength="8">
      </div>
      <button type="submit" class="btn btn-primary btn-block btn-lg">Create Account</button>
    </form>

    <p class="auth-switch">Already have an account? <a href="<?= url('login.php') ?>">Log in</a></p>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
