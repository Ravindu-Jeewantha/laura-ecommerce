<?php
/**
 * admin/messages.php — Contact Form Submissions
 * ---------------------------------------------------------------
 * Reads every message submitted through the public Contact page
 * (stored in the `contact_messages` table by contact.php) and lists
 * them newest-first, with a delete option once you've dealt with one.
 * This replaces having to check phpMyAdmin manually to see if anyone
 * has contacted the store.
 * ---------------------------------------------------------------
 */
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$pdo = getDBConnection();

// ----- Handle delete -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verifyCsrfToken();
    $id = (int)($_POST['id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM contact_messages WHERE id = :id');
    $stmt->execute([':id' => $id]);
    setFlash('success', 'Message deleted.');
    redirect('messages.php');
}

$messages = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC')->fetchAll();

$adminPageTitle = 'Contact Messages';
require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-panel">
  <?php if (empty($messages)): ?>
    <p>No messages yet. Submissions from the public Contact page will show up here.</p>
  <?php else: ?>
    <div class="message-list">
      <?php foreach ($messages as $msg): ?>
        <div class="message-item">
          <div class="message-item-header">
            <div>
              <strong><?= e($msg['name']) ?></strong>
              <span class="message-email">&lt;<?= e($msg['email']) ?>&gt;</span>
            </div>
            <span class="message-date"><?= timeAgo($msg['created_at']) ?></span>
          </div>
          <?php if (!empty($msg['subject'])): ?>
            <p class="message-subject"><?= e($msg['subject']) ?></p>
          <?php endif; ?>
          <p class="message-body"><?= nl2br(e($msg['message'])) ?></p>
          <div class="message-actions">
            <a href="mailto:<?= e($msg['email']) ?>" class="btn btn-sm btn-outline">Reply by Email</a>
            <form method="post" onsubmit="return confirm('Delete this message?');" style="display:inline;">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$msg['id'] ?>">
              <button type="submit" class="btn btn-sm btn-danger">Delete</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>