<?php
// =========================================================
// fungsi.php: memulai session + fungsi bantu.
// File ini di-require di awal SETIAP halaman, sebelum ada
// output HTML, karena session_start() harus dipanggil duluan.
// =========================================================

if (session_status() === PHP_SESSION_NONE) {
    // Cookie session tidak bisa dibaca JavaScript (httponly)
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

const DAFTAR_STATUS = ['Pending', 'Proses', 'Selesai', 'Tolak'];

// Status yang masih boleh diedit/dihapus oleh mahasiswa pemiliknya.
// Tolak = admin minta pengaduan diperbaiki.
const STATUS_BISA_DIUBAH = ['Pending', 'Tolak'];

// Mengamankan teks sebelum ditampilkan (mencegah XSS)
function e($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Pindah halaman lalu hentikan script
function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

// ---------- Session & hak akses ----------

function sudah_login()
{
    return isset($_SESSION['user_id']);
}

function is_admin()
{
    return ($_SESSION['role'] ?? '') === 'admin';
}

// Apakah mahasiswa yang login boleh mengedit/menghapus pengaduan ini?
// Syarat: miliknya sendiri dan statusnya Pending atau Tolak.
function boleh_diubah_pemilik($pengaduan)
{
    return !is_admin()
        && (int) $pengaduan['user_id'] === (int) ($_SESSION['user_id'] ?? 0)
        && in_array($pengaduan['status'], STATUS_BISA_DIUBAH, true);
}

// Halaman yang hanya boleh dibuka setelah login
function wajib_login()
{
    if (!sudah_login()) {
        set_pesan('Silakan login terlebih dahulu.', 'gagal');
        redirect('../auth/login.php');
    }
}

// Halaman khusus admin (misalnya kelola kategori)
function wajib_admin()
{
    wajib_login();
    if (!is_admin()) {
        set_pesan('Halaman itu khusus admin.', 'gagal');
        redirect('../pages/dashboard.php');
    }
}

// ---------- Flash message (pesan sekali tampil) ----------

function set_pesan($teks, $jenis = 'sukses')
{
    $_SESSION['pesan'] = ['teks' => $teks, 'jenis' => $jenis];
}

function tampil_pesan()
{
    if (!empty($_SESSION['pesan'])) {
        $p = $_SESSION['pesan'];
        echo '<p class="alert alert-' . e($p['jenis']) . '">' . e($p['teks']) . '</p>';
        unset($_SESSION['pesan']);
    }
}

// ---------- Token CSRF ----------
// Token acak disimpan di session lalu ikut dikirim di setiap form.
// Kalau token tidak cocok, berarti form bukan dari aplikasi kita.

function csrf_field()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function cek_csrf()
{
    $token = $_POST['csrf'] ?? '';
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
        set_pesan('Sesi form kedaluwarsa, silakan coba lagi.', 'gagal');
        redirect('../pages/dashboard.php');
    }
}

// ---------- Tampilan ----------

// Nama class CSS untuk badge status
function kelas_status($status)
{
    return 'badge-' . strtolower($status);
}

function format_tanggal($tanggal)
{
    return date('d-m-Y H:i', strtotime($tanggal));
}
