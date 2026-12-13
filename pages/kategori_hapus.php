<?php
// =========================================================
// KATEGORI (DELETE): khusus admin.
// Kategori yang masih dipakai pengaduan tidak boleh dihapus
// (sesuai foreign key ON DELETE RESTRICT di database).
// =========================================================
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

wajib_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('kategori.php');
}
cek_csrf();

$id = (int) ($_POST['id'] ?? 0);

$cek = $pdo->prepare('SELECT COUNT(*) FROM pengaduan WHERE kategori_id = ?');
$cek->execute([$id]);
$dipakai = (int) $cek->fetchColumn();

if ($dipakai > 0) {
    set_pesan("Kategori masih dipakai $dipakai pengaduan, jadi tidak bisa dihapus.", 'gagal');
    redirect('kategori.php');
}

$stmt = $pdo->prepare('DELETE FROM kategori WHERE id = ?');
$stmt->execute([$id]);

if ($stmt->rowCount() > 0) {
    set_pesan('Kategori berhasil dihapus.');
} else {
    set_pesan('Kategori tidak ditemukan.', 'gagal');
}
redirect('kategori.php');
