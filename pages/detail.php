<?php
// =========================================================
// DETAIL: isi lengkap pengaduan + riwayat tanggapan.
// Admin bisa mengubah status dan menambah tanggapan di sini.
// =========================================================
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

wajib_login();

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT p.*, k.nama_kategori, u.nama AS pelapor, u.nim
     FROM pengaduan p
     JOIN kategori k ON p.kategori_id = k.id
     JOIN users u    ON p.user_id = u.id
     WHERE p.id = ?'
);
$stmt->execute([$id]);
$p = $stmt->fetch();

// Mahasiswa tidak boleh melihat pengaduan milik orang lain
if (!$p || (!is_admin() && (int) $p['user_id'] !== (int) $_SESSION['user_id'])) {
    set_pesan('Pengaduan tidak ditemukan.', 'gagal');
    redirect('dashboard.php');
}

$error = '';

// ---------- Proses tanggapan admin ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin()) {
    cek_csrf();
    $status_baru = $_POST['status'] ?? '';
    $isi         = trim($_POST['isi'] ?? '');

    if (!in_array($status_baru, DAFTAR_STATUS, true)) {
        $error = 'Status tidak valid.';
    } elseif ($status_baru === 'Tolak' && $isi === '') {
        // Mahasiswa perlu tahu apa yang harus diperbaiki
        $error = 'Tulis alasan penolakan di kolom tanggapan.';
    } elseif ($isi === '' && $status_baru === $p['status']) {
        $error = 'Tulis tanggapan atau ubah status terlebih dahulu.';
    } else {
        // Transaksi: update status dan simpan tanggapan sekaligus
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('UPDATE pengaduan SET status = ? WHERE id = ?');
        $stmt->execute([$status_baru, $id]);

        if ($isi !== '') {
            $stmt = $pdo->prepare('INSERT INTO tanggapan (pengaduan_id, admin_id, isi) VALUES (?, ?, ?)');
            $stmt->execute([$id, $_SESSION['user_id'], $isi]);
        }

        $pdo->commit();

        set_pesan($isi !== ''
            ? 'Tanggapan tersimpan. Status sekarang: ' . $status_baru . '.'
            : 'Status diubah menjadi ' . $status_baru . '.');
        redirect('detail.php?id=' . $id);
    }
}

// ---------- Riwayat tanggapan ----------
$stmt = $pdo->prepare(
    'SELECT t.*, u.nama AS nama_admin
     FROM tanggapan t
     JOIN users u ON t.admin_id = u.id
     WHERE t.pengaduan_id = ?
     ORDER BY t.created_at ASC, t.id ASC'
);
$stmt->execute([$id]);
$daftar_tanggapan = $stmt->fetchAll();

$boleh_edit = boleh_diubah_pemilik($p);

// Alasan penolakan = tanggapan terakhir (status Tolak selalu disertai tanggapan)
$alasan_tolak = ($p['status'] === 'Tolak' && $daftar_tanggapan) ? end($daftar_tanggapan) : null;

// Status yang terpilih di form admin (tetap seperti pilihan terakhir kalau ada error)
$status_terpilih = $status_baru ?? $p['status'];

$judul_halaman = 'Detail Pengaduan';
require __DIR__ . '/../includes/header.php';
?>
<p><a href="dashboard.php">&larr; Kembali ke dashboard</a></p>

<?php if ($p['status'] === 'Tolak' && !is_admin()): ?>
    <div class="alert alert-gagal">
        <p><strong>Pengaduan ini ditolak admin.</strong></p>
        <?php if ($alasan_tolak): ?>
            <blockquote class="alasan-tolak">
                <p><?= nl2br(e($alasan_tolak['isi'])) ?></p>
                <small><?= e($alasan_tolak['nama_admin']) ?> &middot;
                    <time datetime="<?= e($alasan_tolak['created_at']) ?>"><?= format_tanggal($alasan_tolak['created_at']) ?></time></small>
            </blockquote>
        <?php endif; ?>
        <p>Klik <strong>Perbaiki</strong> untuk mengubah pengaduan. Setelah disimpan, status kembali menjadi Pending.</p>
    </div>
<?php endif; ?>

<div class="detail">
    <article class="card">
        <div class="kartu-meta">
            <span class="tag"><?= e($p['nama_kategori']) ?></span>
            <span class="badge <?= kelas_status($p['status']) ?>"><?= e($p['status']) ?></span>
        </div>
        <h1><?= e($p['judul']) ?></h1>
        <p class="teks-redup kecil">
            Dilaporkan oleh <?= e($p['pelapor']) ?><?= $p['nim'] ? ' (' . e($p['nim']) . ')' : '' ?>
            pada <time datetime="<?= e($p['created_at']) ?>"><?= format_tanggal($p['created_at']) ?></time>
        </p>
        <figure>
            <img src="../assets/uploads/<?= e($p['foto']) ?>" alt="Foto bukti pengaduan" class="foto-detail">
            <figcaption class="teks-redup kecil">Foto bukti</figcaption>
        </figure>
        <p class="isi-pengaduan"><?= nl2br(e($p['isi'])) ?></p>

        <?php if ($boleh_edit): ?>
            <div class="kartu-aksi">
                <a href="edit.php?id=<?= (int) $p['id'] ?>" class="btn btn-abu"><?= $p['status'] === 'Tolak' ? 'Perbaiki' : 'Edit' ?></a>
                <form method="post" action="hapus.php" onsubmit="return confirm('Yakin hapus pengaduan ini?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                    <button type="submit" class="btn btn-merah">Hapus</button>
                </form>
            </div>
        <?php endif; ?>
    </article>

    <aside class="card">
        <h2>Tanggapan</h2>
        <?php if (!$daftar_tanggapan): ?>
            <p class="teks-redup">Belum ada tanggapan dari admin.</p>
        <?php endif; ?>
        <ol class="timeline">
            <?php foreach ($daftar_tanggapan as $t): ?>
                <li>
                    <p><?= nl2br(e($t['isi'])) ?></p>
                    <small class="teks-redup">
                        <?= e($t['nama_admin']) ?> &middot;
                        <time datetime="<?= e($t['created_at']) ?>"><?= format_tanggal($t['created_at']) ?></time>
                    </small>
                </li>
            <?php endforeach; ?>
        </ol>

        <?php if (is_admin()): ?>
            <h3>Beri tanggapan</h3>
            <?php if ($error): ?>
                <p class="alert alert-gagal"><?= e($error) ?></p>
            <?php endif; ?>
            <form method="post" action="detail.php?id=<?= (int) $p['id'] ?>">
                <?= csrf_field() ?>
                <label for="status">Ubah status</label>
                <select id="status" name="status">
                    <?php foreach (DAFTAR_STATUS as $s): ?>
                        <option value="<?= $s ?>" <?= $status_terpilih === $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="isi">Tanggapan</label>
                <textarea id="isi" name="isi" rows="4" placeholder="Tulis tanggapan untuk pelapor..."></textarea>
                <p class="teks-redup kecil">Kalau memilih Tolak, tanggapan wajib berisi alasan penolakan.</p>

                <button type="submit" class="btn btn-penuh">Simpan Tanggapan</button>
            </form>
        <?php endif; ?>
    </aside>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
