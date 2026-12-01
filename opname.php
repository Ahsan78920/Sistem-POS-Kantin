<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('Owner');
$self = 'owner/opname.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf($self);
    $id = (int)post('id_produk'); $fisik = post('stok_fisik'); $cat = mb_substr(post('catatan'), 0, 255);
    if ($id <= 0 || !ctype_digit($fisik) || strlen($fisik) > 7) {
        flash('error', 'Pilih barang dan isi stok fisik dengan angka bulat 0 atau lebih.'); redirect($self);
    }
    $fisik = (int)$fisik;
    try {
        $db->begin_transaction();
        $p = fetch_one($db, 'SELECT stok FROM product WHERE id_produk = ? FOR UPDATE', 'i', [$id]);
        if (!$p) { $db->rollback(); flash('error', 'Barang tidak ditemukan.'); redirect($self); }
        $sistem = (int)$p['stok']; $selisih = $fisik - $sistem;
        exec_stmt($db, 'UPDATE product SET stok = ? WHERE id_produk = ?', 'ii', [$fisik, $id]);
        exec_stmt($db, 'INSERT INTO stok_opname (id_produk, id_user, stok_sistem, stok_fisik, selisih, catatan) VALUES (?,?,?,?,?,?)',
            'iiiiis', [$id, current_user()['id'], $sistem, $fisik, $selisih, $cat]);
        $db->commit();
        flash('success', 'Stock opname tersimpan. Selisih: ' . ($selisih > 0 ? '+' : '') . $selisih . '.');
    } catch (mysqli_sql_exception $ex) {
        $db->rollback();
        flash('error', 'Gagal menyimpan stock opname.');
    }
    redirect($self);
}

$prods = fetch_all($db, 'SELECT id_produk, nama_produk, kategori_produk, stok, stok_minimum FROM product ORDER BY nama_produk');
$hist = fetch_all($db, 'SELECT o.*, p.nama_produk, u.username FROM stok_opname o JOIN product p ON p.id_produk=o.id_produk
    JOIN `user` u ON u.id_user=o.id_user ORDER BY o.id_opname DESC LIMIT 30');
$pageTitle = 'Stock Opname'; $active = 'opname';
require __DIR__ . '/../includes/header.php';
?>
<div class="grid two">
  <div class="card">
    <h3>Stok Saat Ini</h3>
    <div class="table-wrap"><table><thead><tr><th>Barang</th><th>Kategori</th><th class="right">Stok Sistem</th><th></th></tr></thead><tbody>
    <?php foreach ($prods as $p): ?><tr><td><?= e($p['nama_produk']) ?></td><td><?= e($p['kategori_produk']) ?></td><td class="right"><?= (int)$p['stok'] ?></td>
      <td><button type="button" class="btn btn-sm" data-modal-open="opnameModal" data-fill-id_produk="<?= (int)$p['id_produk'] ?>" data-fill-stok_fisik="<?= (int)$p['stok'] ?>" data-fill-catatan="" data-title="Opname: <?= e($p['nama_produk']) ?>">Hitung Fisik</button></td></tr>
    <?php endforeach; ?>
    <?php if (!$prods): ?><tr><td colspan="4" class="empty">Belum ada barang.</td></tr><?php endif; ?>
    </tbody></table></div>
  </div>
  <div class="card">
    <h3>Riwayat Opname</h3>
    <?php if ($hist): ?><ul class="rank"><?php foreach ($hist as $h): ?>
      <li><span><strong><?= e($h['nama_produk']) ?></strong><br><small class="muted"><?= e(date('d/m/Y H:i', strtotime($h['tanggal']))) ?> - <?= e($h['username']) ?><?= $h['catatan'] ? ' - ' . e($h['catatan']) : '' ?></small></span>
      <span class="nowrap"><?= (int)$h['stok_sistem'] ?> &rarr; <?= (int)$h['stok_fisik'] ?> <span class="badge <?= (int)$h['selisih'] === 0 ? 'success' : 'warning' ?>"><?= ((int)$h['selisih'] > 0 ? '+' : '') . (int)$h['selisih'] ?></span></span></li>
    <?php endforeach; ?></ul><?php else: ?><div class="empty">Belum ada riwayat opname.</div><?php endif; ?>
  </div>
</div>
<div class="modal" id="opnameModal" role="dialog" aria-modal="true"><div class="modal-box">
  <div class="modal-head"><h3 data-modal-title>Stock Opname</h3><button type="button" class="icon-btn" data-modal-close aria-label="Tutup"><?= icon('x') ?></button></div>
  <form method="post" data-validate novalidate>
    <?= csrf_field() ?><input type="hidden" name="id_produk" value="">
    <label>Stok fisik hasil hitung<input type="number" name="stok_fisik" min="0" step="1" required data-msg="Isi stok fisik (angka 0 atau lebih)."></label>
    <label>Catatan (opsional)<input name="catatan" maxlength="255"></label>
    <p class="muted">Stok sistem akan disesuaikan dengan stok fisik dan selisihnya dicatat.</p>
    <div class="modal-actions"><button type="button" class="btn" data-modal-close>Batal</button><button class="btn btn-primary" type="submit">Simpan Opname</button></div>
  </form></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
