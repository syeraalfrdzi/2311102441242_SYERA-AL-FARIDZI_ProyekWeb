<?php
// =========================================================
// KATEGORI (CREATE + READ): khusus admin.
// Menampilkan semua kategori beserta jumlah pengaduannya,
// dan form untuk menambah kategori baru.
// =========================================================
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

wajib_admin();

$error = [];
$data  = ['nama_kategori' => '', 'deskripsi' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $data['nama_kategori'] = trim($_POST['nama_kategori'] ?? '');
    $data['deskripsi']     = trim($_POST['deskripsi'] ?? '');

    if ($data['nama_kategori'] === '') {
        $error[] = 'Nama kategori wajib diisi.';
    } else {
        $cek = $pdo->prepare('SELECT COUNT(*) FROM kategori WHERE nama_kategori = ?');
        $cek->execute([$data['nama_kategori']]);
        if ((int) $cek->fetchColumn() > 0) {
            $error[] = 'Kategori dengan nama itu sudah ada.';
        }
    }

    if (!$error) {
        $stmt = $pdo->prepare('INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)');
        $stmt->execute([$data['nama_kategori'], $data['deskripsi']]);
        set_pesan('Kategori berhasil ditambahkan.');
        redirect('kategori.php');
    }
}

// LEFT JOIN supaya kategori yang belum punya pengaduan tetap tampil
$daftar = $pdo->query(
    'SELECT k.id, k.nama_kategori, k.deskripsi, COUNT(p.id) AS jumlah
     FROM kategori k
     LEFT JOIN pengaduan p ON p.kategori_id = k.id
     GROUP BY k.id, k.nama_kategori, k.deskripsi
     ORDER BY k.nama_kategori'
)->fetchAll();

$judul_halaman = 'Kelola Kategori';
require __DIR__ . '/../includes/header.php';
?>
<section class="judul-bar">
    <div>
        <h1>Kelola Kategori</h1>
        <p class="teks-redup">Kategori dipakai mahasiswa saat membuat pengaduan.</p>
    </div>
</section>

<div class="dua-kolom">
    <section class="card">
        <h2>Tambah kategori</h2>
        <?php foreach ($error as $err): ?>
            <p class="alert alert-gagal"><?= e($err) ?></p>
        <?php endforeach; ?>
        <form method="post" action="kategori.php">
            <?= csrf_field() ?>
            <label for="nama_kategori">Nama kategori</label>
            <input type="text" id="nama_kategori" name="nama_kategori" maxlength="100" value="<?= e($data['nama_kategori']) ?>" required>

            <label for="deskripsi">Deskripsi (opsional)</label>
            <input type="text" id="deskripsi" name="deskripsi" maxlength="255" value="<?= e($data['deskripsi']) ?>">

            <button type="submit" class="btn btn-penuh">Tambah</button>
        </form>
    </section>

    <section class="tabel-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th>Pengaduan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($daftar as $k): ?>
                <tr>
                    <td>
                        <strong><?= e($k['nama_kategori']) ?></strong>
                        <?php if ($k['deskripsi']): ?>
                            <div class="teks-redup kecil"><?= e($k['deskripsi']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= (int) $k['jumlah'] ?></td>
                    <td class="aksi">
                        <a href="kategori_edit.php?id=<?= (int) $k['id'] ?>" class="btn btn-kecil btn-abu">Edit</a>
                        <form method="post" action="kategori_hapus.php" onsubmit="return confirm('Hapus kategori ini?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
                            <button type="submit" class="btn btn-kecil btn-merah">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
