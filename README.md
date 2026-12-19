# Nusantara Plate

Portal dokumentasi resep dan cerita kuliner tradisional Nusantara (proyek UAS Pemrograman Web). Dibangun menggunakan **Laravel 12** (PHP 8.2+), **MySQL**, dan **Bootstrap 5** dengan tampilan bertema *Gerabah & Kopi Tubruk*.

> Versi PHP Native sebelumnya tetap tersimpan rapi pada branch `php-native`.

## Fitur Utama

### Halaman Publik
- **Beranda (`/`)**: pencarian resep, pintasan kategori, resep paling banyak dibaca beserta narasumbernya, resep terbaru, peta rasa ringkas, galeri foto, dan ulasan terbaru dari pembaca.
- **Arsip & Detail Resep (`/resep`, `/resep/{id}`)**: filter berdasarkan daerah, jenis hidangan, dan urutan; cerita asal-usul beserta narasumber; **kalkulator porsi otomatis** yang menyesuaikan takaran bahan; komentar & rating 1-5; tombol suka, favorit, dan cetak resep.
- **Peta Rasa (`/peta-rasa`)**: persebaran jumlah resep dan foto galeri per daerah di Indonesia.
- **Galeri Makanan (`/galeri`)**: foto makanan daerah kiriman anggota dengan filter dan modal lightbox.
- **Tentang Kami & Contact Us (`/tentang`, `/kontak`)**: profil portal dan formulir pesan langsung ke admin dengan gambar captcha.

### Area Kontributor (`/user`)
- **Dashboard Saya (`/user`)**: ringkasan jumlah pembaca, rating, resep ditulis, foto galeri, daftar resep saya, galeri terbaru, tanggapan pembaca, dan resep favorit.
- **Manajemen Resep & Galeri (`/user/resep`, `/user/galeri`)**: tambah, edit, dan hapus resep atau foto galeri milik sendiri.
- **Profil & Keamanan (`/user/profil`, `/user/password`)**: ubah nama, domisili, nomor telepon, ganti password, serta **pemilih foto profil bulat dengan fitur crop 1:1** (geser posisi, zoom, dan putar 90°).

### Area Admin (`/admin`)
- **Dashboard Laporan (`/admin`)**: 4 kartu KPI, grafik batang tren bulanan (User, Artikel, Galeri), diagram donat jenis hidangan, daftar resep terpopuler, panel aktivitas & moderasi dengan filter pill, dan grafik sebaran daerah.
- **Kelola Data (`/admin/users`, `/admin/resep`, `/admin/galeri`, `/admin/pesan`)**: manajemen akun pengguna, moderasi/edit artikel, kelola galeri, dan baca/hapus pesan masuk dari Contact Us (dilengkapi DataTables).
- **Export Laporan (`/admin/export`)**: unduh data user dan artikel ke format **Excel (`.xls`)** maupun halaman cetak **PDF**.

### Tampilan & Keamanan
- **Tema & Tipografi**: palet *Gerabah & Kopi Tubruk* (`#2E1F1A`, `#FBF7F2`, `#A64B2A`, `#E6AE6A`) dengan font **Berkshire Swash** (brand), **Lora** (judul), dan **Plus Jakarta Sans** (teks & grafik).
- **Responsif 3 Mode**: Desktop (navbar horizontal dengan garis bawah mengikuti hover/fokus), Tablet (tombol cepat akun + tombol Menu), dan HP (sidebar geser dari samping), dilengkapi smooth scroll (Lenis) dan favicon SVG/PNG lintas browser.
- **Keamanan**: password di-hash (`Hash::make` / bcrypt), query parameter binding (PDO/Eloquent), output di-escape Blade (`{{ }}`), proteksi CSRF bawaan Laravel (`@csrf`), middleware sesi aktif dengan timeout 30 menit, blokir login 15 menit setelah 5 kali gagal (`login_attempts`), validasi isi file unggahan (*magic bytes*), proteksi eksekusi script pada `public/uploads/.htaccess`, dan captcha gambar PHP GD sekali pakai.

## Desain UI (Figma)

