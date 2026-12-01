<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('Owner');

$opts = ['7' => '7 hari terakhir', '30' => '30 hari terakhir', '90' => '90 hari terakhir', 'bulan' => 'Bulan ini'];
$periode = $_GET['periode'] ?? '7';
if (!isset($opts[$periode])) $periode = '7';
$end = date('Y-m-d');
$start = $periode === 'bulan' ? date('Y-m-01') : date('Y-m-d', strtotime('-' . ((int)$periode - 1) . ' days'));

$sum = fetch_one($db, 'SELECT COALESCE(SUM(total_bayar),0) AS omzet, COUNT(*) AS n FROM `transaction`
    WHERE tanggal_transaksi >= ? AND tanggal_transaksi < DATE_ADD(?, INTERVAL 1 DAY)', 'ss', [$start, $end]);
$jmlProduk = (int)fetch_one($db, 'SELECT COUNT(*) AS n FROM product')['n'];
$jmlLow = (int)fetch_one($db, 'SELECT COUNT(*) AS n FROM product WHERE stok < stok_minimum')['n'];

$top = fetch_all($db, 'SELECT p.nama_produk, SUM(d.jumlah) AS qty FROM detail_transaction d
    JOIN `transaction` t ON t.id_transaksi = d.id_transaksi JOIN product p ON p.id_produk = d.id_produk
    WHERE t.tanggal_transaksi >= ? AND t.tanggal_transaksi < DATE_ADD(?, INTERVAL 1 DAY)
    GROUP BY p.id_produk, p.nama_produk ORDER BY qty DESC, p.nama_produk LIMIT 5', 'ss', [$start, $end]);

$daily = fetch_all($db, 'SELECT DATE(tanggal_transaksi) AS d, SUM(total_bayar) AS t FROM `transaction`
    WHERE tanggal_transaksi >= ? AND tanggal_transaksi < DATE_ADD(?, INTERVAL 1 DAY) GROUP BY DATE(tanggal_transaksi)', 'ss', [$start, $end]);
$map = [];
foreach ($daily as $r) $map[$r['d']] = (float)$r['t'];
$labels = []; $values = [];
$period = new DatePeriod(new DateTime($start), new DateInterval('P1D'), (new DateTime($end))->modify('+1 day'));
foreach ($period as $d) { $k = $d->format('Y-m-d'); $labels[] = $d->format('d/m'); $values[] = $map[$k] ?? 0; }

$recent = fetch_all($db, 'SELECT t.id_transaksi, t.tanggal_transaksi, t.total_bayar, t.metode_bayar, u.username
    FROM `transaction` t JOIN `user` u ON u.id_user = t.id_user ORDER BY t.id_transaksi DESC LIMIT 8');
$low = fetch_all($db, 'SELECT id_produk, nama_produk, stok, stok_minimum FROM product WHERE stok < stok_minimum ORDER BY stok ASC, nama_produk LIMIT 8');

$pageTitle = 'Dashboard Owner'; $active = 'dashboard';
$extraJs = ['assets/js/charts.js'];
require __DIR__ . '/../includes/header.php';
?>
<form method="get" class="toolbar">
  <label>Periode
    <select name="periode" onchange="this.form.submit()">
      <?php foreach ($opts as $k => $v): ?><option value="<?= e($k) ?>" <?= $k === $periode ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
    </select>
  </label>
  <noscript><button class="btn btn-primary" type="submit">Terapkan</button></noscript>
  <span class="muted">Data: <?= e(date('d/m/Y', strtotime($start))) ?> - <?= e(date('d/m/Y', strtotime($end))) ?></span>
</form>

<div class="grid stats">
  <div class="card stat"><div class="st-ico"><?= icon('chart', 22) ?></div><div><div class="v"><?= e(rupiah($sum['omzet'])) ?></div><div class="l">Total penjualan</div></div></div>
  <div class="card stat"><div class="st-ico teal"><?= icon('receipt', 22) ?></div><div><div class="v"><?= (int)$sum['n'] ?></div><div class="l">Jumlah transaksi</div></div></div>
  <div class="card stat"><div class="st-ico"><?= icon('box', 22) ?></div><div><div class="v"><?= $jmlProduk ?></div><div class="l">Jumlah produk</div></div></div>
  <div class="card stat"><div class="st-ico red"><?= icon('alert', 22) ?></div><div><div class="v"><?= $jmlLow ?></div><div class="l">Produk stok rendah</div></div></div>
  <div class="card stat"><div class="st-ico amber"><?= icon('cart', 22) ?></div><div><div class="v" style="Font-size:17px"><?= $top ? e($top[0]['nama_produk']) : '-' ?></div><div class="l">Produk terlaris<?= $top ? ' (' . (int)$top[0]['qty'] . ' terjual)' : '' ?></div></div></div>
</div>

<div class="grid two">
  <div class="card">
    <h3>Grafik Penjualan Harian</h3>
    <?php if (array_sum($values) > 0): ?>
      <div class="chart-box"><canvas data-chart data-labels="<?= e(json_encode($labels)) ?>" data-values="<?= e(json_encode($values)) ?>"></canvas></div>
    <?php else: ?><div class="empty">Belum ada transaksi pada periode ini.</div><?php endif; ?>
  </div>
  <div class="card">
    <h3>Produk Terlaris</h3>
    <?php if ($top): ?><ol class="rank" style="list-style:none">
      <?php foreach ($top as $i => $t): ?><li><span><span class="n"><?= $i + 1 ?></span><?= e($t['nama_produk']) ?></span><strong><?= (int)$t['qty'] ?></strong></li><?php endforeach; ?>
    </ol><?php else: ?><div class="empty">Belum ada data penjualan.</div><?php endif; ?>
  </div>
</div>

<div class="grid two" style="margin-top:16px">
  <div class="card">
    <h3>Transaksi Terbaru</h3>
    <?php if ($recent): ?><div class="table-wrap"><table>
      <thead><tr><th>No</th><th>Waktu</th><th>Kasir</th><th>Metode</th><th class="right">Total</th><th></th></tr></thead><tbody>
      <?php foreach ($recent as $r): ?><tr>
        <td>#<?= (int)$r['id_transaksi'] ?></td><td><?= e(date('d/m/Y H:i', strtotime($r['tanggal_transaksi']))) ?></td>
        <td><?= e($r['username']) ?></td><td><span class="badge info"><?= e($r['metode_bayar']) ?></span></td>
        <td class="right"><?= e(rupiah($r['total_bayar'])) ?></td>
        <td><a class="btn btn-sm" href="<?= e(base_url('kasir/receipt.php?id=' . (int)$r['id_transaksi'])) ?>">Struk</a></td>
      </tr><?php endforeach; ?></tbody></table></div>
    <?php else: ?><div class="empty">Belum ada transaksi.</div><?php endif; ?>
  </div>
  <div class="card">
    <h3>Stok Rendah</h3>
    <?php if ($low): ?><ul class="rank">
      <?php foreach ($low as $l): [$lbl, $cls] = stok_status($l['stok'], $l['stok_minimum']); ?>
        <li><span><?= e($l['nama_produk']) ?><br><small class="muted">Minimum <?= (int)$l['stok_minimum'] ?></small></span><span><span class="badge <?= e($cls) ?>"><?= (int)$l['stok'] ?> - <?= e($lbl) ?></span></span></li>
      <?php endforeach; ?></ul>
      <p><a href="<?= e(base_url('owner/products.php?stok=rendah')) ?>">Lihat semua</a></p>
    <?php else: ?><div class="empty">Semua stok aman.</div><?php endif; ?>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
<?php require __DIR__ . '/../includes/footer.php';?>

