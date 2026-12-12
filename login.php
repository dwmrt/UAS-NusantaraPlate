<?php
require __DIR__ . '/includes/init.php';
if (is_logged_in()) redirect(is_admin() ? 'admin/index.php' : 'user/index.php');

$error = '';
$email = '';
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

/** Jumlah gagal login dalam jendela waktu + kapan blokir berakhir. */
function login_lock_status(PDO $db, string $email, string $ip): array
{
    $st = $db->prepare('SELECT COUNT(*) n, MAX(attempted_at) last FROM login_attempts
                        WHERE (email = ? OR ip = ?) AND attempted_at > (NOW() - INTERVAL ' . LOGIN_LOCK_MINUTES . ' MINUTE)');
    $st->execute([$email, $ip]);
    $r = $st->fetch();
    $sisa = $r['last'] ? (strtotime($r['last']) + LOGIN_LOCK_MINUTES * 60 - time()) : 0;
    return [(int)$r['n'], max(0, $sisa)];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = post('email');
    $password = (string)($_POST['password'] ?? '');
    [$gagal, $sisa] = login_lock_status($db, $email, $ip);

    if ($gagal >= LOGIN_MAX_ATTEMPTS) {
        $error = 'Login diblokir sementara karena salah ' . LOGIN_MAX_ATTEMPTS . ' kali. Coba lagi dalam ' . max(1, (int)ceil($sisa / 60)) . ' menit.';
    } elseif ($email === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } else {
        $st = $db->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([$email]);
        $user = $st->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] !== 'aktif') {
                $error = 'Akun Anda telah dinonaktifkan oleh admin. Hubungi admin melalui halaman Contact Us.';
            } else {
                $db->prepare('DELETE FROM login_attempts WHERE email = ? OR ip = ?')->execute([$email, $ip]);
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['last_activity'] = time();
                flash('success', 'Selamat datang kembali, ' . $user['nama'] . '.');
                $next = $_SESSION['after_login'] ?? null;
                unset($_SESSION['after_login']);
                if ($next && str_starts_with($next, BASE_URL . '/') && !str_contains($next, '//')) {
                    redirect($next);
                }
                redirect($user['role'] === 'admin' ? 'admin/index.php' : 'user/index.php');
            }
        } else {
            $db->prepare('INSERT INTO login_attempts (email, ip) VALUES (?, ?)')->execute([$email, $ip]);
            $sisaCoba = LOGIN_MAX_ATTEMPTS - ($gagal + 1);
            $error = $sisaCoba > 0
                ? "Email atau password salah. Sisa percobaan: $sisaCoba kali."
                : 'Email atau password salah. Login diblokir sementara selama ' . LOGIN_LOCK_MINUTES . ' menit.';
        }
    }
}

$pageTitle = 'Masuk';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-wrap batik-motif">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-8 col-lg-5">
        <div class="auth-card">
          <h1 class="h2 mb-1">Masuk ke akun</h1>
          <p class="text-muted-np mb-4">Belum punya akun? <a href="<?= e(url('register.php')) ?>">Daftar sekarang</a>.</p>
          <?php if ($error): ?>
            <div class="alert alert-danger np-alert" role="alert"><?= e($error) ?></div>
          <?php endif; ?>
          <form method="post" class="js-validate" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3 field">
              <label class="form-label" for="email">Email</label>
              <input class="form-control" id="email" name="email" type="email" value="<?= e($email) ?>" autocomplete="email" placeholder="nama@domain.com" required autofocus>
              <div class="invalid-feedback" data-for="email"></div>
            </div>
            <div class="mb-4 field">
              <label class="form-label" for="password">Password</label>
              <div class="input-group has-validation">
                <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" placeholder="Password akun Anda" data-login required>
                <button class="btn btn-toggle-pass" type="button" data-toggle-pass="#password" aria-label="Tampilkan password"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                <div class="invalid-feedback" data-for="password"></div>
              </div>
            </div>
            <button class="btn btn-accent btn-lg w-100" type="submit">Masuk</button>
          </form>
          <p class="small text-muted-np mt-4 mb-0">Demi keamanan, login diblokir sementara setelah <?= LOGIN_MAX_ATTEMPTS ?> kali salah, dan sesi berakhir otomatis setelah 30 menit tanpa aktivitas.</p>
        </div>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
