<?php
require __DIR__ . '/../includes/init.php';
$me = require_login();

$d = ['nama' => $me['nama'], 'alamat' => $me['alamat'], 'telp' => $me['telp']];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (array_keys($d) as $k) $d[$k] = post($k);
    if ($m = v_nama($d['nama'])) $errors['nama'] = $m;
    if ($d['alamat'] === '') $errors['alamat'] = 'Domisili wajib diisi.';
    if ($m = v_telp($d['telp'])) $errors['telp'] = $m;
    $up = check_upload('foto');
    if ($up['error']) $errors['foto'] = $up['error'];

    if (!$errors) {
        $foto = $me['foto'];
        if ($up['present'] && ($baru = store_upload('foto', 'profil', $up['ext']))) {
            delete_upload($foto, 'profil');
            $foto = $baru;
        }
        if (!empty($_POST['hapus_foto']) && !$up['present']) {
            delete_upload($foto, 'profil');
            $foto = null;
        }
        $db->prepare('UPDATE users SET nama = ?, alamat = ?, telp = ?, foto = ? WHERE id = ?')
           ->execute([$d['nama'], $d['alamat'], $d['telp'], $foto, $me['id']]);
        flash('success', 'Profil berhasil diperbarui.');
        redirect('user/profil.php');
    }
}

$pageTitle = 'Edit Profil';
$activeMenu = 'profil';
require ROOT_PATH . '/includes/panel_header.php';
?>
<form method="post" enctype="multipart/form-data" class="js-validate form-column" novalidate>
  <?= csrf_field() ?>
  <div class="np-card card-pad">
    <div class="row g-4">
      <div class="col-12 field">
        <span class="form-label d-block">Foto profil</span>
        <?= avatar_picker($me['foto'], $me['nama'], $errors, true) ?>
      </div>
      <div class="col-12">
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label" for="username">Username</label>
            <input class="form-control" id="username" value="<?= e($me['username']) ?>" disabled>
          </div>
          <div class="col-12">
            <label class="form-label" for="emailRo">Email</label>
            <input class="form-control" id="emailRo" value="<?= e($me['email']) ?>" disabled>
          </div>
          <p class="col-12 form-text mt-1">Username dan email tidak dapat diubah sendiri. <a href="<?= e(url('kontak.php')) ?>">Hubungi admin</a> bila perlu.</p>
          <div class="col-12 field">
            <label class="form-label" for="nama">Nama lengkap</label>
            <input class="form-control<?= invalid($errors, 'nama') ?>" id="nama" name="nama" value="<?= e($d['nama']) ?>" maxlength="100" autocomplete="name" placeholder="Nama lengkap sesuai identitas" required>
            <?= field_error($errors, 'nama') ?>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="telp">Nomor telepon</label>
            <input class="form-control<?= invalid($errors, 'telp') ?>" id="telp" name="telp" value="<?= e($d['telp']) ?>" inputmode="tel" autocomplete="tel" placeholder="081234567890" required>
            <?= field_error($errors, 'telp') ?>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="alamat">Domisili</label>
            <input class="form-control<?= invalid($errors, 'alamat') ?>" id="alamat" name="alamat" value="<?= e($d['alamat']) ?>" autocomplete="address-level2" placeholder="Contoh: Kota Kediri, Jawa Timur" required>
            <?= field_error($errors, 'alamat') ?>
          </div>
          <div class="col-12 d-flex flex-wrap gap-2">
            <button class="btn btn-accent" type="submit">Simpan Profil</button>
            <a class="btn btn-outline-np" href="<?= e(url('user/password.php')) ?>">Ganti Password</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</form>
<?php require ROOT_PATH . '/includes/panel_footer.php'; ?>
