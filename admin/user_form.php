<?php
require __DIR__ . '/../includes/init.php';
$me = require_admin();

$id = (int)($_GET['id'] ?? 0);
$u = null;
if ($id) {
    $st = $db->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([$id]);
    $u = $st->fetch();
    if (!$u) {
        flash('danger', 'User tidak ditemukan.');
        redirect('admin/users.php');
    }
}
$self = $u && $u['id'] == $me['id'];

$keys = ['nama', 'username', 'alamat', 'telp', 'email', 'role', 'status'];
$d = $u ? array_intersect_key($u, array_flip($keys)) : array_fill_keys($keys, '') + [];
if (!$u) { $d['role'] = 'user'; $d['status'] = 'aktif'; }
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($keys as $k) $d[$k] = post($k);
    $d['password'] = (string)($_POST['password'] ?? '');
    $d['password2'] = (string)($_POST['password2'] ?? '');
    // Password wajib saat tambah; saat edit hanya divalidasi bila diisi
    $errors = validate_user($d, !$u || $d['password'] !== '' || $d['password2'] !== '', $id);
    if (!in_array($d['role'], ['user', 'admin'], true)) $errors['role'] = 'Role tidak valid.';
    if (!in_array($d['status'], ['aktif', 'nonaktif'], true)) $errors['status'] = 'Status tidak valid.';
    if ($self && ($d['role'] !== 'admin' || $d['status'] !== 'aktif')) {
        $errors['role'] = 'Anda tidak bisa menurunkan role atau menonaktifkan akun sendiri.';
    }
    $up = check_upload('foto');
    if ($up['error']) $errors['foto'] = $up['error'];

    if (!$errors) {
        $foto = $u['foto'] ?? null;
        if ($up['present'] && ($baru = store_upload('foto', 'profil', $up['ext']))) {
            delete_upload($foto, 'profil');
            $foto = $baru;
        }
        $vals = [$d['nama'], $d['username'], $d['alamat'], $d['telp'], $d['email'], $d['role'], $d['status'], $foto];
        if ($u) {
            $db->prepare('UPDATE users SET nama=?, username=?, alamat=?, telp=?, email=?, role=?, status=?, foto=? WHERE id=?')->execute([...$vals, $id]);
            if ($d['password'] !== '') {
                $db->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($d['password'], PASSWORD_DEFAULT), $id]);
            }
            flash('success', 'Data user ' . $d['nama'] . ' berhasil diperbarui.');
        } else {
            $db->prepare('INSERT INTO users (nama, username, alamat, telp, email, role, status, foto, password) VALUES (?,?,?,?,?,?,?,?,?)')
               ->execute([...$vals, password_hash($d['password'], PASSWORD_DEFAULT)]);
            flash('success', 'User ' . $d['nama'] . ' berhasil ditambahkan.');
        }
        redirect('admin/users.php');
    }
}

$pageTitle = $u ? 'Edit User' : 'Tambah User';
$activeMenu = 'a-users';
require ROOT_PATH . '/includes/panel_header.php';
?>
<nav aria-label="breadcrumb"><ol class="breadcrumb small">
  <li class="breadcrumb-item"><a href="<?= e(url('admin/users.php')) ?>">Kelola User</a></li>
  <li class="breadcrumb-item active" aria-current="page"><?= e($pageTitle) ?></li>
