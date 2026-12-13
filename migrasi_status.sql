-- =========================================================
-- Migrasi status pengaduan (untuk database yang SUDAH ada)
-- Lama: Pending, Diproses, Selesai
-- Baru: Pending, Proses, Selesai, Tolak
--
-- Pakai file ini kalau database `db_pengaduan` di-import sebelum
-- status Tolak ditambahkan dan datanya ingin tetap disimpan.
-- Cara pakai: phpMyAdmin > pilih db_pengaduan > tab SQL/Import > file ini
-- atau lewat terminal: mysql -u root < migrasi_status.sql
--
-- Aman dijalankan lebih dari sekali.
-- Database baru cukup memakai database.sql, tidak perlu file ini.
-- =========================================================

USE db_pengaduan;

-- 1. Sementara izinkan nilai lama dan baru sekaligus,
--    supaya data lama tidak hilang saat diubah
ALTER TABLE pengaduan
  MODIFY status ENUM('Pending','Diproses','Proses','Selesai','Ditolak','Tolak')
  NOT NULL DEFAULT 'Pending';

-- 2. Ganti nilai lama ke nama baru
UPDATE pengaduan SET status = 'Proses' WHERE status = 'Diproses';
UPDATE pengaduan SET status = 'Tolak'  WHERE status = 'Ditolak';

-- 3. Kunci daftar status ke nilai baru saja
ALTER TABLE pengaduan
  MODIFY status ENUM('Pending','Proses','Selesai','Tolak')
  NOT NULL DEFAULT 'Pending';
