<?php
/**
 * Validasi sisi server (diulang dari validasi JavaScript agar aman).
 * Setiap fungsi mengembalikan array error dengan key = nama field.
 */

// ---------------------------------------------------------------- Captcha (gambar huruf & angka bergelombang)
const CAPTCHA_LENGTH = 6;
/*
 * Campuran huruf besar, huruf kecil, dan angka. Dibuang karakter yang mirip satu sama lain
 * setelah gambar dibengkokkan: 0/O/o, 1/I/i/l/L, 5/S/s, 2/Z/z, serta c, v, w, x (huruf kecilnya
 * hanya versi kecil dari huruf besarnya, jadi sulit dibedakan ukurannya).
 */
const CAPTCHA_CHARS = 'ABCDEFGHJKMNPQRTUVWXY' . 'abdefghkmnpqrtuy' . '346789';

/** Buat kode baru. Yang ditampilkan di gambar disimpan apa adanya; yang dicocokkan disimpan huruf besar. */
function captcha_new(): string
{
    $code = '';
    for ($i = 0; $i < CAPTCHA_LENGTH; $i++) {
        $code .= CAPTCHA_CHARS[random_int(0, strlen(CAPTCHA_CHARS) - 1)];
    }
    $_SESSION['captcha_display'] = $code;
    $_SESSION['captcha'] = strtoupper($code);
    return $code;
}

/** Huruf besar dan kecil dianggap sama; kode hanya bisa dipakai sekali. */
function captcha_valid($answer): bool
{
    $answer = strtoupper(trim((string)$answer));
    $ok = isset($_SESSION['captcha']) && is_string($_SESSION['captcha']) && $answer !== ''
          && hash_equals($_SESSION['captcha'], $answer);
    unset($_SESSION['captcha'], $_SESSION['captcha_display']);
    return $ok;
}

// ---------------------------------------------------------------- Upload foto
/**
 * Cek file upload tanpa memindahkannya.
 * Return ['present' => bool, 'error' => ?string, 'ext' => ?string]
 */
function check_upload(string $field, bool $required = false): array
{
    $f = $_FILES[$field] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
        return ['present' => false, 'error' => $required ? 'Foto wajib diunggah.' : null, 'ext' => null];
    }
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > MAX_UPLOAD_BYTES) {
        return ['present' => true, 'error' => 'Ukuran foto maksimal 2 MB.', 'ext' => null];
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        return ['present' => true, 'error' => 'Foto gagal diunggah, silakan coba lagi.', 'ext' => null];
    }
    // Cek tipe file asli dari isi file (magic bytes), bukan dari ekstensi
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    $info = @getimagesize($f['tmp_name']);
    if (!isset($allowed[$mime]) || !$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
        return ['present' => true, 'error' => 'Format foto harus JPG atau PNG asli.', 'ext' => null];
    }
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
        return ['present' => true, 'error' => 'Ekstensi file harus .jpg, .jpeg, atau .png.', 'ext' => null];
    }
    return ['present' => true, 'error' => null, 'ext' => $allowed[$mime]];
}

/** Simpan file yang sudah lolos check_upload dengan nama unik. */
function store_upload(string $field, string $folder, string $ext): ?string
{
    $dir = UPLOAD_PATH . '/' . $folder;
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    // Cegah eksekusi script di folder upload
    if (!file_exists(UPLOAD_PATH . '/.htaccess')) {
        file_put_contents(UPLOAD_PATH . '/.htaccess', "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar|pl|py|cgi|sh)$\">\n  Require all denied\n</FilesMatch>\n");
    }
    $name = date('YmdHis') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    return move_uploaded_file($_FILES[$field]['tmp_name'], "$dir/$name") ? $name : null;
}

function delete_upload(?string $file, string $folder): void
{
    if ($file && preg_match('/^[\w.-]+$/', $file) && is_file(UPLOAD_PATH . "/$folder/$file")) {
        @unlink(UPLOAD_PATH . "/$folder/$file");
    }
}

// ---------------------------------------------------------------- Aturan field
function v_nama(string $v): ?string
{
    if ($v === '') return 'Nama wajib diisi.';
    if (!preg_match('/^[\p{L} ]+$/u', $v)) return 'Nama hanya boleh berisi huruf dan spasi.';
    if (mb_strlen($v) > 100) return 'Nama maksimal 100 karakter.';
    return null;
}

function v_username(string $v): ?string
{
    if ($v === '') return 'Username wajib diisi.';
    if (!preg_match('/^\w{4,20}$/', $v)) return 'Username 4–20 karakter, hanya huruf, angka, dan underscore.';
    return null;
}

function v_telp(string $v): ?string
{
    if ($v === '') return 'Nomor telepon wajib diisi.';
    if (!preg_match('/^(08|\+62)\d+$/', $v)) return 'Nomor telepon harus diawali 08 atau +62 dan hanya berisi angka.';
    $digits = strlen(preg_replace('/\D/', '', $v));
    if ($digits < 10 || $digits > 13) return 'Nomor telepon harus 10 sampai 13 digit angka.';
    return null;
}

function v_email(string $v): ?string
{
    if ($v === '') return 'Email wajib diisi.';
    if (!filter_var($v, FILTER_VALIDATE_EMAIL) || !preg_match('/^[^@\s]+@[^@\s]+\.[^@\s]+$/', $v)) {
        return 'Format email tidak valid (contoh: nama@domain.com).';
    }
    return null;
}

