# Nusantara Plate

Portal dokumentasi resep dan cerita kuliner tradisional Nusantara (proyek UAS Pemrograman Web). Dibangun dengan PHP native, MySQL, dan Bootstrap 5 untuk dijalankan di XAMPP.

## Fitur Utama

### Halaman Publik
- **Beranda (`index.php`)**: pencarian resep, pintasan kategori, resep paling banyak dibaca beserta narasumbernya, resep terbaru, peta rasa ringkas, galeri foto, dan ulasan terbaru dari pembaca.
- **Arsip & Detail Resep (`artikel.php`, `artikel_detail.php`)**: filter berdasarkan daerah, jenis hidangan, dan urutan; cerita asal-usul beserta narasumber; **kalkulator porsi otomatis** yang menyesuaikan takaran bahan; komentar & rating 1-5; tombol suka, favorit, dan cetak resep.
- **Peta Rasa (`daerah.php`)**: persebaran jumlah resep dan foto galeri per daerah di Indonesia.
- **Galeri Makanan (`galeri.php`)**: foto makanan daerah kiriman anggota dengan filter dan modal lightbox.
- **Tentang Kami & Contact Us (`tentang.php`, `kontak.php`)**: profil portal dan formulir pesan langsung ke admin dengan gambar captcha.

### Area Kontributor (`user/`)
- **Dashboard Saya (`user/index.php`)**: ringkasan jumlah pembaca, rating, resep ditulis, foto galeri, daftar resep saya, galeri terbaru, tanggapan pembaca, dan resep favorit.
- **Manajemen Resep & Galeri (`user/artikel.php`, `user/galeri.php`)**: tambah, edit, dan hapus resep atau foto galeri milik sendiri.
- **Profil & Keamanan (`user/profil.php`, `user/password.php`)**: ubah nama, domisili, nomor telepon, ganti password, serta **pemilih foto profil bulat dengan fitur crop 1:1** (geser posisi, zoom, dan putar 90°).

### Area Admin (`admin/`)
- **Dashboard Laporan (`admin/index.php`)**: 4 kartu KPI, grafik batang tren bulanan (User, Artikel, Galeri), diagram donat jenis hidangan, daftar resep terpopuler, panel aktivitas & moderasi dengan filter pill, dan grafik sebaran daerah.
- **Kelola Data (`admin/users.php`, `admin/artikel.php`, `admin/galeri.php`, `admin/pesan.php`)**: manajemen akun pengguna, moderasi/edit artikel, kelola galeri, dan baca/hapus pesan masuk dari Contact Us (dilengkapi DataTables).
- **Export Laporan (`admin/export.php`)**: unduh data user dan artikel ke format **Excel (`.xls`)** maupun halaman cetak **PDF**.

### Tampilan & Keamanan
- **Tema & Tipografi**: palet *Gerabah & Kopi Tubruk* (`#2E1F1A`, `#FBF7F2`, `#A64B2A`, `#E6AE6A`) dengan font **Berkshire Swash** (brand), **Lora** (judul), dan **Plus Jakarta Sans** (teks & grafik).
- **Responsif 3 Mode**: Desktop (navbar horizontal dengan garis bawah mengikuti hover/fokus), Tablet (tombol cepat akun + tombol Menu), dan HP (sidebar geser dari samping), dilengkapi smooth scroll (Lenis) dan favicon SVG/PNG lintas browser.
- **Keamanan**: password di-hash (`password_hash`), seluruh query memakai prepared statement (PDO), output di-escape, token CSRF di semua form, session timeout 30 menit, blokir login 15 menit setelah 5 kali gagal, validasi isi file unggahan (magic bytes), proteksi eksekusi script pada `uploads/.htaccess`, dan captcha gambar sekali pakai berbasis server.

## Desain UI (Figma)

