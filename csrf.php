<?php
function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check($token = null) {
    $token = $token ?? ($_POST['csrf'] ?? '');
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}
// Dipanggil di awal setiap proses POST yang mengubah data.
function require_post_csrf($back = 'index.php') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
        flash('error', 'Permintaan tidak valid atau sesi kedaluwarsa. Silakan ulangi.');
        redirect($back);
    }
}
