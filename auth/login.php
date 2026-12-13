<?php
// =========================================================
// LOGIN: cari user berdasarkan username, cocokkan password
// dengan password_verify(), lalu simpan data user di $_SESSION.
// =========================================================
require __DIR__ . '/../config/koneksi.php';
require __DIR__ . '/../includes/fungsi.php';

if (sudah_login()) {
    redirect('../pages/dashboard.php');
}

$error    = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT id, nama, username, password, role FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // ID session diganti setelah login (mencegah session fixation)
        session_regenerate_id(true);

        $_SESSION['user_id']  = (int) $user['id'];
        $_SESSION['nama']     = $user['nama'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role']     = $user['role'];

        set_pesan('Login berhasil. Halo, ' . $user['nama'] . '!');
        redirect('../pages/dashboard.php');
    }

    // Pesan dibuat umum supaya tidak ketahuan mana yang salah
    $error = 'Username atau password salah.';
}

$judul_halaman = 'Login';
require __DIR__ . '/../includes/header.php';
?>
<section class="card card-form">
    <h1>Login</h1>
    <p class="teks-redup">Masuk untuk mengirim atau menanggapi pengaduan.</p>

    <?php if ($error): ?>
        <p class="alert alert-gagal"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" action="login.php">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="<?= e($username) ?>" required autofocus>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>

        <button type="submit" class="btn btn-penuh">Login</button>
    </form>
    <p class="teks-tengah">Belum punya akun? <a href="register.php">Register di sini</a></p>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
