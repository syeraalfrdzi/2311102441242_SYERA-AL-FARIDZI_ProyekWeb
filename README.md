# LaporKampus: Sistem Pengaduan Mahasiswa

Project akhir mata kuliah **Praktikum & Teori Pemrograman Web Dasar**.
Tema: **Sistem Pengaduan / Layanan Mahasiswa**.

Mahasiswa bisa mengirim pengaduan (misalnya fasilitas rusak) lengkap dengan
**foto bukti**, lalu memantau statusnya (**Pending → Proses → Selesai**).
Kalau pengaduan kurang lengkap, admin bisa memberi status **Tolak** beserta
alasannya; mahasiswa memperbaikinya dan status kembali ke **Pending**.
Admin melihat semua pengaduan, memberi **tanggapan**, mengubah status, dan
mengelola **kategori** pengaduan.

Dibuat dengan **HTML5, CSS3 native, PHP native (tanpa framework), dan MySQL (PDO)**.
Tidak memakai Bootstrap, Tailwind, atau library lain.

---

## Akun demo

| Role | Username | Password |
|---|---|---|
| Admin | `admin` | `admin123` |
| Mahasiswa | `mahasiswa` | `mahasiswa123` |

Akun ini otomatis dibuat saat `database.sql` di-import. Mahasiswa baru juga bisa
membuat akun sendiri lewat halaman **Register**.

---

## Cara menjalankan di localhost

### XAMPP
1. Salin folder project ke `C:\xampp\htdocs\` (contoh: `C:\xampp\htdocs\project-web-pengaduan`).
2. Buka **XAMPP Control Panel**, klik **Start** pada **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin`, pilih tab **Import**, pilih file `database.sql`, klik **Import**.
   Database `db_pengaduan` beserta tabel dan data awal akan dibuat.
4. Buka `http://localhost/project-web-pengaduan/` di browser.
5. Login dengan akun demo di atas.

### Laragon
1. Salin folder project ke `C:\laragon\www\`.
2. Klik **Start All**.
3. Klik **Database** (HeidiSQL) atau buka phpMyAdmin, lalu jalankan/import `database.sql`.
4. Buka `http://localhost/project-web-pengaduan/` atau `http://project-web-pengaduan.test`.

> Kalau user/password MySQL kamu bukan `root` dengan password kosong,
> ubah isinya di `config/koneksi.php`.
>
> Kalau `database.sql` pernah di-import sebelumnya, hapus dulu database
> `db_pengaduan` di phpMyAdmin supaya tidak muncul error "table already exists".

---

## Fitur

| Kebutuhan dari panduan | Di mana |
|---|---|
| Register, login, logout dengan `$_SESSION` | `auth/register.php`, `auth/login.php`, `auth/logout.php` |
| `password_hash()` dan `password_verify()` | `auth/register.php`, `auth/login.php` |
| Proteksi halaman + cek role admin | `wajib_login()` dan `wajib_admin()` di `includes/fungsi.php` |
| CRUD **pengaduan** (tabel berelasi ke users & kategori) | `pages/tambah.php`, `pages/dashboard.php`, `pages/detail.php`, `pages/edit.php`, `pages/hapus.php` |
| CRUD **kategori** | `pages/kategori.php` (tambah + daftar), `pages/kategori_edit.php`, `pages/kategori_hapus.php` |
| Tanggapan admin + ubah status | `pages/detail.php` (tabel `tanggapan`) |
| Pencarian `LIKE` + filter kategori & status | `pages/dashboard.php` |
| Upload gambar dengan validasi ekstensi & ukuran | `includes/upload.php` |
| Prepared statement + `htmlspecialchars()` | Semua query memakai `prepare()` + `execute()`; semua output lewat fungsi `e()` |
| HTML5 semantik, Flexbox/Grid, responsif | `header`, `nav`, `main`, `section`, `article`, `aside`, `footer`; `assets/css/style.css` |

Hak akses:
- **Mahasiswa**: membuat pengaduan, melihat pengaduannya sendiri, mengedit/menghapus selama status **Pending** atau **Tolak**. Pengaduan Tolak yang sudah diperbaiki otomatis kembali ke **Pending**.
- **Admin**: melihat semua pengaduan, memberi tanggapan, mengubah status (termasuk **Tolak**, wajib disertai alasan), menghapus pengaduan, dan mengelola kategori.

> Database yang di-import sebelum status **Tolak** ditambahkan perlu diperbarui, karena
> kolom `status` berubah (`Diproses` → `Proses`, ditambah `Tolak`). Pilih salah satu:
> - **Data ingin tetap ada**: jalankan `migrasi_status.sql` (lewat phpMyAdmin tab Import/SQL).
> - **Data boleh hilang**: hapus database `db_pengaduan`, lalu import ulang `database.sql`.

---

## Struktur folder

```
project-web-pengaduan/
├── assets/
│   ├── css/style.css          # Semua styling (CSS native)
│   └── uploads/               # Tempat foto bukti tersimpan
│       └── .htaccess          # Memblokir file PHP di folder ini
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── config/
│   └── koneksi.php            # Koneksi database (PDO)
├── includes/
│   ├── fungsi.php             # session_start() + fungsi bantu
│   ├── upload.php             # Fungsi upload & hapus foto
│   ├── header.php, footer.php # Kerangka halaman
│   ├── form_pengaduan.php     # Form dipakai tambah & edit
│   └── validasi_pengaduan.php # Validasi isian form pengaduan
├── pages/
│   ├── dashboard.php          # Daftar + cari + filter (Read)
│   ├── tambah.php             # Create pengaduan
│   ├── detail.php             # Detail + tanggapan admin
│   ├── edit.php               # Update pengaduan
│   ├── hapus.php              # Delete pengaduan
│   ├── kategori.php           # Create + Read kategori (admin)
│   ├── kategori_edit.php      # Update kategori (admin)
│   └── kategori_hapus.php     # Delete kategori (admin)
├── database.sql               # Struktur tabel + data awal
├── migrasi_status.sql         # Update status untuk database lama (Diproses → Proses, + Tolak)
├── index.php                  # Halaman beranda
└── README.md
```

---

## Struktur database

```
users (1) ──< pengaduan (banyak) >── (1) kategori
                   │
                   └──< tanggapan (banyak) >── (1) users (admin)
```

- **users**: `id, nama, nim, username, password (hash), role (admin/mahasiswa)`
- **kategori**: `id, nama_kategori, deskripsi`
- **pengaduan**: `id, user_id → users, kategori_id → kategori, judul, isi, foto, status, created_at`
- **tanggapan**: `id, pengaduan_id → pengaduan, admin_id → users, isi, created_at`

Aturan relasi (foreign key):
- `pengaduan.kategori_id` memakai **ON DELETE RESTRICT**: kategori yang masih dipakai tidak bisa dihapus.
- `tanggapan.pengaduan_id` memakai **ON DELETE CASCADE**: pengaduan dihapus, tanggapannya ikut terhapus.

Skema ini ternormalisasi: nama kategori dan data pelapor tidak ditulis ulang di
tabel pengaduan, cukup disimpan id-nya lalu digabung dengan `JOIN` saat ditampilkan.
