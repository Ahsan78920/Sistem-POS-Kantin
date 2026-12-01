<?php
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';

function current_user() { return $_SESSION['user'] ?? null; }
function home_for($role) { return $role === 'Owner' ? 'owner/dashboard.php' : 'kasir/index.php'; }

function require_role($role) {
    $u = current_user();
    if (!$u) { flash('error', 'Silakan login terlebih dahulu.'); redirect('login.php'); }
    if ($u['role'] !== $role) { http_response_code(403); include __DIR__ . '/../403.php'; exit; }
}
function require_login() {
    if (!current_user()) { flash('error', 'Silakan login terlebih dahulu.'); redirect('login.php'); }
}
