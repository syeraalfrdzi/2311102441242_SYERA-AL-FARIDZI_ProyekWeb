<?php
// =========================================================
// REGISTER: membuat akun mahasiswa baru.
// Alur: validasi input -> cek username & NIM belum dipakai
// -> password_hash() -> INSERT -> isi $_SESSION (langsung login).
// =========================================================
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

if (sudah_login()) {
    redirect('../pages/dashboard.php');
}

$error = [];
$data  = ['nama' => '', 'nim' => '', 'username' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['nama']     = trim($_POST['nama'] ?? '');
    $data['nim']      = trim($_POST['nim'] ?? '');
    $data['username'] = trim($_POST['username'] ?? '');
    $password         = $_POST['password'] ?? '';
    $konfirmasi       = $_POST['konfirmasi'] ?? '';

    // 1. Validasi
    if ($data['nama'] === '' || $data['nim'] === '' || $data['username'] === '' || $password === '') {
        $error[] = 'Semua kolom wajib diisi.';
    }
    if (!preg_match('/^[0-9]{5,20}$/', $data['nim'])) {
        $error[] = 'NIM hanya boleh angka (5-20 digit).';
    }
    if (!preg_match('/^[a-zA-Z0-9_]{4,50}$/', $data['username'])) {
        $error[] = 'Username 4-50 karakter: huruf, angka, atau garis bawah.';
    }
    if (strlen($password) < 6) {
        $error[] = 'Password minimal 6 karakter.';
    }
    if ($password !== $konfirmasi) {
        $error[] = 'Konfirmasi password tidak sama.';
    }

    // 2. Username atau NIM sudah terdaftar?
    if (!$error) {
        $stmt = $pdo->prepare('SELECT username, nim FROM users WHERE username = ? OR nim = ?');
        $stmt->execute([$data['username'], $data['nim']]);
        foreach ($stmt->fetchAll() as $u) {
            if ($u['username'] === $data['username']) {
                $error[] = 'Username sudah dipakai.';
            }
            if ($u['nim'] === $data['nim']) {
                $error[] = 'NIM sudah terdaftar.';
            }
        }
    }

    // 3. Simpan dengan password yang sudah di-hash
    if (!$error) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            "INSERT INTO users (nama, nim, username, password, role) VALUES (?, ?, ?, ?, 'mahasiswa')"
        );
        $stmt->execute([$data['nama'], $data['nim'], $data['username'], $hash]);

        // 4. Langsung login: simpan data user ke session
        session_regenerate_id(true);
        $_SESSION['user_id']  = (int) $pdo->lastInsertId();
        $_SESSION['nama']     = $data['nama'];
        $_SESSION['username'] = $data['username'];
        $_SESSION['role']     = 'mahasiswa';

        set_pesan('Registrasi berhasil. Selamat datang, ' . $data['nama'] . '!');
        redirect('../pages/dashboard.php');
    }
}

$judul_halaman = 'Register';
require __DIR__ . '/../includes/header.php';
?>
<section class="card card-form">
    <h1>Buat Akun Mahasiswa</h1>
    <p class="teks-redup">Daftar untuk mengirim dan memantau pengaduan.</p>

    <?php foreach ($error as $err): ?>
        <p class="alert alert-gagal"><?= e($err) ?></p>
    <?php endforeach; ?>

    <form method="post" action="register.php">
        <label for="nama">Nama lengkap</label>
        <input type="text" id="nama" name="nama" value="<?= e($data['nama']) ?>" required>

        <label for="nim">NIM</label>
        <input type="text" id="nim" name="nim" inputmode="numeric" value="<?= e($data['nim']) ?>" required>

        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="<?= e($data['username']) ?>" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" minlength="6" required>

        <label for="konfirmasi">Ulangi password</label>
        <input type="password" id="konfirmasi" name="konfirmasi" required>

        <button type="submit" class="btn btn-penuh">Register</button>
    </form>
    <p class="teks-tengah">Sudah punya akun? <a href="login.php">Login di sini</a></p>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
