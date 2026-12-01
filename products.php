<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('Owner');
$self = 'owner/products.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf($self);
    $action = post('action');
    try {
        if ($action === 'save') {
            $id = (int)post('id');
            $nama = post('nama_produk'); $kat = post('kategori_produk');
            $harga = post('harga'); $stok = post('stok'); $min = post('stok_minimum');
            $err = [];
            if ($nama === '' || mb_strlen($nama) > 100) $err[] = 'Nama barang wajib diisi (maksimal 100 karakter).';
            if ($kat === '' || mb_strlen($kat) > 50) $err[] = 'Kategori wajib diisi (maksimal 50 karakter).';
            if (!ctype_digit($harga) || strlen($harga) > 9) $err[] = 'Harga harus berupa angka bulat 0 atau lebih.';
            if (!ctype_digit($stok) || strlen($stok) > 7) $err[] = 'Stok harus berupa angka bulat 0 atau lebih.';
            if (!ctype_digit($min) || strlen($min) > 7) $err[] = 'Stok minimum harus berupa angka bulat 0 atau lebih.';
            if ($err) { flash('error', implode(' ', $err)); redirect($self); }
            $h = (int)$harga; $s = (int)$stok; $m = (int)$min;
            if ($id > 0) {
                exec_stmt($db, 'UPDATE product SET nama_produk=?, kategori_produk=?, harga=?, stok=?, stok_minimum=? WHERE id_produk=?', 'ssiiii', [$nama, $kat, $h, $s, $m, $id]);
                flash('success', 'Data barang berhasil diperbarui.');
            } else {
                exec_stmt($db, 'INSERT INTO product (nama_produk, kategori_produk, harga, stok, stok_minimum) VALUES (?,?,?,?,?)', 'ssiii', [$nama, $kat, $h, $s, $m]);
                flash('success', 'Barang baru berhasil ditambahkan.');
            }
        } elseif ($action === 'delete') {
            $id = (int)post('id');
            $used = (int)fetch_one($db, 'SELECT COUNT(*) AS n FROM detail_transaction WHERE id_produk = ?', 'i', [$id])['n'];
            if ($used > 0) {
                flash('error', 'Barang tidak dapat dihapus karena sudah memiliki riwayat transaksi. Atur stok menjadi 0 jika tidak dijual lagi.');
            } elseif (exec_stmt($db, 'DELETE FROM product WHERE id_produk = ?', 'i', [$id]) > 0) {
                flash('success', 'Barang berhasil dihapus.');
            } else {
                flash('error', 'Barang tidak ditemukan.');
            }
        }
    } catch (mysqli_sql_exception $ex) {
        flash('error', 'Terjadi kesalahan saat menyimpan data. Silakan coba lagi.');
    }
    redirect($self);
}

$q = trim($_GET['q'] ?? ''); $kat = trim($_GET['kategori'] ?? ''); $stokF = $_GET['stok'] ?? '';
$where = []; $types = ''; $params = [];
if ($q !== '') { $where[] = 'nama_produk LIKE ?'; $types .= 's'; $params[] = '%' . $q . '%'; }
if ($kat !== '') { $where[] = 'kategori_produk = ?'; $types .= 's'; $params[] = $kat; }
if ($stokF === 'rendah') $where[] = 'stok < stok_minimum';
$sql = 'SELECT * FROM product' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY id_produk, nama_produk';
$rows = fetch_all($db, $sql, $types, $params);
$cats = fetch_all($db, 'SELECT DISTINCT kategori_produk FROM product ORDER BY kategori_produk');

