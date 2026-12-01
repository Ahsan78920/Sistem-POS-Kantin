<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('Kasir');

$products = fetch_all($db, 'SELECT id_produk AS id, nama_produk AS nama, kategori_produk AS kategori, harga, stok, stok_minimum AS min FROM product ORDER BY nama_produk');
foreach ($products as &$p) { $p['id'] = (int)$p['id']; $p['harga'] = (int)$p['harga']; $p['stok'] = (int)$p['stok']; $p['min'] = (int)$p['min']; }
unset($p);
$cats = array_values(array_unique(array_column($products, 'kategori')));
sort($cats);
$cfg = [
    'products' => $products,
    'diskonAktif' => get_setting($db, 'diskon_aktif', '1') === '1',
    'diskonMaks' => (int)get_setting($db, 'diskon_maks_persen', '20'),
    'csrf' => csrf_token(),
    'token' => bin2hex(random_bytes(16)),
    'endpoint' => base_url('kasir/process_transaction.php'),
];
$lowNow = array_filter($products, function ($p) { return $p['stok'] < $p['min']; });

$pageTitle = 'Kasir (POS)'; $active = 'pos';
$extraJs = ['assets/js/pos.js'];
require __DIR__ . '/../includes/header.php';
?>
<script>window.POS = <?= json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<?php if ($lowNow): ?><div class="low-note"><?= icon('alert', 16) ?> Stok rendah: <?= e(implode(', ', array_map(function ($p) { return $p['nama'] . ' (' . $p['stok'] . ')'; }, $lowNow))) ?></div><?php endif; ?>
<div class="pos">
  <section class="pos-products">
    <div class="toolbar"><div class="grow"><input type="search" id="q" placeholder="Cari nama atau kategori barang..." autofocus autocomplete="off"></div></div>
    <div class="cats" id="cats">
      <button type="button" class="chip active" data-cat="">Semua</button>
      <?php foreach ($cats as $c): ?><button type="button" class="chip" data-cat="<?= e($c) ?>"><?= e($c) ?></button><?php endforeach; ?>
    </div>
    <div class="prod-grid" id="prodGrid"></div>
    <div class="empty" id="prodEmpty" hidden>Barang tidak ditemukan.</div>
  </section>
  <aside class="card cart">
    <h3>Keranjang Belanja</h3>
    <div class="cart-items" id="cartItems"></div>
    <div class="empty" id="cartEmpty">Keranjang kosong. Pilih barang di sebelah kiri.</div>
    <div class="sum">
      <div class="r"><span>Subtotal</span><strong id="sSub">Rp 0</strong></div>
      <div class="r" id="diskonRow"><span>Diskon</span>
        <span><select id="dTipe"><option value="rp">Rp</option><option value="persen">%</option></select>
        <input type="number" id="dVal" min="0" step="1" value="0" style="width:90px"></span></div>
      <div class="r"><span class="muted">Potongan diskon</span><span id="sDisk">- Rp 0</span></div>
      <div class="r total"><span>Total</span><span id="sTotal">Rp 0</span></div>
      <div class="r"><span>Metode</span><select id="metode"><option>Cash</option><option>Cashless</option></select></div>
      <div class="r"><span>Uang diterima</span><input type="number" id="uang" min="0" step="1" style="width:130px" placeholder="0"></div>
      <div class="cats" id="quick" style="margin:0"></div>
      <div class="r kemb" id="kembRow"><span>Kembalian</span><span id="sKemb">Rp 0</span></div>
      <p class="field-error" id="err" hidden></p>
      <button class="btn btn-primary btn-block" id="btnPay" type="button" disabled>Proses Transaksi</button>
      <button class="btn btn-block" id="btnClear" type="button">Kosongkan Keranjang</button>
    </div>
  </aside>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
