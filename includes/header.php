<?php
// Bagian atas halaman: <head>, <header>, dan <nav>.
// $judul_halaman diisi oleh halaman pemanggil.
// $base = jalur ke folder utama ('../' untuk halaman di auth/ dan pages/,
// '' untuk index.php di folder utama).
$base = $base ?? '../';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judul_halaman ?? 'Beranda') ?> | Layanan Pengaduan Mahasiswa</title>
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css">
</head>
<body>
<header class="site-header">
    <a href="<?= $base ?>index.php" class="logo">Lapor<span>Kampus</span></a>

    <nav class="nav" aria-label="Menu utama">
        <?php if (sudah_login()): ?>
            <a href="<?= $base ?>pages/dashboard.php">Dashboard</a>
            <?php if (is_admin()): ?>
                <a href="<?= $base ?>pages/kategori.php">Kategori</a>
            <?php else: ?>
                <a href="<?= $base ?>pages/tambah.php">Buat Pengaduan</a>
            <?php endif; ?>
            <span class="nav-user">
                <?= e($_SESSION['nama']) ?>
                <small class="role-<?= e($_SESSION['role']) ?>"><?= e($_SESSION['role']) ?></small>
            </span>
            <a href="<?= $base ?>auth/logout.php" class="btn btn-kecil btn-garis">Logout</a>
        <?php else: ?>
            <a href="<?= $base ?>auth/login.php">Login</a>
            <a href="<?= $base ?>auth/register.php" class="btn btn-kecil">Register</a>
        <?php endif; ?>
    </nav>
</header>
<main class="container">
<?php tampil_pesan(); ?>
