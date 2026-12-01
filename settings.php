<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('Owner');
$self = 'owner/settings.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf($self);
    $nama = post('nama_kantin'); $maks = post('diskon_maks_persen'); $aktif = isset($_POST['diskon_aktif']) ? '1' : '0';
    $err = [];
    if ($nama === '' || mb_strlen($nama) > 60) $err[] = 'Nama kantin wajib diisi (maksimal 60 karakter).';
    if (!ctype_digit($maks) || (int)$maks > 100) $err[] = 'Diskon maksimum harus angka bulat 0 sampai 100.';
    if ($err) { flash('error', implode(' ', $err)); redirect($self); }
    set_setting($db, 'nama_kantin', $nama); set_setting($db, 'diskon_maks_persen', (string)(int)$maks); set_setting($db, 'diskon_aktif', $aktif);
    flash('success', 'Pengaturan berhasil disimpan.'); redirect($self);
}
$nama = get_setting($db, 'nama_kantin', 'Kantin Sekolah');
$maks = get_setting($db, 'diskon_maks_persen', '20');
$aktif = get_setting($db, 'diskon_aktif', '1') === '1';
$pageTitle = 'Pengaturan'; $active = 'settings';
require __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:560px">
  <h3>Pengaturan Kantin &amp; Diskon</h3>
  <form method="post" data-validate novalidate>
    <?= csrf_field() ?>
    <label>Nama kantin (tampil di struk)<input name="nama_kantin" maxlength="60" value="<?= e($nama) ?>" required data-msg="Nama kantin wajib diisi."></label>
    <label><input type="checkbox" name="diskon_aktif" value="1" style="width:auto;margin-right:8px" <?= $aktif ? 'checked' : '' ?>>Izinkan kasir memberi diskon</label>
    <label>Diskon maksimum (% dari subtotal)<input type="number" name="diskon_maks_persen" min="0" max="100" step="1" value="<?= e($maks) ?>" required data-msg="Isi angka 0 sampai 100."></label>
    <p class="muted">Aturan bawaan: kasir dapat memasukkan diskon dalam rupiah atau persen. Diskon ditolak jika melebihi batas maksimum di atas, dan total tidak pernah negatif.</p>
    <button class="btn btn-primary" type="submit">Simpan Pengaturan</button>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
