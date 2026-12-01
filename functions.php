<?php
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rupiah($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function base_url($path = '') {
    static $base = null;
    if ($base === null) {
        $root = str_replace('\\', '/', realpath(__DIR__ . '/..'));
        $doc = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
        $base = rtrim(substr($root, strlen($doc)), '/');
    }
    return $base . '/' . ltrim($path, '/');
}
function redirect($path) { header('Location: ' . base_url($path)); exit; }
function flash($type, $msg) { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; }
function get_flash() {
    if (!empty($_SESSION['flash'])) { $f = $_SESSION['flash']; unset($_SESSION['flash']); return $f; }
    return null;
}
function post($key, $default = '') { return isset($_POST[$key]) ? trim((string)$_POST[$key]) : $default; }
function valid_date($d) {
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}
function fetch_all($db, $sql, $types = '', $params = []) {
    $st = $db->prepare($sql);
    if ($types !== '') $st->bind_param($types, ...$params);
    $st->execute();
    $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();
    return $rows;
}
function fetch_one($db, $sql, $types = '', $params = []) {
    $r = fetch_all($db, $sql, $types, $params);
    return $r ? $r[0] : null;
}
function exec_stmt($db, $sql, $types = '', $params = []) {
    $st = $db->prepare($sql);
    if ($types !== '') $st->bind_param($types, ...$params);
    $st->execute();
    $n = $st->affected_rows;
    $st->close();
    return $n;
}
function get_setting($db, $key, $default = '') {
    $r = fetch_one($db, 'SELECT nilai FROM pengaturan WHERE kunci = ?', 's', [$key]);
    return $r ? $r['nilai'] : $default;
}
function set_setting($db, $key, $val) {
    exec_stmt($db, 'INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)', 'ss', [$key, $val]);
}
// Status stok: habis / kritis / menipis / aman
function stok_status($stok, $min) {
    $stok = (int)$stok; $min = (int)$min;
    if ($stok <= 0) return ['Habis', 'danger'];
    if ($stok < $min) return ['Kritis', 'danger'];
    if ($stok <= $min * 2) return ['Menipis', 'warning'];
    return ['Aman', 'success'];
}
