<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect(home_for(current_user()['role']));

$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = post('username');
    $password = (string)($_POST['password'] ?? '');
    if (!csrf_check()) {
        $error = 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $u = fetch_one($db, 'SELECT id_user, username, password, role FROM `user` WHERE username = ?', 's', [$username]);
        if ($u && password_verify($password, $u['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$u['id_user'], 'username' => $u['username'], 'role' => $u['role']];
            redirect(home_for($u['role']));
        }
        $error = 'Username atau password salah.';
    }
}
$flash = get_flash();
$namaKantin = get_setting($db, 'nama_kantin', APP_NAME);
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body class="login-page">
<main class="login-container">
  <div class="login-card card">
    <div class="login-header text-center">
      <div class="brand-mark-lg">
        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 11-1 9"/><path d="m19 11-4-7"/><path d="M2 11h20"/><path d="m3.5 11 1.6 7.4a2 2 0 0 0 2 1.6h9.8a2 2 0 0 0 2-1.6l1.7-7.4"/><path d="M4.5 15.5h15"/><path d="m5 11 4-7"/><path d="m9 11 1 9"/></svg>
      </div>
      <h1><?= e(APP_NAME) ?></h1>
      <p class="muted">Silakan login untuk melanjutkan</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
        <span><?= e($error) ?></span>
      </div>
    <?php endif; ?>

    <?php if ($flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
    <?php endif; ?>

    <form method="post" data-validate novalidate class="login-form">
      <?= csrf_field() ?>
      
      <label>Username
        <div class="input-icon-wrap">
          <span class="input-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
          </span>
          <input type="text" name="username" value="<?= e($username) ?>" placeholder="Masukkan username" autocomplete="username" required autofocus data-msg="Username wajib diisi.">
        </div>
      </label>

      <label>Password
        <div class="input-icon-wrap">
          <span class="input-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
          </span>
          <span class="pw-wrap" style="width: 100%;">
            <input type="password" name="password" id="pw" placeholder="•••••••" autocomplete="current-password" required data-msg="Password wajib diisi.">
            <button type="button" class="pw-toggle" data-toggle-pw="pw" aria-label="Tampilkan atau sembunyikan password">Tampilkan</button>
          </span>
        </div>
      </label>

      <button class="btn btn-primary btn-block" type="submit">Login</button>
    </form>
  </div>
</main>
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
</body>
</html>
