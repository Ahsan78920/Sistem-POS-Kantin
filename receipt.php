<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../includes/icons.php';
$me = current_user();
$id = (int)($_GET['id'] ?? 0);
$t = fetch_one($db, 'SELECT t.*, u.username FROM `transaction` t JOIN `user` u ON u.id_user = t.id_user WHERE t.id_transaksi = ?', 'i', [$id]);
if (!$t) { http_response_code(404); include __DIR__ . '/../404.php'; exit; }
// Kasir hanya boleh melihat struk miliknya sendiri; Owner boleh semua.
if ($me['role'] === 'Kasir' && (int)$t['id_user'] !== $me['id']) { http_response_code(403); include __DIR__ . '/../403.php'; exit; }
$items = fetch_all($db, 'SELECT d.jumlah, d.harga_satuan, d.subtotal_item, p.nama_produk FROM detail_transaction d JOIN product p ON p.id_produk = d.id_produk WHERE d.id_transaksi = ? ORDER BY d.id_detail', 'i', [$id]);
$nama = get_setting($db, 'nama_kantin', 'Kantin Sekolah');
$back = $me['role'] === 'Kasir' ? 'kasir/index.php' : 'owner/reports.php';
?><!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Struk #<?= (int)$t['id_transaksi'] ?></title>
<link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
<style id="pageSize"></style></head>
<body class="receipt-page">
<div class="receipt-actions no-print">
  <button class="btn btn-primary" onclick="printAs('80mm auto')"><?= icon('print') ?> Cetak Struk (Thermal)</button>
  <button class="btn" onclick="printAs('A4')">Simpan PDF</button>
  <a class="btn" href="<?= e(base_url($back)) ?>">Kembali</a>
  <?php if ($me['role'] === 'Kasir'): ?><a class="btn" href="<?= e(base_url('kasir/index.php')) ?>">Transaksi Baru</a><?php endif; ?>
</div>
<div class="receipt">
  <h2><?= e($nama) ?></h2>
  <div class="c">Aldys Burger</div>
  <hr>
  <div class="ln"><span>No</span><span>#<?= (int)$t['id_transaksi'] ?></span></div>
  <div class="ln"><span>Tanggal</span><span><?= e(date('d/m/Y H:i', strtotime($t['tanggal_transaksi']))) ?></span></div>
  <div class="ln"><span>Kasir</span><span><?= e($t['username']) ?></span></div>
  <hr>
  <?php foreach ($items as $it): ?>
    <div class="it"><div><?= e($it['nama_produk']) ?></div>
    <div class="ln"><span><?= (int)$it['jumlah'] ?> x <?= e(number_format((float)$it['harga_satuan'], 0, ',', '.')) ?></span><span><?= e(number_format((float)$it['subtotal_item'], 0, ',', '.')) ?></span></div></div>
  <?php endforeach; ?>
  <hr>
  <div class="ln"><span>Subtotal</span><span><?= e(rupiah($t['subtotal'])) ?></span></div>
  <div class="ln"><span>Diskon</span><span>- <?= e(rupiah($t['diskon'])) ?></span></div>
  <div class="ln"><strong>Total</strong><strong><?= e(rupiah($t['total_bayar'])) ?></strong></div>
  <div class="ln"><span>Bayar (<?= e($t['metode_bayar']) ?>)</span><span><?= e(rupiah($t['uang_diterima'])) ?></span></div>
  <div class="ln"><span>Kembalian</span><span><?= e(rupiah($t['kembalian'])) ?></span></div>
  <hr>
  <div class="c">Terima kasih atas kunjungan Anda</div>
</div>
<script>
function printAs(size) { document.getElementById('pageSize').textContent = '@page{size:' + size + ';margin:5mm}'; window.print(); }
</script>
</body></html>
