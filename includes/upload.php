<?php
// =========================================================
// upload.php: fungsi untuk upload dan hapus foto bukti.
// Validasi: ada file, ukuran maks 2 MB, ekstensi jpg/jpeg/png,
// dan isi file benar-benar gambar (dicek dengan getimagesize).
// =========================================================

const FOLDER_UPLOAD  = __DIR__ . '/../assets/uploads/';
const MAKS_UKURAN    = 2 * 1024 * 1024; // 2 MB dalam byte
const EKSTENSI_BOLEH = ['jpg', 'jpeg', 'png'];
const MIME_BOLEH     = ['image/jpeg', 'image/png'];

/**
 * Mengunggah foto dari $_FILES['nama_input'].
 * Mengembalikan array: ['nama' => nama file baru] kalau berhasil,
 * atau ['error' => pesan kesalahan] kalau gagal.
 */
function upload_foto($file)
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['error' => 'Foto bukti wajib dipilih.'];
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['error' => 'Ukuran foto maksimal 2 MB.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'Upload foto gagal, coba lagi.'];
    }

    // 1. Cek ukuran
    if ($file['size'] > MAKS_UKURAN) {
        return ['error' => 'Ukuran foto maksimal 2 MB.'];
    }

    // 2. Cek ekstensi dari nama file
    $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ekstensi, EKSTENSI_BOLEH, true)) {
        return ['error' => 'Foto harus berformat JPG, JPEG, atau PNG.'];
    }

    // 3. Cek isi file: apakah benar gambar? (nama file bisa dipalsukan)
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || !in_array($info['mime'], MIME_BOLEH, true)) {
        return ['error' => 'File yang diupload bukan gambar JPG/PNG yang valid.'];
    }

    // 4. Buat nama baru yang unik, supaya tidak bentrok dan
    //    tidak memakai nama asli dari user
    $nama_baru = 'bukti_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ekstensi;

    if (!move_uploaded_file($file['tmp_name'], FOLDER_UPLOAD . $nama_baru)) {
        return ['error' => 'Gagal menyimpan foto ke server.'];
    }

    return ['nama' => $nama_baru];
}

// Menghapus file foto lama dari folder uploads
function hapus_foto($nama_file)
{
    // basename() mencegah nama file berisi "../" keluar folder
    $path = FOLDER_UPLOAD . basename((string) $nama_file);
    if ($nama_file && is_file($path)) {
        unlink($path);
    }
}
