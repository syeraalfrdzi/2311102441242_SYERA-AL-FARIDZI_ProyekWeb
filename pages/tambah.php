<?php
// =========================================================
// TAMBAH (CREATE): mahasiswa mengirim pengaduan + foto bukti.
// =========================================================
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';
require __DIR__ . '/../includes/upload.php';

wajib_login();
if (is_admin()) {
    set_pesan('Pengaduan dibuat oleh mahasiswa. Admin cukup menanggapi.', 'info');
    redirect('dashboard.php');
}

$data  = ['kategori_id' => 0, 'judul' => '', 'isi' => '', 'foto' => ''];
$error = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    require __DIR__ . '/../includes/validasi_pengaduan.php';

    // Foto baru diupload hanya kalau isian lain sudah benar,
    // supaya tidak ada file nyasar di folder uploads.
    if (!$error) {
        $hasil = upload_foto($_FILES['foto'] ?? []);
        if (isset($hasil['error'])) {
            $error[] = $hasil['error'];
        }
    }

    if (!$error) {
        $stmt = $pdo->prepare(
            'INSERT INTO pengaduan (user_id, kategori_id, judul, isi, foto) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$_SESSION['user_id'], $data['kategori_id'], $data['judul'], $data['isi'], $hasil['nama']]);

        set_pesan('Pengaduan terkirim dan berstatus Pending.');
        redirect('dashboard.php');
    }
}

$semua_kategori = $pdo->query('SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori')->fetchAll();
$foto_wajib = true;

$judul_halaman = 'Buat Pengaduan';
require __DIR__ . '/../includes/header.php';
?>
<section class="card card-form lebar">
    <h1>Buat Pengaduan</h1>
    <p class="teks-redup">Jelaskan masalahnya dan sertakan foto bukti.</p>
    <?php require __DIR__ . '/../includes/form_pengaduan.php'; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