$pageTitle = 'Data Barang'; $active = 'products'; $deleteLabel = 'barang';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <form method="get" class="toolbar">
    <div class="grow"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama barang..."></div>
    <select name="kategori"><option value="">Semua kategori</option>
      <?php foreach ($cats as $c): ?><option <?= $kat === $c['kategori_produk'] ? 'selected' : '' ?>><?= e($c['kategori_produk']) ?></option><?php endforeach; ?>
    </select>
    <select name="stok"><option value="">Semua stok</option><option value="rendah" <?= $stokF === 'rendah' ? 'selected' : '' ?>>Stok rendah</option></select>
    <button class="btn" type="submit"><?= icon('search') ?> Cari</button>
    <button type="button" class="btn btn-primary" data-modal-open="productModal" data-title="Tambah Barang"
      data-fill-id="" data-fill-nama_produk="" data-fill-kategori_produk="" data-fill-harga="" data-fill-stok="0" data-fill-stok_minimum="5"><?= icon('plus') ?> Tambah Barang</button>
  </form>
  <div class="table-wrap"><table>
    <thead><tr><th>ID</th><th>Nama Barang</th><th>Kategori</th><th class="right">Harga</th><th class="right">Stok</th><th class="right">Min.</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): [$lbl, $cls] = stok_status($r['stok'], $r['stok_minimum']); ?>
      <tr>
        <td><?= (int)$r['id_produk'] ?></td><td><strong><?= e($r['nama_produk']) ?></strong></td><td><?= e($r['kategori_produk']) ?></td>
        <td class="right"><?= e(rupiah($r['harga'])) ?></td><td class="right"><?= (int)$r['stok'] ?></td><td class="right"><?= (int)$r['stok_minimum'] ?></td>
        <td><span class="badge <?= e($cls) ?>"><?= e($lbl) ?></span></td>
        <td class="actions">
          <button type="button" class="btn btn-sm" data-modal-open="productModal" data-title="Edit Barang"
            data-fill-id="<?= (int)$r['id_produk'] ?>" data-fill-nama_produk="<?= e($r['nama_produk']) ?>" data-fill-kategori_produk="<?= e($r['kategori_produk']) ?>"
            data-fill-harga="<?= (int)$r['harga'] ?>" data-fill-stok="<?= (int)$r['stok'] ?>" data-fill-stok_minimum="<?= (int)$r['stok_minimum'] ?>"><?= icon('edit', 15) ?> Edit</button>
          <button type="button" class="btn btn-sm btn-danger" data-delete="<?= (int)$r['id_produk'] ?>" data-name="<?= e($r['nama_produk']) ?>"><?= icon('trash', 15) ?> Hapus</button>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8" class="empty">Tidak ada barang yang cocok. Klik "Tambah Barang" untuk menambah data.</td></tr><?php endif; ?>
    </tbody></table></div>
  <p class="muted">Status: Aman (hijau), Menipis (kuning), Kritis(merah).</p>
</div>

<div class="modal" id="productModal" role="dialog" aria-modal="true">
  <div class="modal-box">
    <div class="modal-head"><h3 data-modal-title>Tambah Barang</h3><button type="button" class="icon-btn" data-modal-close aria-label="Tutup"><?= icon('x') ?></button></div>
    <form method="post" data-validate novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save"><input type="hidden" name="id" value="">
      <label>Nama barang<input name="nama_produk" maxlength="100" required data-msg="Nama barang wajib diisi."></label>
      <label>Kategori<input name="kategori_produk" maxlength="50" list="catlist" required data-msg="Kategori wajib diisi.">
        <datalist id="catlist"><?php foreach ($cats as $c): ?><option value="<?= e($c['kategori_produk']) ?>"><?php endforeach; ?></datalist></label>
      <div class="row2">
        <label>Harga jual (Rp)<input type="number" name="harga" min="0" step="1" required data-msg="Harga wajib diisi (angka 0 atau lebih)."></label>
        <label>Stok<input type="number" name="stok" min="0" step="1" required data-msg="Stok wajib diisi (angka 0 atau lebih)."></label>
      </div>
      <label>Stok minimum (batas peringatan)<input type="number" name="stok_minimum" min="0" step="1" required data-msg="Stok minimum wajib diisi."></label>
      <div class="modal-actions"><button type="button" class="btn" data-modal-close>Batal</button><button class="btn btn-primary" type="submit">Simpan</button></div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../includes/delete_modal.php'; require __DIR__ . '/../includes/footer.php'; ?>
