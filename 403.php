<?php
if (!function_exists('e')) { require_once __DIR__ . '/includes/auth.php'; }
$u = current_user();
?><!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Akses Ditolak</title><link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>"></head>
<body class="center-page"><div class="card empty-card"><h1>403</h1><p>Anda tidak memiliki izin untuk membuka halaman ini.</p>
<a class="btn btn-primary" href="<?= e(base_url($u ? home_for($u['role']) : 'login.php')) ?>">Kembali</a></div></body></html>
