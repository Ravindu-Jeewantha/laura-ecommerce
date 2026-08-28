<?php
/**
 * admin/includes/admin-header.php
 * ---------------------------------------------------------------
 * Shared layout for every admin page: sidebar nav + top bar.
 * Every admin page must call requireAdmin() BEFORE including this
 * file (they do — see each admin/*.php page).
 * ---------------------------------------------------------------
 */
$adminPageTitle = $adminPageTitle ?? 'Admin — LAURA';
$currentAdminPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($adminPageTitle) ?></title>
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= url('assets/css/admin.css') ?>">
</head>
<body class="admin-body">

<div id="toast-container" class="toast-container"></div>

<div class="admin-layout">
  <aside class="admin-sidebar">
    <a href="<?= url('admin/dashboard.php') ?>" class="admin-logo">LAURA <span>Admin</span></a>
    <nav class="admin-nav">
      <a href="<?= url('admin/dashboard.php') ?>" class="<?= $currentAdminPage === 'dashboard.php' ? 'active' : '' ?>">📊 Dashboard</a>
      <a href="<?= url('admin/products.php') ?>" class="<?= in_array($currentAdminPage, ['products.php','product-form.php']) ? 'active' : '' ?>">👗 Products</a>
      <a href="<?= url('admin/orders.php') ?>" class="<?= in_array($currentAdminPage, ['orders.php','order-detail.php']) ? 'active' : '' ?>">📦 Orders</a>
      <a href="<?= url('admin/messages.php') ?>" class="<?= $currentAdminPage === 'messages.php' ? 'active' : '' ?>">✉️ Messages</a>
      <a href="<?= url('index.php') ?>" target="_blank">🌐 View Store</a>
      <a href="<?= url('admin/logout.php') ?>" class="admin-logout-link">🚪 Log Out</a>
    </nav>
  </aside>

  <div class="admin-main">
    <header class="admin-topbar">
      <h1><?= e($adminPageTitle) ?></h1>
      <span class="admin-user-chip">👤 <?= e(currentUserName()) ?></span>
    </header>

    <?php $flashes = getFlashes(); if (!empty($flashes)): ?>
      <div class="flash-messages">
        <?php foreach ($flashes as $flash): ?>
          <div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="admin-content">
