<?php
/**
 * contact.php — Contact Page
 * ---------------------------------------------------------------
 * Simple contact form that stores messages in the
 * `contact_messages` table (viewable by an admin directly in the
 * database, or you could extend admin/ to list them).
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/config/config.php';

$errors = [];
$sent = false;
$old = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();

    $old['name']    = cleanInput($_POST['name'] ?? '');
    $old['email']   = cleanInput($_POST['email'] ?? '');
    $old['subject'] = cleanInput($_POST['subject'] ?? '');
    $old['message'] = cleanInput($_POST['message'] ?? '');

    if ($old['name'] === '') $errors[] = 'Please enter your name.';
    if (!isValidEmail($old['email'])) $errors[] = 'Please enter a valid email.';
    if ($old['message'] === '') $errors[] = 'Please enter a message.';

    if (empty($errors)) {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare('INSERT INTO contact_messages (name, email, subject, message) VALUES (:name, :email, :subject, :message)');
        $stmt->execute([
            ':name'    => $old['name'],
            ':email'   => $old['email'],
            ':subject' => $old['subject'],
            ':message' => $old['message'],
        ]);
        $sent = true;
        $old = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];
    }
}

$pageTitle = 'Contact Us — LAURA';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container static-page contact-page">
  <h1>Contact Us</h1>
  <p class="page-intro">Questions about an order, a product, or just want to say hi? We'd love to hear from you.</p>

  <div class="contact-layout">
    <form action="contact.php" method="post" class="contact-form">
      <?= csrfField() ?>

      <?php if ($sent): ?>
        <div class="flash flash-success">Thanks for reaching out! We'll get back to you within 24-48 hours.</div>
      <?php endif; ?>
      <?php if (!empty($errors)): ?>
        <div class="form-errors"><?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?></div>
      <?php endif; ?>

      <div class="form-row">
        <label for="name">Your Name</label>
        <input type="text" id="name" name="name" value="<?= e($old['name']) ?>" required>
      </div>
      <div class="form-row">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required>
      </div>
      <div class="form-row">
        <label for="subject">Subject</label>
        <input type="text" id="subject" name="subject" value="<?= e($old['subject']) ?>">
      </div>
      <div class="form-row">
        <label for="message">Message</label>
        <textarea id="message" name="message" rows="6" required><?= e($old['message']) ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary btn-lg">Send Message</button>
    </form>

    <div class="contact-info">
      <h3>Get in Touch</h3>
      <p>📍 123 Fashion Ave, Colombo, Sri Lanka</p>
      <p>📞 +94 76 743 5339</p>
      <p>✉️ laurafashio18@gmail.com</p>
      <p>🕐 Mon–Fri, 9am–6pm</p>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
