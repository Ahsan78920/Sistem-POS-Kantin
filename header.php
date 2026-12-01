<?php
// Variabel: $pageTitle, $active. Wajib sudah memanggil require_role()/require_login().
require_once __DIR__ . '/icons.php';
$u = current_user();
$flash = get_flash();
$basket = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>';
$menus = $u['role'] === 'Owner' ? [
    ['dashboard', 'Dashboard', 'owner/dashboard.php', 'home'],
    ['products', 'Data Barang', 'owner/products.php', 'box'],
    ['opname', 'Stock Opname', 'owner/opname.php', 'clipboard'],
    ['reports', 'Laporan & Transaksi', 'owner/reports.php', 'chart'],
    ['users', 'Akun Pengguna', 'owner/users.php', 'users'],
    ['settings', 'Pengaturan', 'owner/settings.php', 'settings'],
] : [
    ['pos', 'Kasir (POS)', 'kasir/index.php', 'cart'],
    ['history', 'Riwayat Transaksi', 'kasir/history.php', 'receipt'],
];
?><!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle ?? '') ?> - <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body class="app role-<?= e(strtolower($u['role'])) ?>">
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand"><span class="brand-mark sm"><?= $basket ?></span><span><?= e(APP_NAME) ?></span></div>
  <nav>
    <?php foreach ($menus as $m): ?>
      <a href="<?= e(base_url($m[2])) ?>" class="<?= ($active ?? '') === $m[0] ? 'active' : '' ?>"><?= icon($m[3]) ?><span><?= e($m[1]) ?></span></a>
    <?php endforeach; ?>
  </nav>
  <form method="post" action="<?= e(base_url('logout.php')) ?>" class="sidebar-foot">
    <?= csrf_field() ?>
    <button type="submit" class="logout-btn"><?= icon('logout') ?><span>Logout</span></button>
  </form>
</aside>
<div class="sidebar-backdrop" id="backdrop"></div>
<div class="main">
  <header class="topbar">
    <button class="icon-btn menu-btn" id="menuBtn" aria-label="Menu"><?= icon('menu', 22) ?></button>
    <h1 class="page-title"><?= e($pageTitle ?? '') ?></h1>
    <a class="user-chip" href="<?= e(base_url('profile.php')) ?>" title="Profil & ganti password" style="text-decoration:none;color:inherit"><span class="avatar"><?= $basket ?></span>
      <span class="user-meta"><strong><?= e($u['username']) ?></strong><small><?= e($u['role']) ?></small></span></a>
  </header>
  <main class="content">
