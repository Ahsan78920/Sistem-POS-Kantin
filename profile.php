<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$me = current_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf('profile.php');
    $old = (string)($_POST['old'] ?? ''); $new = (string)($_POST['new'] ?? ''); $conf = (string)($_POST['conf'] ?? '');
    $u = fetch_one($db, 'SELECT password FROM `user` WHERE id_user = ?', 'i', [$me['id']]);
    if (!$u || !password_verify($old, $u['password'])) flash('error', 'Password lama salah.');
    elseif (strlen($new) < 6) flash('error', 'Password baru minimal 6 karakter.');
    elseif ($new !== $conf) flash('error', 'Konfirmasi password tidak sama.');
    else { exec_stmt($db, 'UPDATE `user` SET password = ? WHERE id_user = ?', 'si', [password_hash($new, PASSWORD_DEFAULT), $me['id']]); flash('success', 'Password berhasil diganti.'); }
    redirect('profile.php');
}
$pageTitle = 'Profil & Ganti Password'; $active = '';
require __DIR__ . '/includes/header.php';
?>
<div class="card" style="max-width:480px">
  <h3>Akun: <?= e($me['username']) ?> (<?= e($me['role']) ?>)</h3>
  <form method="post" data-validate novalidate autocomplete="off">
    <?= csrf_field() ?>
    <label>Password lama<input type="password" name="old" required data-msg="Password lama wajib diisi."></label>
    <label>Password baru (min. 6 karakter)<input type="password" name="new" required data-msg="Password baru wajib diisi."></label>
    <label>Ulangi password baru<input type="password" name="conf" required data-msg="Ulangi password baru."></label>
    <button class="btn btn-primary" type="submit">Ganti Password</button>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
