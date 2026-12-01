<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('Kasir');
$me = current_user();
$tgl = $_GET['tanggal'] ?? date('Y-m-d');
if (!valid_date($tgl)) $tgl = date('Y-m-d');
$rows = fetch_all($db, 'SELECT id_transaksi, tanggal_transaksi, subtotal, diskon, total_bayar, metode_bayar FROM `transaction`
    WHERE id_user = ? AND tanggal_transaksi >= ? AND tanggal_transaksi < DATE_ADD(?, INTERVAL 1 DAY) ORDER BY id_transaksi DESC', 'iss', [$me['id'], $tgl, $tgl]);
$sum = 0; foreach ($rows as $r) $sum += (float)$r['total_bayar'];
$pageTitle = 'Riwayat Transaksi'; $active = 'history';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <form method="get" class="toolbar">
    <label>Tanggal<input type="date" name="tanggal" value="<?= e($tgl) ?>" required></label>
    <button class="btn btn-primary" type="submit">Tampilkan</button>
    <span class="muted">Transaksi: <strong><?= count($rows) ?></strong> &middot; Total: <strong><?= e(rupiah($sum)) ?></strong></span>
  </form>
  <div class="table-wrap"><table>
    <thead><tr><th>No</th><th>Waktu</th><th>Metode</th><th class="right">Subtotal</th><th class="right">Diskon</th><th class="right">Total</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr>
      <td>#<?= (int)$r['id_transaksi'] ?></td><td><?= e(date('H:i', strtotime($r['tanggal_transaksi']))) ?></td><td><?= e($r['metode_bayar']) ?></td>
      <td class="right"><?= e(rupiah($r['subtotal'])) ?></td><td class="right"><?= e(rupiah($r['diskon'])) ?></td><td class="right"><strong><?= e(rupiah($r['total_bayar'])) ?></strong></td>
      <td><a class="btn btn-sm" href="<?= e(base_url('kasir/receipt.php?id=' . (int)$r['id_transaksi'])) ?>">Lihat Struk</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="empty">Belum ada transaksi pada tanggal ini.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
