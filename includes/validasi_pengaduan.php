<?php
// Mengambil data form pengaduan dari $_POST lalu memeriksanya.
// Mengisi $data (judul, isi, kategori_id) dan menambah $error.

$data['kategori_id'] = (int) ($_POST['kategori_id'] ?? 0);
$data['judul']       = trim($_POST['judul'] ?? '');
$data['isi']         = trim($_POST['isi'] ?? '');

if ($data['judul'] === '' || $data['isi'] === '') {
    $error[] = 'Judul dan isi pengaduan wajib diisi.';
}
if (mb_strlen($data['judul']) > 150) {
    $error[] = 'Judul maksimal 150 karakter.';
}

// Pastikan kategori yang dipilih benar-benar ada di database
$cek = $pdo->prepare('SELECT COUNT(*) FROM kategori WHERE id = ?');
$cek->execute([$data['kategori_id']]);
if ((int) $cek->fetchColumn() === 0) {
    $error[] = 'Pilih kategori yang tersedia.';
}
