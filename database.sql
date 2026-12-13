-- =========================================================
-- Database aplikasi Layanan Pengaduan Mahasiswa
-- Cara pakai: phpMyAdmin > tab Import > pilih file ini > Import
-- atau lewat terminal: mysql -u root < database.sql
-- =========================================================

CREATE DATABASE IF NOT EXISTS db_pengaduan
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

USE db_pengaduan;

-- ---------------------------------------------------------
-- 1. users: akun admin dan mahasiswa
--    password berisi HASIL password_hash(), jadi panjangnya 255.
--    role menentukan halaman apa saja yang boleh dibuka.
-- ---------------------------------------------------------
CREATE TABLE users (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  nama        VARCHAR(100) NOT NULL,
  nim         VARCHAR(20)  NULL UNIQUE,
  username    VARCHAR(50)  NOT NULL UNIQUE,
  password    VARCHAR(255) NOT NULL,
  role        ENUM('admin','mahasiswa') NOT NULL DEFAULT 'mahasiswa',
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- 2. kategori: jenis pengaduan (dikelola admin, CRUD lengkap)
-- ---------------------------------------------------------
CREATE TABLE kategori (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  nama_kategori  VARCHAR(100) NOT NULL UNIQUE,
  deskripsi      VARCHAR(255) NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- 3. pengaduan: laporan dari mahasiswa (CRUD lengkap)
--    Berelasi ke users (pelapor) dan kategori.
--    ON DELETE RESTRICT: kategori tidak bisa dihapus selama
--    masih dipakai pengaduan.
--    Status Tolak: mahasiswa harus memperbaiki pengaduan,
--    lalu statusnya kembali ke Pending.
-- ---------------------------------------------------------
CREATE TABLE pengaduan (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  user_id      INT          NOT NULL,
  kategori_id  INT          NOT NULL,
  judul        VARCHAR(150) NOT NULL,
  isi          TEXT         NOT NULL,
  foto         VARCHAR(255) NOT NULL,
  status       ENUM('Pending','Proses','Selesai','Tolak') NOT NULL DEFAULT 'Pending',
  created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pengaduan_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_pengaduan_kategori FOREIGN KEY (kategori_id)
    REFERENCES kategori(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- 4. tanggapan: balasan admin untuk sebuah pengaduan
--    Satu pengaduan bisa punya banyak tanggapan.
--    ON DELETE CASCADE: pengaduan dihapus, tanggapannya ikut hilang.
-- ---------------------------------------------------------
CREATE TABLE tanggapan (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  pengaduan_id  INT  NOT NULL,
  admin_id      INT  NOT NULL,
  isi           TEXT NOT NULL,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_tanggapan_pengaduan FOREIGN KEY (pengaduan_id)
    REFERENCES pengaduan(id) ON DELETE CASCADE,
  CONSTRAINT fk_tanggapan_admin FOREIGN KEY (admin_id)
    REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================================
-- Data awal
-- Akun demo (password di bawah sudah di-hash dengan password_hash):
--   admin     / admin123      (role admin)
--   mahasiswa / mahasiswa123  (role mahasiswa)
-- =========================================================
INSERT INTO users (nama, nim, username, password, role) VALUES
('Administrator', NULL, 'admin',
 '$2y$10$Q0.GPB/3hg.yfvzRXiJIi.E.5ItWhbOtg.7JgGJrTet.6lFD2B28G', 'admin'),
('Mahasiswa Demo', '2400000001', 'mahasiswa',
 '$2y$10$ohgBFM7FvjbtMT.5.ZGD..irBuQVpJ25Iv2fFS2.9I1W.50zDd.3a', 'mahasiswa');

INSERT INTO kategori (nama_kategori, deskripsi) VALUES
('Fasilitas Kampus', 'Kerusakan gedung, kelas, toilet, parkir, dan sarana lain'),
('Akademik',         'Jadwal kuliah, nilai, KRS, dan dosen'),
('Administrasi',     'Pembayaran, surat-menyurat, dan layanan TU'),
('Kebersihan',       'Sampah dan kebersihan lingkungan kampus'),
('Lainnya',          'Pengaduan yang tidak masuk kategori lain');
