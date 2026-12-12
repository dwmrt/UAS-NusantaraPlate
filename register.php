<?php
require __DIR__ . '/includes/init.php';
if (is_logged_in()) redirect('user/index.php');

$errors = [];
$d = array_fill_keys(['nama', 'username', 'alamat', 'telp', 'email'], '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (array_keys($d) as $k) $d[$k] = post($k);
    $d['password'] = (string)($_POST['password'] ?? '');
    $d['password2'] = (string)($_POST['password2'] ?? '');

    $errors = validate_user($d, true);
    if (!captcha_valid($_POST['captcha'] ?? '')) $errors['captcha'] = 'Kode keamanan salah. Ketik kode baru yang tampil di atas.';
    $up = check_upload('foto');
    if ($up['error']) $errors['foto'] = $up['error'];
    if (empty($_POST['setuju'])) $errors['setuju'] = 'Anda harus menyetujui aturan keaslian konten.';

    if (!$errors) {
        $foto = $up['present'] ? store_upload('foto', 'profil', $up['ext']) : null;
        // Register selalu menghasilkan role 'user'
        $db->prepare("INSERT INTO users (nama, username, alamat, telp, email, password, foto, role, status) VALUES (?,?,?,?,?,?,?, 'user', 'aktif')")
           ->execute([$d['nama'], $d['username'], $d['alamat'], $d['telp'], $d['email'], password_hash($d['password'], PASSWORD_DEFAULT), $foto]);
        flash('success', 'Pendaftaran berhasil. Silakan login dengan email dan password Anda.');
        redirect('login.php');
    }
}
captcha_new(); // kode untuk gambar captcha di form

$pageTitle = 'Daftar Akun';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-wrap batik-motif">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-7 col-xl-6">
        <div class="auth-card">
          <h1 class="h2 mb-1">Daftar jadi kontributor</h1>
          <p class="text-muted-np mb-2">Sudah punya akun? <a href="<?= e(url('login.php')) ?>">Masuk di sini</a>.</p>
          <p class="form-legend-wajib mb-4">Isian bertanda <span aria-hidden="true">*</span> wajib diisi.</p>

          <?php if ($errors): ?>
            <div class="alert alert-danger np-alert" role="alert">Pendaftaran belum berhasil. Periksa <?= count($errors) ?> isian yang ditandai merah di bawah.</div>
          <?php endif; ?>

          <form method="post" enctype="multipart/form-data" class="js-validate" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
              <div class="col-12"><h2 class="form-section-title first">Data diri</h2></div>
              <div class="col-12 field">
                <label class="form-label" for="nama">Nama lengkap</label>
                <input class="form-control<?= invalid($errors, 'nama') ?>" id="nama" name="nama" value="<?= e($d['nama']) ?>" autocomplete="name" maxlength="100" placeholder="Nama lengkap sesuai identitas" required>
                <?= field_error($errors, 'nama') ?>
              </div>
              <div class="col-12 field">
                <label class="form-label" for="username">Username</label>
                <input class="form-control<?= invalid($errors, 'username') ?>" id="username" name="username" value="<?= e($d['username']) ?>" maxlength="20" autocomplete="username" placeholder="contoh_username" data-check-unique required>
                <?= field_error($errors, 'username') ?>
              </div>
              <div class="col-12 field">
                <label class="form-label" for="alamat">Alamat</label>
                <input class="form-control<?= invalid($errors, 'alamat') ?>" id="alamat" name="alamat" value="<?= e($d['alamat']) ?>" autocomplete="street-address" placeholder="Contoh: Jl. Melati No. 5, Kota Kediri" required>
                <?= field_error($errors, 'alamat') ?>
              </div>
              <div class="col-12 field">
                <label class="form-label" for="telp">Nomor telepon</label>
                <input class="form-control<?= invalid($errors, 'telp') ?>" id="telp" name="telp" value="<?= e($d['telp']) ?>" inputmode="tel" autocomplete="tel" placeholder="081234567890" required>
                <?= field_error($errors, 'telp') ?>
              </div>
              <div class="col-12 field">
                <label class="form-label" for="email">Alamat email</label>
                <input class="form-control<?= invalid($errors, 'email') ?>" id="email" name="email" type="email" value="<?= e($d['email']) ?>" autocomplete="email" placeholder="nama@domain.com" data-check-unique required>
                <?= field_error($errors, 'email') ?>
              </div>
              <div class="col-12"><h2 class="form-section-title">Keamanan akun</h2></div>
              <div class="col-12 field">
                <label class="form-label" for="password">Password</label>
                <div class="input-group has-validation">
                  <input class="form-control<?= invalid($errors, 'password') ?>" id="password" name="password" type="password" autocomplete="new-password" placeholder="Minimal 8 karakter" required>
                  <button class="btn btn-toggle-pass" type="button" data-toggle-pass="#password" aria-label="Tampilkan password"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                  <?= field_error($errors, 'password') ?>
                </div>
              </div>
              <div class="col-12 field">
                <label class="form-label" for="password2">Konfirmasi password</label>
                <div class="input-group has-validation">
                  <input class="form-control<?= invalid($errors, 'password2') ?>" id="password2" name="password2" type="password" autocomplete="new-password" placeholder="Ulangi password yang sama" required>
                  <button class="btn btn-toggle-pass" type="button" data-toggle-pass="#password2" aria-label="Tampilkan password"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                  <?= field_error($errors, 'password2') ?>
                </div>
              </div>
              <div class="col-12"><h2 class="form-section-title">Foto &amp; verifikasi</h2></div>
              <div class="col-12 field">
                <label class="form-label" for="foto">Foto profil <span class="fw-normal text-muted-np">(opsional)</span></label>
                <div class="d-flex gap-3 align-items-center">
                  <img id="fotoPreview" class="photo-preview" src="<?= e(avatar_src(null, $d['nama'] ?: 'N P')) ?>" alt="Pratinjau foto profil" width="96" height="96">
                  <div class="flex-fill">
                    <input class="form-control<?= invalid($errors, 'foto') ?>" id="foto" name="foto" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-preview="#fotoPreview">
                    <?= field_error($errors, 'foto') ?>
                  </div>
                </div>
              </div>
              <div class="col-12 field">
                <?= captcha_field($errors) ?>
              </div>
              <div class="col-12 field">
                <div class="form-check">
                  <input class="form-check-input<?= invalid($errors, 'setuju') ?>" type="checkbox" id="setuju" name="setuju" value="1"<?= !empty($_POST['setuju']) ? ' checked' : '' ?>>
                  <label class="form-check-label" for="setuju">Saya akan menulis resep dengan kata-kata sendiri, mencantumkan narasumber, dan hanya memakai foto sendiri atau foto bebas pakai.</label>
                  <?= field_error($errors, 'setuju') ?>
                </div>
              </div>
              <div class="col-12">
                <button class="btn btn-accent btn-lg w-100" type="submit">Buat Akun Kontributor</button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
