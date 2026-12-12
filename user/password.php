<?php
require __DIR__ . '/../includes/init.php';
$me = require_login();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $lama = (string)($_POST['password_lama'] ?? '');
    $p1 = (string)($_POST['password'] ?? '');
    $p2 = (string)($_POST['password2'] ?? '');
    if ($lama === '') $errors['password_lama'] = 'Password lama wajib diisi.';
    elseif (!password_verify($lama, $me['password'])) $errors['password_lama'] = 'Password lama tidak sesuai.';
    $errors += v_password($p1, $p2);
    if (!$errors && password_verify($p1, $me['password'])) $errors['password'] = 'Password baru tidak boleh sama dengan password lama.';

    if (!$errors) {
        $db->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($p1, PASSWORD_DEFAULT), $me['id']]);
        session_regenerate_id(true);
        flash('success', 'Password berhasil diganti.');
        redirect('user/index.php');
    }
}

$pageTitle = 'Ganti Password';
$activeMenu = 'password';
require ROOT_PATH . '/includes/panel_header.php';

$passField = function (string $name, string $label, string $auto, string $placeholder) use ($errors) { ?>
  <div class="mb-3 field">
    <label class="form-label" for="<?= $name ?>"><?= e($label) ?></label>
    <div class="input-group has-validation">
      <input class="form-control<?= invalid($errors, $name) ?>" id="<?= $name ?>" name="<?= $name ?>" type="password" autocomplete="<?= $auto ?>" placeholder="<?= e($placeholder) ?>" required>
      <button class="btn btn-toggle-pass" type="button" data-toggle-pass="#<?= $name ?>" aria-label="Tampilkan password"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
      <?= field_error($errors, $name) ?>
    </div>
  </div>
<?php };
?>
<form method="post" class="np-card card-pad js-validate" novalidate style="max-width:520px">
  <?= csrf_field() ?>
  <?php $passField('password_lama', 'Password lama', 'current-password', 'Password yang dipakai saat ini'); ?>
  <?php $passField('password', 'Password baru', 'new-password', 'Minimal 8 karakter'); ?>
  <?php $passField('password2', 'Konfirmasi password baru', 'new-password', 'Ulangi password baru yang sama'); ?>
  <button class="btn btn-accent" type="submit">Simpan Password Baru</button>
</form>
<?php require ROOT_PATH . '/includes/panel_footer.php'; ?>
