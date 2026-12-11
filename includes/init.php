<?php
/**
 * Bootstrap: konfigurasi, session, koneksi database, dan helper umum.
 * Di-include di baris pertama setiap halaman.
 */

$configFile = __DIR__ . '/../config.php';
if (!file_exists($configFile)) {
    die('File config.php belum ada. Salin config.example.php menjadi config.php lalu sesuaikan.');
}
require_once $configFile;

date_default_timezone_set('Asia/Jakarta');
define('ROOT_PATH', realpath(__DIR__ . '/..'));
define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('SESSION_TIMEOUT', 30 * 60);       // 30 menit tanpa aktivitas
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCK_MINUTES', 15);
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024);

// ---------------------------------------------------------------- Session
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// ---------------------------------------------------------------- Database
try {
    $db = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
    $db->exec("SET time_zone = '+07:00'");
} catch (PDOException $e) {
    http_response_code(500);
    die('Koneksi database gagal. Pastikan MySQL berjalan dan database.sql sudah di-import.');
}

// ---------------------------------------------------------------- Daftar pilihan
const KATEGORI_LIST = ['Makanan Utama', 'Lauk dan Sayur', 'Jajanan dan Kue', 'Minuman Tradisional', 'Sambal dan Bumbu'];
const DAERAH_LIST = ['Jawa Timur', 'Jawa Tengah', 'DI Yogyakarta', 'Jawa Barat', 'Sumatera Barat', 'Sumatera Selatan',
                     'Sulawesi Selatan', 'Bali', 'Maluku dan Papua', 'Lainnya'];
const KESULITAN_LIST = ['mudah' => 'Mudah', 'sedang' => 'Sedang', 'sulit' => 'Sulit'];

// ---------------------------------------------------------------- Helper output
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . (str_starts_with($path, 'http') || str_starts_with($path, '/') ? $path : url($path)));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function tanggal(?string $datetime, bool $withTime = false): string
{
    if (!$datetime) return '-';
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = strtotime($datetime);
    $s = date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
    return $withTime ? $s . ', ' . date('H:i', $t) : $s;
}

function excerpt(string $text, int $len = 120): string
{
    $text = trim(preg_replace('/\s+/', ' ', $text));
    return mb_strlen($text) > $len ? mb_substr($text, 0, $len) . '…' : $text;
}

function lines(string $text): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $text)), 'strlen'));
}

/** URL gambar: file upload bila ada, jika tidak memakai ilustrasi SVG bawaan. */
function img_src(?string $file, string $folder, string $label = ''): string
{
    if ($file && is_file(UPLOAD_PATH . "/$folder/$file")) {
        return url("uploads/$folder/" . rawurlencode($file));
    }
    return url('placeholder.php?t=' . rawurlencode($label ?: 'Nusantara Plate'));
}

function avatar_src(?string $file, string $nama): string
{
    if ($file && is_file(UPLOAD_PATH . "/profil/$file")) {
        return url('uploads/profil/' . rawurlencode($file));
    }
    return url('placeholder.php?avatar=1&t=' . rawurlencode($nama));
}

// ---------------------------------------------------------------- CSRF
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        flash('danger', 'Sesi formulir kedaluwarsa. Silakan ulangi.');
        redirect($_SERVER['HTTP_REFERER'] ?? url());
    }
}

// ---------------------------------------------------------------- Auth
$CURRENT_USER = null;

if (!empty($_SESSION['user_id'])) {
    // Session timeout 30 menit tanpa aktivitas
    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
        session_unset();
        session_regenerate_id(true);
        flash('warning', 'Sesi Anda berakhir karena tidak ada aktivitas selama 30 menit. Silakan login kembali.');
    } else {
        $_SESSION['last_activity'] = time();
        // Ambil ulang data user agar perubahan role/status oleh admin langsung berlaku
        $st = $db->prepare('SELECT * FROM users WHERE id = ?');
        $st->execute([$_SESSION['user_id']]);
        $CURRENT_USER = $st->fetch() ?: null;
        if (!$CURRENT_USER || $CURRENT_USER['status'] !== 'aktif') {
            $CURRENT_USER = null;
            session_unset();
            flash('danger', 'Akun Anda telah dinonaktifkan oleh admin.');
        }
    }
}

function current_user(): ?array
{
    global $CURRENT_USER;
    return $CURRENT_USER;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    return is_logged_in() && current_user()['role'] === 'admin';
}

function require_login(): array
{
    if (!is_logged_in()) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? null;
        flash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        redirect('login.php');
    }
    return current_user();
}

function require_admin(): array
{
    $u = require_login();
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        $pageTitle = 'Akses Ditolak';
        require ROOT_PATH . '/includes/header.php';
        echo '<section class="container py-5 text-center"><div class="np-card p-5 mx-auto" style="max-width:560px">'
           . '<i class="fa-solid fa-ban fa-3x text-accent mb-3"></i>'
           . '<h1 class="h3">403: Akses Ditolak</h1>'
           . '<p class="text-muted-np">Halaman ini khusus untuk admin. Akun Anda tidak memiliki hak akses.</p>'
           . '<a class="btn btn-accent" href="' . e(url('user/index.php')) . '">Kembali ke Dashboard</a></div></section>';
        require ROOT_PATH . '/includes/footer.php';
        exit;
    }
    return $u;
}

// ---------------------------------------------------------------- Pagination
function paginate(int $total, int $perPage): array
{
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min($pages, max(1, (int)($_GET['page'] ?? 1)));
    return [$page, $pages, ($page - 1) * $perPage];
}

function pagination_links(int $page, int $pages): string
{
    if ($pages <= 1) return '';
    $q = $_GET;
    $html = '<nav aria-label="Navigasi halaman"><ul class="pagination np-pagination justify-content-center flex-wrap">';
    $link = function ($p, $label, $disabled = false, $active = false) use ($q) {
        $q['page'] = $p;
        $cls = 'page-item' . ($disabled ? ' disabled' : '') . ($active ? ' active' : '');
        return '<li class="' . $cls . '"><a class="page-link" href="?' . e(http_build_query($q)) . '">' . $label . '</a></li>';
    };
    $html .= $link($page - 1, '&laquo;', $page <= 1);
    for ($i = 1; $i <= $pages; $i++) {
        $html .= $link($i, (string)$i, false, $i === $page);
    }
    $html .= $link($page + 1, '&raquo;', $page >= $pages);
    return $html . '</ul></nav>';
}

require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/components.php';
