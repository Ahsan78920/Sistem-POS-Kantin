<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('Owner');

$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$msg = '';
if (!valid_date($dari) || !valid_date($sampai)) { $dari = date('Y-m-01'); $sampai = date('Y-m-d'); $msg = 'Format tanggal tidak valid. Filter diatur ulang ke bulan ini.'; }
elseif ($dari > $sampai) { $tmp = $dari; $dari = $sampai; $sampai = $tmp; $msg = 'Tanggal awal lebih besar dari tanggal akhir, keduanya ditukar.'; }

$range = 't.tanggal_transaksi >= ? AND t.tanggal_transaksi < DATE_ADD(?, INTERVAL 1 DAY)';
$trx = fetch_all($db, "SELECT t.*, u.username FROM `transaction` t JOIN `user` u ON u.id_user = t.id_user WHERE $range ORDER BY t.id_transaksi DESC", 'ss', [$dari, $sampai]);

// Ekspor CSV (hanya baca data)
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_penjualan_' . $dari . '_sd_' . $sampai . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['No Transaksi', 'Waktu', 'Kasir', 'Metode', 'Subtotal', 'Diskon', 'Total Bayar', 'Uang Diterima', 'Kembalian']);
    foreach ($trx as $t) fputcsv($out, [$t['id_transaksi'], $t['tanggal_transaksi'], $t['username'], $t['metode_bayar'], (int)$t['subtotal'], (int)$t['diskon'], (int)$t['total_bayar'], (int)$t['uang_diterima'], (int)$t['kembalian']]);
    fclose($out); exit;
}

$omzet = 0; foreach ($trx as $t) $omzet += (float)$t['total_bayar'];
$diskonTotal = 0; foreach ($trx as $t) $diskonTotal += (float)$t['diskon'];