function v_password(string $p1, string $p2): array
{
    $err = [];
    if (strlen($p1) < 8) $err['password'] = 'Password minimal 8 karakter.';
    if ($p2 === '') $err['password2'] = 'Konfirmasi password wajib diisi.';
    elseif ($p1 !== $p2) $err['password2'] = 'Konfirmasi password tidak sama dengan password.';
    return $err;
}

function exists_in_users(string $column, string $value, int $exceptId = 0): bool
{
    global $db;
    if (!in_array($column, ['username', 'email'], true)) return false;
    $st = $db->prepare("SELECT 1 FROM users WHERE $column = ? AND id <> ?");
    $st->execute([$value, $exceptId]);
    return (bool)$st->fetchColumn();
}

/** Validasi data akun (register & admin tambah/edit user). */
function validate_user(array $d, bool $withPassword, int $exceptId = 0): array
{
    $err = [];
    if ($m = v_nama($d['nama'])) $err['nama'] = $m;
    if ($m = v_username($d['username'])) $err['username'] = $m;
    elseif (exists_in_users('username', $d['username'], $exceptId)) $err['username'] = 'Username sudah terdaftar, gunakan yang lain.';
    if ($d['alamat'] === '') $err['alamat'] = 'Domisili wajib diisi.';
    if ($m = v_telp($d['telp'])) $err['telp'] = $m;
    if ($m = v_email($d['email'])) $err['email'] = $m;
    elseif (exists_in_users('email', $d['email'], $exceptId)) $err['email'] = 'Email sudah terdaftar, gunakan email lain.';
    if ($withPassword) $err += v_password($d['password'], $d['password2']);
    return $err;
}

/** Validasi artikel resep (Bagian 6.2 PRD). */
function validate_article(array $d): array
{
    $err = [];
    if ($d['judul'] === '') $err['judul'] = 'Judul wajib diisi.';
    elseif (mb_strlen($d['judul']) > 150) $err['judul'] = 'Judul maksimal 150 karakter.';
    if (!in_array($d['daerah'], DAERAH_LIST, true)) $err['daerah'] = 'Pilih daerah dari daftar.';
    if (!in_array($d['kategori'], KATEGORI_LIST, true)) $err['kategori'] = 'Pilih jenis makanan dari daftar.';
    if (mb_strlen($d['ringkasan']) > 255) $err['ringkasan'] = 'Ringkasan maksimal 255 karakter.';
    if ($d['asal_usul'] === '') $err['asal_usul'] = 'Cerita asal-usul wajib diisi.';
    elseif (mb_strlen($d['asal_usul']) < 100) $err['asal_usul'] = 'Cerita asal-usul minimal 100 karakter (saat ini ' . mb_strlen($d['asal_usul']) . ').';
    if (count(lines($d['bahan'])) === 0) $err['bahan'] = 'Bahan wajib diisi, satu bahan per baris.';
    if (count(lines($d['langkah'])) === 0) $err['langkah'] = 'Langkah memasak wajib diisi, satu langkah per baris.';
    if (!ctype_digit($d['porsi']) || (int)$d['porsi'] < 1) $err['porsi'] = 'Porsi harus berupa angka positif.';
    if (!ctype_digit($d['waktu_masak']) || (int)$d['waktu_masak'] < 1) $err['waktu_masak'] = 'Waktu masak harus berupa angka positif (menit).';
    if (!array_key_exists($d['kesulitan'], KESULITAN_LIST)) $err['kesulitan'] = 'Pilih tingkat kesulitan.';
    if ($d['narasumber'] === '') $err['narasumber'] = 'Narasumber wajib diisi (misalnya nenek, ibu, atau buku).';
    elseif (mb_strlen($d['narasumber']) > 150) $err['narasumber'] = 'Narasumber maksimal 150 karakter.';
    return $err;
}

function validate_gallery(array $d): array
{
    $err = [];
    if ($d['nama_makanan'] === '') $err['nama_makanan'] = 'Nama makanan wajib diisi.';
    elseif (mb_strlen($d['nama_makanan']) > 100) $err['nama_makanan'] = 'Nama makanan maksimal 100 karakter.';
    if (!in_array($d['daerah'], DAERAH_LIST, true)) $err['daerah'] = 'Pilih daerah dari daftar.';
    if (!in_array($d['kategori'], KATEGORI_LIST, true)) $err['kategori'] = 'Pilih jenis makanan dari daftar.';
    if ($d['deskripsi'] === '') $err['deskripsi'] = 'Deskripsi wajib diisi.';
    return $err;
}

/** Ambil input POST yang sudah di-trim. */
function post(string $key): string
{
    return trim((string)($_POST[$key] ?? ''));
}

// ---------------------------------------------------------------- Helper form
function invalid(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' is-invalid' : '';
}

function field_error(array $errors, string $field): string
{
    return '<div class="invalid-feedback" data-for="' . e($field) . '">' . e($errors[$field] ?? '') . '</div>';
}

function options(array $list, ?string $selected, string $placeholder = 'Pilih salah satu', bool $assoc = false): string
{
    $html = '<option value="">' . e($placeholder) . '</option>';
    foreach ($list as $k => $v) {
        $val = $assoc ? $k : $v;
        $html .= '<option value="' . e($val) . '"' . ((string)$selected === (string)$val ? ' selected' : '') . '>' . e($v) . '</option>';
    }
    return $html;
}
