<?php
// =========================================================
// DASHBOARD (READ): daftar pengaduan.
// - Mahasiswa hanya melihat pengaduannya sendiri.
// - Admin melihat semua pengaduan.
// Ada pencarian (LIKE) dan filter kategori & status.
// =========================================================
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

wajib_login();

$cari        = trim($_GET['cari'] ?? '');
$kategori_id = (int) ($_GET['kategori'] ?? 0);
$status      = $_GET['status'] ?? '';

// Query dirakit sedikit demi sedikit. Nilai dari user selalu
// lewat tanda ? (prepared statement), tidak ditempel ke SQL.
$where  = [];
$params = [];

if (!is_admin()) {
    $where[]  = 'p.user_id = ?';
    $params[] = $_SESSION['user_id'];
}
if ($cari !== '') {
    $where[]  = '(p.judul LIKE ? OR p.isi LIKE ?)';
    $params[] = "%$cari%";
    $params[] = "%$cari%";
}
if ($kategori_id > 0) {
    $where[]  = 'p.kategori_id = ?';
    $params[] = $kategori_id;
}
if (in_array($status, DAFTAR_STATUS, true)) {
    $where[]  = 'p.status = ?';
    $params[] = $status;
}

$sql = 'SELECT p.*, k.nama_kategori, u.nama AS pelapor
        FROM pengaduan p
        JOIN kategori k ON p.kategori_id = k.id
        JOIN users u    ON p.user_id = u.id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY p.created_at DESC, p.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$daftar = $stmt->fetchAll();

// Ringkasan jumlah per status
$sql_ringkas = 'SELECT status, COUNT(*) AS jumlah FROM pengaduan';
$param_ringkas = [];
if (!is_admin()) {
    $sql_ringkas .= ' WHERE user_id = ?';
    $param_ringkas[] = $_SESSION['user_id'];
}
$sql_ringkas .= ' GROUP BY status';
$stmt = $pdo->prepare($sql_ringkas);
$stmt->execute($param_ringkas);
$ringkasan = array_fill_keys(DAFTAR_STATUS, 0);
foreach ($stmt->fetchAll() as $baris) {
    $ringkasan[$baris['status']] = (int) $baris['jumlah'];
}

// Daftar kategori untuk pilihan filter
$semua_kategori = $pdo->query('SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori')->fetchAll();

$judul_halaman = 'Dashboard';
require __DIR__ . '/../includes/header.php';
?>
<section class="judul-bar">
    <div>
        <h1><?= is_admin() ? 'Semua Pengaduan' : 'Pengaduan Saya' ?></h1>
        <p class="teks-redup">Halo, <?= e($_SESSION['nama']) ?>. Berikut daftar pengaduan<?= is_admin() ? ' yang masuk' : ' yang kamu kirim' ?>.</p>
    </div>
    <?php if (!is_admin()): ?>
        <a href="tambah.php" class="btn">+ Buat Pengaduan</a>
    <?php endif; ?>
</section>

<section class="ringkasan" aria-label="Ringkasan status">
    <?php foreach ($ringkasan as $nama_status => $jumlah): ?>
        <div class="kotak kotak-<?= strtolower($nama_status) ?>">
            <strong><?= $jumlah ?></strong>
            <span><?= $nama_status ?></span>
        </div>
    <?php endforeach; ?>
</section>

<form method="get" action="dashboard.php" class="filter">
    <input type="search" name="cari" placeholder="Cari judul atau isi pengaduan..." value="<?= e($cari) ?>">
    <select name="kategori" aria-label="Filter kategori">
        <option value="0">Semua kategori</option>
        <?php foreach ($semua_kategori as $k): ?>
            <option value="<?= (int) $k['id'] ?>" <?= $kategori_id === (int) $k['id'] ? 'selected' : '' ?>>
                <?= e($k['nama_kategori']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select name="status" aria-label="Filter status">
        <option value="">Semua status</option>
        <?php foreach (DAFTAR_STATUS as $s): ?>
            <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn">Cari</button>
    <?php if ($cari !== '' || $kategori_id || $status !== ''): ?>
        <a href="dashboard.php" class="btn btn-garis">Reset</a>
    <?php endif; ?>
</form>

<?php if (!$daftar): ?>
    <section class="card kosong">
        <p>Belum ada pengaduan yang cocok.</p>
        <?php if (!is_admin()): ?>
            <a href="tambah.php" class="btn">Buat pengaduan pertama</a>
        <?php endif; ?>
    </section>
<?php else: ?>
    <section class="grid-kartu">
        <?php foreach ($daftar as $p): ?>
            <?php
            $boleh_edit  = boleh_diubah_pemilik($p);
            $boleh_hapus = is_admin() || $boleh_edit;
            ?>
            <article class="kartu">
                <img src="../assets/uploads/<?= e($p['foto']) ?>" alt="Foto bukti: <?= e($p['judul']) ?>" class="kartu-foto">
                <div class="kartu-isi">
                    <div class="kartu-meta">
                        <span class="tag"><?= e($p['nama_kategori']) ?></span>
                        <span class="badge <?= kelas_status($p['status']) ?>"><?= e($p['status']) ?></span>
                    </div>
                    <h2><?= e($p['judul']) ?></h2>
                    <p class="teks-redup kecil">
                        <?php if (is_admin()): ?>Oleh <?= e($p['pelapor']) ?> &middot; <?php endif; ?>
                        <time datetime="<?= e($p['created_at']) ?>"><?= format_tanggal($p['created_at']) ?></time>
                    </p>
                    <div class="kartu-aksi">
                        <a href="detail.php?id=<?= (int) $p['id'] ?>" class="btn btn-kecil">Detail</a>
                        <?php if (is_admin() && $p['status'] === 'Pending'): ?>
                            <!-- Admin langsung memproses: status jadi Proses, lalu masuk ke halaman detail -->
                            <form method="post" action="detail.php?id=<?= (int) $p['id'] ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="status" value="Proses">
                                <button type="submit" class="btn btn-kecil btn-garis">Proses</button>
                            </form>
                        <?php endif; ?>
                        <?php if ($boleh_edit): ?>
                            <a href="edit.php?id=<?= (int) $p['id'] ?>" class="btn btn-kecil btn-abu"><?= $p['status'] === 'Tolak' ? 'Perbaiki' : 'Edit' ?></a>
                        <?php endif; ?>
                        <?php if ($boleh_hapus): ?>
                            <form method="post" action="hapus.php" onsubmit="return confirm('Yakin hapus pengaduan ini?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                <button type="submit" class="btn btn-kecil btn-merah">Hapus</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
