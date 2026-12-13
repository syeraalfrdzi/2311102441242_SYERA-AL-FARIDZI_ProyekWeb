<?php
// =========================================================
// LOGOUT: kosongkan $_SESSION, hapus cookie, hancurkan session.
// =========================================================
require __DIR__ . '/../includes/fungsi.php';

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

session_destroy();

// Session baru hanya untuk menampilkan pesan di halaman login
session_start();
set_pesan('Kamu sudah logout.', 'info');
redirect('login.php');
