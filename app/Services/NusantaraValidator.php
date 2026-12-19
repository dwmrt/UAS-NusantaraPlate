<?php

namespace App\Services;

use App\Models\User;
use App\Support\Nusantara;

class NusantaraValidator
{
    public static function nama(string $v): ?string
    {
        if ($v === '') return 'Nama wajib diisi.';
        if (!preg_match('/^[\p{L} ]+$/u', $v)) return 'Nama hanya boleh berisi huruf dan spasi.';
        if (mb_strlen($v) > 100) return 'Nama maksimal 100 karakter.';
        return null;
    }

    public static function username(string $v): ?string
    {
        if ($v === '') return 'Username wajib diisi.';
        if (!preg_match('/^\w{4,20}$/', $v)) return 'Username 4–20 karakter, hanya huruf, angka, dan underscore.';
        return null;
    }

    public static function telp(string $v): ?string
    {
        if ($v === '') return 'Nomor telepon wajib diisi.';
        if (!preg_match('/^(08|\+62)\d+$/', $v)) return 'Nomor telepon harus diawali 08 atau +62 dan hanya berisi angka.';
        $digits = strlen((string) preg_replace('/\D/', '', $v));
        if ($digits < 10 || $digits > 13) return 'Nomor telepon harus 10 sampai 13 digit angka.';
        return null;
    }

    public static function email(string $v): ?string
    {
        if ($v === '') return 'Email wajib diisi.';
        if (!filter_var($v, FILTER_VALIDATE_EMAIL) || !preg_match('/^[^@\s]+@[^@\s]+\.[^@\s]+$/', $v)) {
            return 'Format email tidak valid (contoh: nama@domain.com).';
        }
        return null;
    }

    public static function password(string $p1, string $p2): array
    {
        $err = [];
        if (strlen($p1) < 8) $err['password'] = 'Password minimal 8 karakter.';
        if ($p2 === '') $err['password2'] = 'Konfirmasi password wajib diisi.';
        elseif ($p1 !== $p2) $err['password2'] = 'Konfirmasi password tidak sama dengan password.';
        return $err;
    }

    public static function existsInUsers(string $column, string $value, int $exceptId = 0): bool
    {
        if (!in_array($column, ['username', 'email'], true)) {
            return false;
        }
        return User::where($column, $value)->where('id', '<>', $exceptId)->exists();
    }

    public static function validateUser(array $d, bool $withPassword, int $exceptId = 0): array
    {
        $err = [];
        if ($m = self::nama($d['nama'])) $err['nama'] = $m;
        if ($m = self::username($d['username'])) $err['username'] = $m;
        elseif (self::existsInUsers('username', $d['username'], $exceptId)) $err['username'] = 'Username sudah terdaftar, gunakan yang lain.';
        if ($d['alamat'] === '') $err['alamat'] = 'Domisili wajib diisi.';
        if ($m = self::telp($d['telp'])) $err['telp'] = $m;
        if ($m = self::email($d['email'])) $err['email'] = $m;
        elseif (self::existsInUsers('email', $d['email'], $exceptId)) $err['email'] = 'Email sudah terdaftar, gunakan email lain.';
        if ($withPassword) $err += self::password($d['password'], $d['password2']);
        return $err;
    }

    public static function validateArticle(array $d): array
    {
        $err = [];
        $daerahList = config('nusantara.daerah');
        $kategoriList = config('nusantara.kategori');
        $kesulitanList = config('nusantara.kesulitan');

        if ($d['judul'] === '') $err['judul'] = 'Judul wajib diisi.';
        elseif (mb_strlen($d['judul']) > 150) $err['judul'] = 'Judul maksimal 150 karakter.';
        if (!in_array($d['daerah'], $daerahList, true)) $err['daerah'] = 'Pilih daerah dari daftar.';
        if (!in_array($d['kategori'], $kategoriList, true)) $err['kategori'] = 'Pilih jenis makanan dari daftar.';
        if (mb_strlen($d['ringkasan']) > 255) $err['ringkasan'] = 'Ringkasan maksimal 255 karakter.';
        if ($d['asal_usul'] === '') $err['asal_usul'] = 'Cerita asal-usul wajib diisi.';
        elseif (mb_strlen($d['asal_usul']) < 100) $err['asal_usul'] = 'Cerita asal-usul minimal 100 karakter (saat ini ' . mb_strlen($d['asal_usul']) . ').';
        if (count(Nusantara::lines($d['bahan'])) === 0) $err['bahan'] = 'Bahan wajib diisi, satu bahan per baris.';
        if (count(Nusantara::lines($d['langkah'])) === 0) $err['langkah'] = 'Langkah memasak wajib diisi, satu langkah per baris.';
        if (!ctype_digit($d['porsi']) || (int) $d['porsi'] < 1) $err['porsi'] = 'Porsi harus berupa angka positif.';
        if (!ctype_digit($d['waktu_masak']) || (int) $d['waktu_masak'] < 1) $err['waktu_masak'] = 'Waktu masak harus berupa angka positif (menit).';
        if (!array_key_exists($d['kesulitan'], $kesulitanList)) $err['kesulitan'] = 'Pilih tingkat kesulitan.';
        if ($d['narasumber'] === '') $err['narasumber'] = 'Narasumber wajib diisi (misalnya nenek, ibu, atau buku).';
        elseif (mb_strlen($d['narasumber']) > 150) $err['narasumber'] = 'Narasumber maksimal 150 karakter.';
        return $err;
    }

    public static function validateGallery(array $d): array
    {
        $err = [];
        $daerahList = config('nusantara.daerah');
        $kategoriList = config('nusantara.kategori');

        if ($d['nama_makanan'] === '') $err['nama_makanan'] = 'Nama makanan wajib diisi.';
        elseif (mb_strlen($d['nama_makanan']) > 100) $err['nama_makanan'] = 'Nama makanan maksimal 100 karakter.';
        if (!in_array($d['daerah'], $daerahList, true)) $err['daerah'] = 'Pilih daerah dari daftar.';
        if (!in_array($d['kategori'], $kategoriList, true)) $err['kategori'] = 'Pilih jenis makanan dari daftar.';
        if ($d['deskripsi'] === '') $err['deskripsi'] = 'Deskripsi wajib diisi.';
        return $err;
    }
}
