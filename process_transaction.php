<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');

function out($arr, $code = 200) { http_response_code($code); echo json_encode($arr); exit; }

$u = current_user();
if (!$u || $u['role'] !== 'Kasir') out(['ok' => false, 'error' => 'Akses ditolak. Silakan login sebagai kasir.'], 403);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['ok' => false, 'error' => 'Metode tidak diizinkan.'], 405);
$hdr = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!csrf_check($hdr)) out(['ok' => false, 'error' => 'Sesi tidak valid. Muat ulang halaman.', 'refresh' => true], 403);

$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) out(['ok' => false, 'error' => 'Data tidak valid.'], 400);

$token = (string)($in['token'] ?? '');
if (!preg_match('/^[a-f0-9]{32}$/', $token)) out(['ok' => false, 'error' => 'Token transaksi tidak valid. Muat ulang halaman.', 'refresh' => true], 400);

// Idempotensi: token yang sama tidak membuat transaksi baru (cegah klik ganda).
$dup = fetch_one($db, 'SELECT id_transaksi FROM `transaction` WHERE token = ? AND id_user = ?', 'si', [$token, $u['id']]);
if ($dup) out(['ok' => true, 'id' => (int)$dup['id_transaksi'], 'receipt' => base_url('kasir/receipt.php?id=' . (int)$dup['id_transaksi']), 'low' => []]);

// Validasi item
$items = [];
if (!isset($in['items']) || !is_array($in['items']) || !$in['items'] || count($in['items']) > 100) out(['ok' => false, 'error' => 'Keranjang kosong atau tidak valid.'], 400);
foreach ($in['items'] as $it) {
    if (!is_array($it) || !isset($it['id'], $it['qty']) || !is_int($it['id']) || !is_int($it['qty']) || $it['id'] <= 0 || $it['qty'] <= 0 || $it['qty'] > 9999)
        out(['ok' => false, 'error' => 'Jumlah barang harus berupa angka bulat positif.'], 400);
    $items[$it['id']] = ($items[$it['id']] ?? 0) + $it['qty'];
}

$tipe = (string)($in['diskon_tipe'] ?? 'rp'); $dn = $in['diskon_nilai'] ?? 0;
$metode = (string)($in['metode'] ?? 'Cash'); $uang = $in['uang'] ?? 0;
if (!in_array($tipe, ['rp', 'persen'], true)) out(['ok' => false, 'error' => 'Jenis diskon tidak valid.'], 400);
if (!is_int($dn) || $dn < 0 || $dn > 1000000000) out(['ok' => false, 'error' => 'Nilai diskon tidak valid.'], 400);
if (!in_array($metode, ['Cash', 'Cashless'], true)) out(['ok' => false, 'error' => 'Metode pembayaran tidak valid.'], 400);
if (!is_int($uang) || $uang < 0 || $uang > 10000000000) out(['ok' => false, 'error' => 'Nominal pembayaran tidak valid.'], 400);
if ($tipe === 'persen' && $dn > 100) out(['ok' => false, 'error' => 'Diskon persen maksimal 100.'], 400);

try {
    $db->begin_transaction();
    $ids = array_keys($items);
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $rows = fetch_all($db, "SELECT id_produk, nama_produk, harga, stok, stok_minimum FROM product WHERE id_produk IN ($ph) FOR UPDATE", str_repeat('i', count($ids)), $ids);
    $prod = [];
    foreach ($rows as $r) $prod[(int)$r['id_produk']] = $r;

    $subtotal = 0; $lines = [];
    foreach ($items as $id => $qty) {
        if (!isset($prod[$id])) { $db->rollback(); out(['ok' => false, 'error' => 'Ada barang yang sudah tidak tersedia. Muat ulang halaman.', 'refresh' => true], 409); }
        $p = $prod[$id];
        if ((int)$p['stok'] < $qty) { $db->rollback(); out(['ok' => false, 'error' => 'Stok ' . $p['nama_produk'] . ' tidak mencukupi (tersisa ' . (int)$p['stok'] . ').', 'refresh' => true], 409); }
        $harga = (int)round((float)$p['harga']);
        $sub = $harga * $qty; $subtotal += $sub;
        $lines[] = [$id, $qty, $harga, $sub];
    }

    $diskonOn = get_setting($db, 'diskon_aktif', '1') === '1';
    $maks = (int)get_setting($db, 'diskon_maks_persen', '20');
    $diskon = $tipe === 'persen' ? intdiv($subtotal * $dn, 100) : $dn;
    if ($diskon > 0 && !$diskonOn) { $db->rollback(); out(['ok' => false, 'error' => 'Fitur diskon sedang dinonaktifkan oleh Owner.'], 422); }
    if ($diskon * 100 > $subtotal * $maks) { $db->rollback(); out(['ok' => false, 'error' => 'Diskon melebihi batas maksimum ' . $maks . '% dari subtotal.'], 422); }
    $total = $subtotal - $diskon;
    if ($total < 0) { $db->rollback(); out(['ok' => false, 'error' => 'Total pembayaran tidak boleh negatif.'], 422); }

    if ($metode === 'Cashless') $uang = $total;
    if ($uang < $total) { $db->rollback(); out(['ok' => false, 'error' => 'Uang yang diterima kurang ' . rupiah($total - $uang) . '.'], 422); }
    $kembalian = $uang - $total;

    exec_stmt($db, 'INSERT INTO `transaction` (id_user, subtotal, diskon, total_bayar, kembalian, uang_diterima, metode_bayar, token) VALUES (?,?,?,?,?,?,?,?)',
        'iiiiiiss', [$u['id'], $subtotal, $diskon, $total, $kembalian, $uang, $metode, $token]);
    $idTrx = (int)$db->insert_id;

    $low = [];
    foreach ($lines as [$id, $qty, $harga, $sub]) {
        exec_stmt($db, 'INSERT INTO detail_transaction (id_transaksi, id_produk, jumlah, harga_satuan, subtotal_item) VALUES (?,?,?,?,?)', 'iiiii', [$idTrx, $id, $qty, $harga, $sub]);
        if (exec_stmt($db, 'UPDATE product SET stok = stok - ? WHERE id_produk = ? AND stok >= ?', 'iii', [$qty, $id, $qty]) !== 1) {
            throw new RuntimeException('stok');
        }
        $sisa = (int)$prod[$id]['stok'] - $qty;
        if ($sisa < (int)$prod[$id]['stok_minimum']) $low[] = ['nama' => $prod[$id]['nama_produk'], 'stok' => $sisa];
    }
    $db->commit();
    out(['ok' => true, 'id' => $idTrx, 'receipt' => base_url('kasir/receipt.php?id=' . $idTrx), 'low' => $low]);
} catch (Throwable $ex) {
    try { $db->rollback(); } catch (Throwable $e2) {}
    if ($ex instanceof mysqli_sql_exception && $ex->getCode() === 1062) {
        $dup = fetch_one($db, 'SELECT id_transaksi FROM `transaction` WHERE token = ?', 's', [$token]);
        if ($dup) out(['ok' => true, 'id' => (int)$dup['id_transaksi'], 'receipt' => base_url('kasir/receipt.php?id=' . (int)$dup['id_transaksi']), 'low' => []]);
    }
    error_log('POS transaksi gagal: ' . $ex->getMessage());
    out(['ok' => false, 'error' => 'Error: ' . $ex->getMessage()], 500);
}