Desain antarmuka lengkap tersedia di Figma: [Nusantara Plate — UI Design System & Screens](https://www.figma.com/design/W8RNN9TuVn0vsNwlFGBHas)

- **01 · Design System**: token warna lokal, skala tipografi, dan komponen siap pakai (`Button`, `Badge`, `Card/Recipe`, `Card/Gallery`, `Card/KPI Tile`).
- **02 · Website Publik**: layar Beranda Desktop (1440px), Beranda Mobile (390px), dan Sidebar Geser Mobile (390px).
- **03 · Dashboards**: layar Dashboard Admin Laporan (1440px) dan Dashboard User Studio Kontributor (1440px).

## Kebutuhan Sistem

- XAMPP (Apache, MySQL/MariaDB, PHP 8.x)
- Ekstensi PHP **GD** dengan dukungan FreeType (untuk gambar captcha)

## Cara Menjalankan

1. Letakkan folder proyek ini di `C:\xampp\htdocs\UAS-NusantaraPlate`.
2. Aktifkan ekstensi **GD** pada PHP (lihat bagian *Mengaktifkan Ekstensi GD* di bawah), lalu jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Import `database.sql` lewat phpMyAdmin (tab **Import**) atau jalankan perintah berikut di terminal:
   ```bash
   C:\xampp\mysql\bin\mysql.exe -uroot < database.sql
   ```
   Perintah ini akan membuat ulang database `uas_nusantara_plate` beserta data demo.
4. Salin `config.example.php` menjadi `config.php` bila belum ada, lalu sesuaikan kredensial database dan `BASE_URL`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'uas_nusantara_plate');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('BASE_URL', '/UAS-NusantaraPlate');
   define('MODERASI_ARTIKEL', false);
   ```
5. Buka di browser: http://localhost/UAS-NusantaraPlate/

## Mengaktifkan Ekstensi GD

Captcha pada form Daftar dan Contact Us berupa gambar 6 karakter bergelombang yang dibuat di server menggunakan PHP GD. Jika GD belum aktif di XAMPP:

1. Buka `C:\xampp\php\php.ini` (dari XAMPP Control Panel: klik **Config** pada baris Apache, pilih `PHP (php.ini)`).
2. Cari baris `;extension=gd`, hapus tanda `;` di depannya sehingga menjadi `extension=gd`, lalu simpan.
3. Restart Apache (**Stop** lalu **Start**).
4. Cek hasil dengan membuka http://localhost/UAS-NusantaraPlate/api/captcha_img.php. Jika berhasil, tampil gambar kode captcha (bukan teks *"Ekstensi GD belum aktif"*).

## Akun Demo

| Peran | Email | Password |
|---|---|---|
| Admin | `admin@nusantaraplate.test` | `admin12345` |
| User | `zakaria_elise@example.com` (juga `anyabutler06@example.com`, `katie.fraser@example.com`, `steven7@example.com`, `grace.franklin@example.com`) | `user12345` |

Akun admin pertama dibuat lewat `database.sql`. Pendaftaran melalui halaman Daftar selalu menghasilkan role `user`.

## Struktur Proyek

```text
UAS-NusantaraPlate/
├── index.php                 Beranda / landing page
├── tentang.php               Tentang Nusantara Plate
├── artikel.php               Daftar & pencarian resep
├── artikel_detail.php        Detail resep, kalkulator porsi, komentar & rating
├── daerah.php                Peta rasa menurut daerah
├── galeri.php                Galeri foto makanan & lightbox
├── kontak.php                Formulir Contact Us
├── register.php              Pendaftaran akun kontributor (dengan crop avatar & captcha)
├── login.php, logout.php     Autentikasi & pembatasan gagal login
├── placeholder.php           Ilustrasi & avatar inisial SVG cadangan
├── config.example.php        Contoh konfigurasi database & aplikasi
├── database.sql              Skema tabel MySQL & data demo
├── admin/                    Dashboard laporan, kelola user/artikel/galeri/pesan, export
├── user/                     Dashboard kontributor, resep/galeri sendiri, favorit, profil, password
├── api/
│   ├── cek.php               Validasi live ketersediaan username & email
│   └── captcha_img.php       Generator gambar captcha bergelombang (PHP GD)
├── assets/
│   ├── css/style.css         Stylesheet tema Gerabah & Kopi Tubruk
│   ├── js/app.js             Validasi form, crop foto profil, navbar indicator, lightbox, kalkulator porsi
│   ├── js/motion.js          Smooth scroll (Lenis), animasi judul & kartu (GSAP/Motion)
│   └── img/                  Motif SVG dan favicon (SVG, PNG 32px, Apple Touch Icon)
├── includes/
│   ├── init.php              Inisialisasi session, koneksi PDO, helper umum
│   ├── validation.php        Validasi server, upload aman, captcha
│   ├── components.php        Komponen kartu resep, galeri, avatar picker, badge
│   ├── header.php, footer.php            Layout halaman publik
│   ├── panel_header.php, panel_footer.php Layout dashboard user & admin
│   ├── pages/                Form artikel & galeri bersama (user dan admin)
│   └── fonts/                Font DejaVu Serif Bold untuk captcha (LICENSE-DejaVu.txt)
└── uploads/
    ├── .htaccess             Menolak eksekusi script di folder upload
    ├── artikel/              10 foto demo artikel resep (1280x720)
    ├── galeri/               10 foto demo galeri makanan (900x900)
    └── profil/               Foto profil pengguna (diabaikan oleh Git)
```

## Catatan Konfigurasi

- **Moderasi artikel**: ubah `MODERASI_ARTIKEL` menjadi `true` di `config.php` bila ingin setiap resep baru dari user berstatus *Menunggu* sampai disetujui admin.
- **Foto demo**: 10 foto resep dan 10 foto galeri demo sudah tersedia di `uploads/artikel/` dan `uploads/galeri/`. Untuk foto profil (`uploads/profil/`), bila belum diunggah akan otomatis menampilkan avatar inisial dari `placeholder.php`.
- **Captcha**: memakai 6 huruf/angka acak tanpa karakter yang mirip (`0/O`, `1/I/l`, `5/S`, `2/Z`), disimpan di session, tidak peka huruf besar/kecil, berlaku sekali pakai, dan dapat diganti langsung lewat tombol **Ganti Kode**.
