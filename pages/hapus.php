<?php
// =========================================================
// HAPUS (DELETE): menghapus pengaduan beserta foto buktinya.
// - Admin boleh menghapus pengaduan mana pun.
// - Mahasiswa hanya pengaduannya sendiri yang Pending atau Tolak.
// Hanya menerima POST + token CSRF.
// =========================================================
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';
require __DIR__ . '/../includes/upload.php';

wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}
cek_csrf();

$id = (int) ($_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM pengaduan WHERE id = ?');
$stmt->execute([$id]);
$p = $stmt->fetch();

$boleh = $p && (is_admin() || boleh_diubah_pemilik($p));

if (!$boleh) {
    set_pesan('Pengaduan tidak ditemukan atau tidak boleh dihapus.', 'gagal');
    redirect('dashboard.php');
}

// Tanggapan ikut terhapus otomatis karena ON DELETE CASCADE
$stmt = $pdo->prepare('DELETE FROM pengaduan WHERE id = ?');
$stmt->execute([$id]);

hapus_foto($p['foto']);

set_pesan('Pengaduan berhasil dihapus.');
redirect('dashboard.php');
