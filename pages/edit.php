<?php
// =========================================================
// EDIT (UPDATE): mahasiswa mengubah pengaduannya sendiri,
// hanya selama statusnya Pending atau Tolak.
// Pengaduan Tolak yang sudah diperbaiki kembali ke Pending.
// Kalau foto diganti, foto lama dihapus dari folder uploads.
// =========================================================
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';
require __DIR__ . '/../includes/upload.php';

wajib_login();

$id = (int) ($_GET['id'] ?? 0);

// "AND user_id = ?" memastikan hanya pemilik yang bisa mengedit
$stmt = $pdo->prepare('SELECT * FROM pengaduan WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $_SESSION['user_id']]);
$lama = $stmt->fetch();

if (!$lama) {
    set_pesan('Pengaduan tidak ditemukan.', 'gagal');
    redirect('dashboard.php');
}
if (!boleh_diubah_pemilik($lama)) {
    set_pesan('Pengaduan yang sudah diproses tidak bisa diedit.', 'gagal');
    redirect('detail.php?id=' . $id);
}

// Alasan penolakan (tanggapan terakhir) ditampilkan saat memperbaiki
$alasan_tolak = null;
if ($lama['status'] === 'Tolak') {
    $stmt = $pdo->prepare(
        'SELECT isi, created_at FROM tanggapan WHERE pengaduan_id = ?
         ORDER BY created_at DESC, id DESC LIMIT 1'
    );
    $stmt->execute([$id]);
    $alasan_tolak = $stmt->fetch();
}

$data  = $lama;
$error = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    require __DIR__ . '/../includes/validasi_pengaduan.php';

    $foto_baru = null;
    $ada_file  = isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE;

    if (!$error && $ada_file) {
        $hasil = upload_foto($_FILES['foto']);
        if (isset($hasil['error'])) {
            $error[] = $hasil['error'];
        } else {
            $foto_baru = $hasil['nama'];
        }
    }

    if (!$error) {
        $foto = $foto_baru ?? $lama['foto'];
        // Status selalu diset Pending: pengaduan Tolak yang diperbaiki
        // masuk antrean lagi untuk ditinjau admin.
        // Syarat status di WHERE mencegah status yang baru saja diubah
        // admin (misalnya ke Proses) tertimpa kembali menjadi Pending.
        $stmt = $pdo->prepare(
            "UPDATE pengaduan SET kategori_id = ?, judul = ?, isi = ?, foto = ?, status = 'Pending'
             WHERE id = ? AND user_id = ? AND status IN (?, ?)"
        );
        $stmt->execute([
            $data['kategori_id'], $data['judul'], $data['isi'], $foto,
            $id, $_SESSION['user_id'], ...STATUS_BISA_DIUBAH,
        ]);

        // rowCount() = 0 juga terjadi kalau isian tidak ada yang berubah,
        // jadi status dicek ulang untuk memastikan memang diblok.
        if ($stmt->rowCount() === 0) {
            $cek = $pdo->prepare('SELECT status FROM pengaduan WHERE id = ?');
            $cek->execute([$id]);
            if (!in_array($cek->fetchColumn(), STATUS_BISA_DIUBAH, true)) {
                if ($foto_baru) {
                    hapus_foto($foto_baru); // foto baru tidak jadi dipakai
                }
                set_pesan('Pengaduan sudah diproses admin, perubahan tidak disimpan.', 'gagal');
                redirect('detail.php?id=' . $id);
            }
        }

        // Foto lama dihapus setelah data baru tersimpan
        if ($foto_baru) {
            hapus_foto($lama['foto']);
        }

        set_pesan($lama['status'] === 'Tolak'
            ? 'Perbaikan terkirim. Status kembali menjadi Pending.'
            : 'Pengaduan berhasil diperbarui.');
        redirect('detail.php?id=' . $id);
    }
}

$semua_kategori = $pdo->query('SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori')->fetchAll();
$foto_wajib = false;

$judul_halaman = $lama['status'] === 'Tolak' ? 'Perbaiki Pengaduan' : 'Edit Pengaduan';
require __DIR__ . '/../includes/header.php';
?>
<section class="card card-form lebar">
    <h1><?= e($judul_halaman) ?></h1>
    <?php if ($lama['status'] === 'Tolak'): ?>
        <div class="alert alert-info">
            <?php if ($alasan_tolak): ?>
                <p><strong>Alasan penolakan:</strong></p>
                <blockquote class="alasan-tolak">
                    <p><?= nl2br(e($alasan_tolak['isi'])) ?></p>
                </blockquote>
            <?php endif; ?>
            <p>Perbaiki isian sesuai alasan di atas. Setelah disimpan, status kembali
               menjadi Pending dan admin akan meninjau ulang.</p>
        </div>
    <?php endif; ?>
    <?php require __DIR__ . '/../includes/form_pengaduan.php'; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
