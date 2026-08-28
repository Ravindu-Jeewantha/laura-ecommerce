<?php
/**
 * profile.php — Customer Dashboard
 * ---------------------------------------------------------------
 * Protected route. Tabbed dashboard with three sections:
 *   1. Account Info   - name/phone, change password
 *   2. Address Book    - default shipping address used at checkout
 *   3. Order History   - list of past orders with status + link to tracking
 * All three forms post back to this same file with a distinct
 * "form" hidden field so we can branch handling logic.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/config/config.php';
requireLogin();

$pdo = getDBConnection();
$userStmt = $pdo->prepare('SELECT * FROM users WHERE id = :id');
$userStmt->execute([':id' => currentUserId()]);
$user = $userStmt->fetch();

$errors = [];
$activeTab = $_GET['tab'] ?? 'account';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();
    $formType = $_POST['form'] ?? '';

    // ----- Update account info -----
    if ($formType === 'account') {
        $activeTab = 'account';
        $fullName = cleanInput($_POST['full_name'] ?? '');
        $phone    = cleanInput($_POST['phone'] ?? '');

        if (mb_strlen($fullName) < 2) {
            $errors[] = 'Please enter your full name.';
        }

        if (empty($errors)) {
            $update = $pdo->prepare('UPDATE users SET full_name = :name, phone = :phone WHERE id = :id');
            $update->execute([':name' => $fullName, ':phone' => $phone, ':id' => currentUserId()]);
            $_SESSION['user_name'] = $fullName;
            setFlash('success', 'Account details updated.');
            redirect('profile.php?tab=account');
        }
    }

    // ----- Change password -----
    if ($formType === 'password') {
        $activeTab = 'account';
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $user['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        }
        if (mb_strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new)) {
            $errors[] = 'New password must be at least 8 characters with letters and numbers.';
        }
        if ($new !== $confirm) {
            $errors[] = 'New passwords do not match.';
        }

        if (empty($errors)) {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $update = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
            $update->execute([':hash' => $hash, ':id' => currentUserId()]);
            setFlash('success', 'Password changed successfully.');
            redirect('profile.php?tab=account');
        }
    }

    // ----- Update address book -----
    if ($formType === 'address') {
        $activeTab = 'address';
        $address = cleanInput($_POST['address'] ?? '');
        $city    = cleanInput($_POST['city'] ?? '');
        $postal  = cleanInput($_POST['postal_code'] ?? '');
        $country = cleanInput($_POST['country'] ?? '');

        $update = $pdo->prepare('UPDATE users SET address = :addr, city = :city, postal_code = :postal, country = :country WHERE id = :id');
        $update->execute([':addr' => $address, ':city' => $city, ':postal' => $postal, ':country' => $country, ':id' => currentUserId()]);
        setFlash('success', 'Address saved.');
        redirect('profile.php?tab=address');
    }
}

// Refresh user after any updates
$userStmt->execute([':id' => currentUserId()]);
$user = $userStmt->fetch();

// Order history
$ordersStmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = :uid ORDER BY created_at DESC');
$ordersStmt->execute([':uid' => currentUserId()]);
$orders = $ordersStmt->fetchAll();

$pageTitle = 'My Account — LAURA';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container profile-page">
  <h1>My Account</h1>

  <?php if (!empty($errors)): ?>
    <div class="form-errors"><?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?></div>
  <?php endif; ?>

  <div class="profile-layout">
    <nav class="profile-tabs">
      <a href="?tab=account" class="<?= $activeTab === 'account' ? 'active' : '' ?>">Account Info</a>
      <a href="?tab=address" class="<?= $activeTab === 'address' ? 'active' : '' ?>">Address Book</a>
      <a href="?tab=orders" class="<?= $activeTab === 'orders' ? 'active' : '' ?>">Order History</a>
      <a href="<?= url('wishlist.php') ?>">Wishlist</a>
      <a href="<?= url('logout.php') ?>" class="logout-tab-link">Log Out</a>
    </nav>

    <div class="profile-content">

      <?php if ($activeTab === 'account'): ?>
        <section class="profile-section">
          <h2>Account Information</h2>
          <form action="profile.php" method="post" class="profile-form">
            <?= csrfField() ?>
            <input type="hidden" name="form" value="account">
            <div class="form-row">
              <label for="full_name">Full Name</label>
              <input type="text" id="full_name" name="full_name" value="<?= e($user['full_name']) ?>" required>
            </div>
            <div class="form-row">
              <label>Email Address</label>
              <input type="email" value="<?= e($user['email']) ?>" disabled>
              <small class="field-hint">Email cannot be changed for security reasons.</small>
            </div>
            <div class="form-row">
              <label for="phone">Phone Number</label>
              <input type="tel" id="phone" name="phone" value="<?= e($user['phone'] ?? '') ?>">
            </div>
            <button type="submit" class="btn btn-primary">Save Changes</button>
          </form>
        </section>

        <section class="profile-section">
          <h2>Change Password</h2>
          <form action="profile.php" method="post" class="profile-form">
            <?= csrfField() ?>
            <input type="hidden" name="form" value="password">
            <div class="form-row">
              <label for="current_password">Current Password</label>
              <input type="password" id="current_password" name="current_password" required>
            </div>
            <div class="form-row">
              <label for="new_password">New Password</label>
              <input type="password" id="new_password" name="new_password" required minlength="8">
            </div>
            <div class="form-row">
              <label for="confirm_password">Confirm New Password</label>
              <input type="password" id="confirm_password" name="confirm_password" required minlength="8">
            </div>
            <button type="submit" class="btn btn-primary">Update Password</button>
          </form>
        </section>

      <?php elseif ($activeTab === 'address'): ?>
        <section class="profile-section">
          <h2>Default Shipping Address</h2>
          <p class="section-note">This address will pre-fill at checkout. You can always edit it there too.</p>
          <form action="profile.php" method="post" class="profile-form">
            <?= csrfField() ?>
            <input type="hidden" name="form" value="address">
            <div class="form-row">
              <label for="address">Street Address</label>
              <input type="text" id="address" name="address" value="<?= e($user['address'] ?? '') ?>">
            </div>
            <div class="form-row form-row-split">
              <div>
                <label for="city">City</label>
                <input type="text" id="city" name="city" value="<?= e($user['city'] ?? '') ?>">
              </div>
              <div>
                <label for="postal_code">Postal Code</label>
                <input type="text" id="postal_code" name="postal_code" value="<?= e($user['postal_code'] ?? '') ?>">
              </div>
            </div>
            <div class="form-row">
              <label for="country">Country</label>
              <input type="text" id="country" name="country" value="<?= e($user['country'] ?? '') ?>">
            </div>
            <button type="submit" class="btn btn-primary">Save Address</button>
          </form>
        </section>

      <?php elseif ($activeTab === 'orders'): ?>
        <section class="profile-section">
          <h2>Order History</h2>
          <?php if (empty($orders)): ?>
            <p class="empty-state-inline">You haven't placed any orders yet. <a href="<?= url('shop.php') ?>">Start shopping</a>.</p>
          <?php else: ?>
            <div class="order-history-list">
              <?php foreach ($orders as $order): ?>
                <div class="order-history-item">
                  <div>
                    <p class="order-number-sm">#<?= e($order['order_number']) ?></p>
                    <p class="order-date-sm"><?= date('F j, Y', strtotime($order['created_at'])) ?></p>
                  </div>
                  <span class="status-badge status-<?= e($order['status']) ?>"><?= ucfirst($order['status']) ?></span>
                  <p class="order-total-sm"><?= formatPrice($order['total']) ?></p>
                  <a href="<?= url('order-tracking.php?order=' . urlencode($order['order_number'])) ?>" class="btn btn-outline btn-sm">Track</a>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>
      <?php endif; ?>

    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
