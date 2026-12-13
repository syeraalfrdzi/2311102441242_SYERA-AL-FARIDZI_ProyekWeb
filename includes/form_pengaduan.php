<?php
// Form pengaduan dipakai bersama oleh tambah.php dan edit.php.
// Variabel yang dibutuhkan: $data, $error, $semua_kategori, $foto_wajib
?>
<?php foreach ($error as $err): ?>
    <p class="alert alert-gagal"><?= e($err) ?></p>
<?php endforeach; ?>

<!-- enctype multipart/form-data WAJIB supaya file bisa dikirim -->
<form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <label for="kategori_id">Kategori</label>
    <select id="kategori_id" name="kategori_id" required>
        <option value="">-- Pilih kategori --</option>
        <?php foreach ($semua_kategori as $k): ?>
            <option value="<?= (int) $k['id'] ?>" <?= (int) $data['kategori_id'] === (int) $k['id'] ? 'selected' : '' ?>>
                <?= e($k['nama_kategori']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="judul">Judul pengaduan</label>
    <input type="text" id="judul" name="judul" maxlength="150" value="<?= e($data['judul']) ?>" required>

    <label for="isi">Isi pengaduan</label>
    <textarea id="isi" name="isi" rows="5" required><?= e($data['isi']) ?></textarea>

    <label for="foto">Foto bukti <?= $foto_wajib ? '' : '(kosongkan kalau tidak diganti)' ?></label>
    <?php if (!empty($data['foto'])): ?>
        <img src="../assets/uploads/<?= e($data['foto']) ?>" alt="Foto saat ini" class="foto-preview">
    <?php endif; ?>
    <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png" <?= $foto_wajib ? 'required' : '' ?>>
    <small class="teks-redup">Format JPG/JPEG/PNG, maksimal 2 MB.</small>

    <div class="tombol-form">
        <a href="dashboard.php" class="btn btn-garis">Batal</a>
        <button type="submit" class="btn">Simpan</button>
    </div>
</form>
