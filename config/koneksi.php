<?php
// =========================================================
// Koneksi database memakai PDO (PHP Data Objects).
// Sesuaikan dengan XAMPP/Laragon kamu. Bawaan: user "root",
// password kosong.
// =========================================================

$db_host = 'localhost';
$db_name = 'db_pengaduan';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO(
        "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            // Kalau query gagal, PDO melempar exception (lebih mudah dilacak)
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Hasil query berupa array asosiatif: $baris['judul']
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Pakai prepared statement asli dari MySQL
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Koneksi database gagal: ' . $e->getMessage());
}
