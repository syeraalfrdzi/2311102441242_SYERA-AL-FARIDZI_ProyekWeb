<?php
// =========================================================
// index.php: halaman beranda (publik).
// Menjelaskan aplikasi dan mengarahkan ke login/register.
// =========================================================
require __DIR__ . '/includes/fungsi.php';

$judul_halaman = 'Beranda';
$base = '';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="hero-teks">
        <h1>Sampaikan keluhanmu, pantau sampai selesai</h1>
        <p>LaporKampus membantu mahasiswa melaporkan masalah di kampus lengkap dengan
           foto bukti, lalu memantau status dan tanggapan dari admin.</p>
        <div class="hero-aksi">
            <?php if (sudah_login()): ?>
                <a href="pages/dashboard.php" class="btn">Buka Dashboard</a>
            <?php else: ?>
                <a href="auth/register.php" class="btn">Daftar Sekarang</a>
                <a href="auth/login.php" class="btn btn-garis">Login</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="alur">
    <h2>Cara kerjanya</h2>
    <div class="grid-3">
        <article class="card">
            <span class="langkah">1</span>
            <h3>Buat laporan</h3>
            <p>Pilih kategori, tulis masalahnya, dan unggah foto bukti.</p>
        </article>
        <article class="card">
            <span class="langkah">2</span>
            <h3>Diproses admin</h3>
            <p>Status berubah dari <span class="badge badge-pending">Pending</span>
               ke <span class="badge badge-proses">Proses</span>.</p>
        </article>
        <article class="card">
            <span class="langkah">3</span>
            <h3>Dapat tanggapan</h3>
            <p>Admin memberi tanggapan sampai laporan <span class="badge badge-selesai">Selesai</span>.</p>
        </article>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