$det = fetch_all($db, "SELECT d.id_transaksi, p.nama_produk, d.jumlah, d.harga_satuan, d.subtotal_item FROM detail_transaction d
    JOIN `transaction` t ON t.id_transaksi = d.id_transaksi JOIN product p ON p.id_produk = d.id_produk WHERE $range ORDER BY d.id_detail", 'ss', [$dari, $sampai]);
$byTrx = [];
foreach ($det as $d) $byTrx[$d['id_transaksi']][] = $d;

$top = fetch_all($db, "SELECT p.nama_produk, SUM(d.jumlah) AS qty, SUM(d.subtotal_item) AS nilai FROM detail_transaction d
    JOIN `transaction` t ON t.id_transaksi = d.id_transaksi JOIN product p ON p.id_produk = d.id_produk WHERE $range
    GROUP BY p.id_produk, p.nama_produk ORDER BY qty DESC, p.nama_produk LIMIT 10", 'ss', [$dari, $sampai]);

$map = [];
foreach ($trx as $t) { $k = substr($t['tanggal_transaksi'], 0, 10); $map[$k] = ($map[$k] ?? 0) + (float)$t['total_bayar']; }
$labels = []; $values = [];
foreach (new DatePeriod(new DateTime($dari), new DateInterval('P1D'), (new DateTime($sampai))->modify('+1 day')) as $d) {
    $k = $d->format('Y-m-d'); $labels[] = $d->format('d/m'); $values[] = $map[$k] ?? 0;
}

$pageTitle = 'Laporan & Transaksi'; $active = 'reports';
$extraJs = ['assets/js/charts.js'];
require __DIR__ . '/../includes/header.php';
?>
<form method="get" class="toolbar no-print">
  <label>Dari tanggal<input type="date" name="dari" value="<?= e($dari) ?>" required></label>
  <label>Sampai tanggal<input type="date" name="sampai" value="<?= e($sampai) ?>" required></label>
  <button class="btn btn-primary" type="submit">Terapkan Filter</button>
  <a class="btn" href="?dari=<?= e($dari) ?>&amp;sampai=<?= e($sampai) ?>&amp;export=csv"><?= icon('download') ?> Ekspor CSV</a>
  <button class="btn" type="button" onclick="window.print()"><?= icon('print') ?> Cetak / PDF</button>
</form>
<?php if ($msg): ?><div class="alert alert-warning"><?= e($msg) ?></div><?php endif; ?>
<h2 class="print-only">Laporan Penjualan <?= e(get_setting($db, 'nama_kantin', '')) ?> - <?= e(date('d/m/Y', strtotime($dari))) ?> s/d <?= e(date('d/m/Y', strtotime($sampai))) ?></h2>

<div class="grid stats">
  <div class="card stat"><div class="st-ico"><?= icon('chart', 22) ?></div><div><div class="v"><?= e(rupiah($omzet)) ?></div><div class="l">Total omzet (penjualan, bukan laba)</div></div></div>
  <div class="card stat"><div class="st-ico teal"><?= icon('receipt', 22) ?></div><div><div class="v"><?= count($trx) ?></div><div class="l">Jumlah transaksi</div></div></div>
  <div class="card stat"><div class="st-ico amber"><?= icon('cart', 22) ?></div><div><div class="v"><?= e(rupiah($diskonTotal)) ?></div><div class="l">Total diskon diberikan</div></div></div>
</div>

<div class="grid two">
  <div class="card"><h3>Grafik Penjualan</h3>
    <?php if ($omzet > 0): ?><div class="chart-box"><canvas data-chart data-labels="<?= e(json_encode($labels)) ?>" data-values="<?= e(json_encode($values)) ?>"></canvas></div>
    <?php else: ?><div class="empty">Tidak ada penjualan pada periode ini.</div><?php endif; ?></div>
  <div class="card"><h3>Produk Terlaris</h3>
    <?php if ($top): ?><ul class="rank"><?php foreach ($top as $i => $t): ?>
      <li><span><span class="n"><?= $i + 1 ?></span><?= e($t['nama_produk']) ?></span><span><strong><?= (int)$t['qty'] ?></strong> <small class="muted">(<?= e(rupiah($t['nilai'])) ?>)</small></span></li>
    <?php endforeach; ?></ul><?php else: ?><div class="empty">Belum ada data.</div><?php endif; ?></div>
</div>

<div class="card" style="margin-top:16px"><h3>Daftar Transaksi</h3>
  <div class="table-wrap"><table>
    <thead><tr><th>No</th><th>Waktu</th><th>Kasir</th><th>Metode</th><th class="right">Subtotal</th><th class="right">Diskon</th><th class="right">Total</th><th>Rincian</th><th class="no-print"></th></tr></thead><tbody>
    <?php foreach ($trx as $t): ?><tr>
      <td>#<?= (int)$t['id_transaksi'] ?></td><td><?= e(date('d/m/Y H:i', strtotime($t['tanggal_transaksi']))) ?></td><td><?= e($t['username']) ?></td>
      <td><?= e($t['metode_bayar']) ?></td><td class="right"><?= e(rupiah($t['subtotal'])) ?></td><td class="right"><?= e(rupiah($t['diskon'])) ?></td>
      <td class="right"><strong><?= e(rupiah($t['total_bayar'])) ?></strong></td>
      <td><?php foreach ($byTrx[$t['id_transaksi']] ?? [] as $d): ?><?= e($d['nama_produk']) ?> &times;<?= (int)$d['jumlah'] ?> (<?= e(rupiah($d['subtotal_item'])) ?>)<br><?php endforeach; ?></td>
      <td class="no-print"><a class="btn btn-sm" href="<?= e(base_url('kasir/receipt.php?id=' . (int)$t['id_transaksi'])) ?>">Struk</a></td>
    </tr><?php endforeach; ?>
    <?php if (!$trx): ?><tr><td colspan="9" class="empty">Tidak ada transaksi pada periode ini.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
