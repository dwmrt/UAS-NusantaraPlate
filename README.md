# Nusantara Plate

Portal dokumentasi resep dan cerita kuliner tradisional Nusantara (proyek UAS Pemrograman Web).
PHP native + MySQL + Bootstrap 5, dijalankan di XAMPP. Spesifikasi lengkap ada di PRD.

## Cara menjalankan

1. Letakkan folder ini di `C:\xampp\htdocs\UAS-NusantaraPlate`.
2. Aktifkan ekstensi **GD** (dipakai untuk gambar captcha), lihat bagian *Mengaktifkan GD* di bawah.
   Lalu jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Import `database.sql` lewat phpMyAdmin (tab Import) atau:
   `C:\xampp\mysql\bin\mysql.exe -uroot < database.sql`
   (Perintah ini menghapus dan membuat ulang database `uas_nusantara_plate`.)
4. Salin `config.example.php` menjadi `config.php` bila belum ada, lalu sesuaikan
   kredensial database dan `BASE_URL`.
5. Buka http://localhost/UAS-NusantaraPlate/

## Mengaktifkan GD

Captcha di form Daftar dan Contact Us berupa gambar yang dibuat PHP dengan ekstensi GD.
Di XAMPP bawaan ekstensi ini sering masih nonaktif, dan tanpa GD gambar captcha tidak muncul.

1. Buka `C:\xampp\php\php.ini` (di XAMPP Control Panel: tombol **Config** pada baris Apache, pilih `PHP (php.ini)`).
2. Cari baris `;extension=gd`, hapus tanda `;` di depannya sehingga menjadi `extension=gd`, lalu simpan.
3. Restart Apache: tekan **Stop** lalu **Start** pada baris Apache.

Cek berhasil: buka http://localhost/UAS-NusantaraPlate/api/captcha_img.php, yang tampil harus gambar kode,
bukan tulisan "Ekstensi GD belum aktif".

## Akun demo

| Peran | Email | Password |
|---|---|---|
| Admin | admin@nusantaraplate.test | admin12345 |
| User  | zakaria_elise@example.com (juga anyabutler06@, katie.fraser@, steven7@, grace.franklin@) | sesuai hash di `database.sql` |

Akun admin pertama dibuat langsung lewat `database.sql`; pendaftaran biasa selalu menghasilkan role `user`.

## Struktur folder

```
index.php, tentang.php, galeri.php, artikel.php, artikel_detail.php,
daerah.php, kontak.php, register.php, login.php, logout.php   halaman tamu
user/        dashboard, profil, password, resep & galeri milik sendiri, favorit
admin/       dashboard laporan, kelola user/artikel/galeri, pesan, export
includes/    init (session, DB, helper), validation, components, layout
includes/pages/  form artikel & galeri (dipakai bersama oleh user dan admin)
includes/fonts/  font DejaVu Serif Bold untuk gambar captcha (lisensi bebas, lihat LICENSE-DejaVu.txt)
api/cek.php  cek username/email sudah terdaftar (validasi langsung di form)
api/captcha_img.php  gambar captcha bergelombang (butuh GD)
placeholder.php  ilustrasi SVG sementara untuk data yang belum punya foto
uploads/     foto unggahan (dibuat otomatis, tidak masuk Git)
```

## Catatan

- **Foto demo**: data demo belum memiliki foto, sehingga tampil ilustrasi bertuliskan
  "Ilustrasi sementara, foto belum diunggah". Unggah foto sendiri atau foto bebas pakai lewat menu Edit.
- **Moderasi artikel (FR-33)**: set `MODERASI_ARTIKEL` ke `true` di `config.php`
  agar artikel baru dari user berstatus *Menunggu* sampai disetujui admin.
- **Keamanan**: password di-hash (`password_hash`), semua query memakai prepared statement,
  output di-escape, token CSRF di semua form, session timeout 30 menit, login diblokir
  15 menit setelah 5 kali salah, upload dicek dari isi file (bukan ekstensi) dan
  folder `uploads/` menolak eksekusi script.
- **Captcha**: gambar 6 huruf dan angka acak yang diputar dan dibengkokkan, dibuat di server
  (`api/captcha_img.php`). Kodenya disimpan di session, tidak pernah dikirim sebagai teks ke browser,
  berlaku sekali pakai, dan huruf besar/kecil dianggap sama. Karakter yang mirip (0/O, 1/I/l, 5/S, 2/Z)
  tidak dipakai. Tombol **Ganti Kode** memuat gambar baru tanpa memuat ulang halaman.
