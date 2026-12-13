<?php
// =========================================================
// KATEGORI (UPDATE): mengubah nama/deskripsi kategori. Khusus admin.
// =========================================================
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

wajib_admin();

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM kategori WHERE id = ?');
$stmt->execute([$id]);
$data = $stmt->fetch();

if (!$data) {
    set_pesan('Kategori tidak ditemukan.', 'gagal');
    redirect('kategori.php');
}

$error = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $data['nama_kategori'] = trim($_POST['nama_kategori'] ?? '');
    $data['deskripsi']     = trim($_POST['deskripsi'] ?? '');

    if ($data['nama_kategori'] === '') {
        $error[] = 'Nama kategori wajib diisi.';
    } else {
        // Nama tidak boleh sama dengan kategori LAIN
        $cek = $pdo->prepare('SELECT COUNT(*) FROM kategori WHERE nama_kategori = ? AND id <> ?');
        $cek->execute([$data['nama_kategori'], $id]);
        if ((int) $cek->fetchColumn() > 0) {
            $error[] = 'Kategori dengan nama itu sudah ada.';
        }
    }

    if (!$error) {
        $stmt = $pdo->prepare('UPDATE kategori SET nama_kategori = ?, deskripsi = ? WHERE id = ?');
        $stmt->execute([$data['nama_kategori'], $data['deskripsi'], $id]);
        set_pesan('Kategori berhasil diperbarui.');
        redirect('kategori.php');
    }
}

$judul_halaman = 'Edit Kategori';
require __DIR__ . '/../includes/header.php';
?>
<section class="card card-form">
    <h1>Edit Kategori</h1>
    <?php foreach ($error as $err): ?>
        <p class="alert alert-gagal"><?= e($err) ?></p>
    <?php endforeach; ?>
    <form method="post" action="kategori_edit.php?id=<?= (int) $id ?>">
        <?= csrf_field() ?>
        <label for="nama_kategori">Nama kategori</label>
        <input type="text" id="nama_kategori" name="nama_kategori" maxlength="100" value="<?= e($data['nama_kategori']) ?>" required>

        <label for="deskripsi">Deskripsi (opsional)</label>
        <input type="text" id="deskripsi" name="deskripsi" maxlength="255" value="<?= e($data['deskripsi']) ?>">

        <div class="tombol-form">
            <a href="kategori.php" class="btn btn-garis">Batal</a>
            <button type="submit" class="btn">Simpan</button>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