</ol></nav>
<?php if ($errors): ?>
  <div class="alert alert-danger np-alert" role="alert">Data belum tersimpan. Periksa isian yang ditandai merah.</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="np-card card-pad js-validate" novalidate style="max-width:640px">
  <?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-12 field">
      <label class="form-label" for="nama">Nama lengkap</label>
      <input class="form-control<?= invalid($errors, 'nama') ?>" id="nama" name="nama" value="<?= e($d['nama']) ?>" maxlength="100" placeholder="Nama lengkap sesuai identitas" required>
      <?= field_error($errors, 'nama') ?>
    </div>
    <div class="col-12 field">
      <label class="form-label" for="username">Username</label>
      <input class="form-control<?= invalid($errors, 'username') ?>" id="username" name="username" value="<?= e($d['username']) ?>" maxlength="20" placeholder="contoh_username" data-check-unique data-except="<?= $id ?>" required>
      <?= field_error($errors, 'username') ?>
    </div>
    <div class="col-12 field">
      <label class="form-label" for="email">Email</label>
      <input class="form-control<?= invalid($errors, 'email') ?>" id="email" name="email" type="email" value="<?= e($d['email']) ?>" placeholder="nama@domain.com" data-check-unique data-except="<?= $id ?>" required>
      <?= field_error($errors, 'email') ?>
    </div>
    <div class="col-12 field">
      <label class="form-label" for="telp">Telepon</label>
      <input class="form-control<?= invalid($errors, 'telp') ?>" id="telp" name="telp" value="<?= e($d['telp']) ?>" inputmode="tel" placeholder="081234567890" required>
      <?= field_error($errors, 'telp') ?>
    </div>
    <div class="col-12 field">
      <label class="form-label" for="alamat">Domisili</label>
      <input class="form-control<?= invalid($errors, 'alamat') ?>" id="alamat" name="alamat" value="<?= e($d['alamat']) ?>" autocomplete="address-level2" placeholder="Contoh: Kota Kediri, Jawa Timur" required>
      <?= field_error($errors, 'alamat') ?>
    </div>
    <div class="col-12 field">
      <label class="form-label" for="role">Role</label>
      <select class="form-select<?= invalid($errors, 'role') ?>" id="role" name="role"><?= options(['user' => 'User (kontributor)', 'admin' => 'Admin'], $d['role'], 'Pilih role', true) ?></select>
      <?= field_error($errors, 'role') ?>
    </div>
    <div class="col-12 field">
      <label class="form-label" for="status">Status akun</label>
      <select class="form-select<?= invalid($errors, 'status') ?>" id="status" name="status"><?= options(['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif (tidak bisa login)'], $d['status'], 'Pilih status', true) ?></select>
      <?= field_error($errors, 'status') ?>
    </div>
    <div class="col-12 field">
      <label class="form-label" for="password"><?= $u ? 'Password baru' : 'Password' ?></label>
      <input class="form-control<?= invalid($errors, 'password') ?>" id="password" name="password" type="password" autocomplete="new-password" placeholder="<?= $u ? 'Kosongkan jika tidak diganti' : 'Minimal 8 karakter' ?>"<?= $u ? ' data-optional' : ' required' ?>>
      <?= field_error($errors, 'password') ?>
    </div>
    <div class="col-12 field">
      <label class="form-label" for="password2">Ulangi password</label>
      <input class="form-control<?= invalid($errors, 'password2') ?>" id="password2" name="password2" type="password" autocomplete="new-password" placeholder="Ulangi password yang sama">
      <?= field_error($errors, 'password2') ?>
    </div>
    <div class="col-12 field">
      <label class="form-label" for="foto">Foto profil <span class="fw-normal text-muted-np">(opsional)</span></label>
      <div class="d-flex gap-3 align-items-center">
        <img id="fotoPreview" class="photo-preview" src="<?= e(avatar_src($u['foto'] ?? null, $d['nama'] ?: 'N P')) ?>" alt="Pratinjau foto" width="96" height="96">
        <div class="flex-fill">
          <input class="form-control<?= invalid($errors, 'foto') ?>" id="foto" name="foto" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-preview="#fotoPreview">
          <?= field_error($errors, 'foto') ?>
        </div>
      </div>
    </div>
    <div class="col-12 d-flex gap-2">
      <button class="btn btn-accent" type="submit"><?= $u ? 'Simpan Perubahan' : 'Tambah User' ?></button>
      <a class="btn btn-outline-np" href="<?= e(url('admin/users.php')) ?>">Batal</a>
    </div>
  </div>
</form>
<?php require ROOT_PATH . '/includes/panel_footer.php'; ?>