Desain antarmuka lengkap tersedia di Figma: [Nusantara Plate — UI Design System & Screens](https://www.figma.com/design/W8RNN9TuVn0vsNwlFGBHas)

- **01 · Design System**: token warna lokal, skala tipografi, dan komponen siap pakai (`Button`, `Badge`, `Card/Recipe`, `Card/Gallery`, `Card/KPI Tile`).
- **02 · Website Publik**: layar Beranda Desktop (1440px), Beranda Mobile (390px), dan Sidebar Geser Mobile (390px).
- **03 · Dashboards**: layar Dashboard Admin Laporan (1440px) dan Dashboard User Studio Kontributor (1440px).

## Kebutuhan Sistem

- PHP 8.2+ (XAMPP / Laragon) dengan ekstensi **PDO MySQL** dan **GD** (FreeType) aktif
- Composer 2.x
- MySQL / MariaDB

## Cara Menjalankan

1. Jalankan **MySQL** (dan Apache bila membuka lewat XAMPP) di XAMPP Control Panel.
2. Import `database.sql` lewat phpMyAdmin (tab **Import**) atau jalankan perintah berikut di terminal:
   ```bash
   C:\xampp\mysql\bin\mysql.exe -uroot < database.sql
   ```
3. Pasang dependensi Laravel bila folder `vendor/` belum ada:
   ```bash
   composer install
   ```
4. Salin `.env.example` menjadi `.env` bila belum ada, sesuaikan kredensial database (`DB_DATABASE=uas_nusantara_plate`), lalu buat `APP_KEY`:
   ```bash
   php artisan key:generate
   ```
5. Jalankan server Laravel:
   ```bash
   php artisan serve
   ```
   Lalu buka di browser: **http://127.0.0.1:8000**  
   *(Alternatif lewat Apache XAMPP: buka **http://localhost/UAS-NusantaraPlate/** — otomatis diarahkan ke `public/`.)*

## Akun Demo

| Peran | Email | Password |
|---|---|---|
| Admin | `admin@nusantaraplate.test` | `admin12345` |
| User | `zakaria_elise@example.com` (juga `anyabutler06@example.com`, `katie.fraser@example.com`, `steven7@example.com`, `grace.franklin@example.com`) | `user12345` |

## Struktur Proyek (MVC Laravel)

```text
UAS-NusantaraPlate/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── PublicController.php    Beranda, resep, detail, peta rasa, galeri, tentang, kontak
│   │   │   ├── AuthController.php      Login (proteksi 5x gagal), register, logout
│   │   │   ├── UserController.php      Dashboard kontributor, resep, galeri, favorit, profil, password
│   │   │   ├── AdminController.php     Dashboard laporan, kelola user/artikel/galeri/pesan, export
│   │   │   └── UtilityController.php   API cek unik, captcha gambar GD, placeholder SVG
│   │   └── Middleware/
│   │       ├── EnsureActiveSession.php Timeout sesi 30 menit & cek status akun aktif
│   │       ├── EnsureLoggedIn.php      Proteksi halaman user & redirect intended URL
│   │       └── EnsureAdmin.php         Proteksi halaman admin (403 Akses Ditolak)
│   ├── Models/                         User, Article, Gallery, Comment, Favorite, Like, Message, LoginAttempt
│   ├── Services/                       CaptchaService, UploadService, NusantaraValidator
│   └── Support/Nusantara.php           Helper tanggal, gambar, badge, flash, pagination
├── config/nusantara.php                Daftar daerah, kategori, kesulitan, batas upload & login
├── database.sql                        Skema 8 tabel MySQL & data demo
├── public/
│   ├── assets/                         style.css, app.js, motion.js, motif SVG & favicon
│   └── uploads/                        Foto demo artikel/galeri, foto profil, .htaccess anti-script
├── resources/
│   ├── fonts/                          DejaVuSerif-Bold.ttf untuk captcha gambar
│   └── views/                          Layout Blade (app, panel), partials, public, auth, user, admin
├── routes/web.php                      Seluruh routing aplikasi (60 route)
└── tests/Feature/NusantaraPlateTest.php Pengujian otomatis fitur utama
```
