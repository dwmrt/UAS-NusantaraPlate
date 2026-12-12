<?php
/**
 * Form tambah/edit foto galeri. Dipakai oleh user/galeri_form.php dan admin/galeri_form.php.
 */
$me = $ADMIN_SCOPE ? require_admin() : require_login();
$listUrl = $ADMIN_SCOPE ? 'admin/galeri.php' : 'user/galeri.php';

$id = (int)($_GET['id'] ?? 0);
$g = null;
if ($id) {
    if ($ADMIN_SCOPE) {
        $st = $db->prepare('SELECT g.*, u.nama AS pengunggah FROM gallery g JOIN users u ON u.id = g.user_id WHERE g.id = ?');
        $st->execute([$id]);
    } else {
        $st = $db->prepare('SELECT g.*, u.nama AS pengunggah FROM gallery g JOIN users u ON u.id = g.user_id WHERE g.id = ? AND g.user_id = ?');
        $st->execute([$id, $me['id']]);
    }
    $g = $st->fetch();
    if (!$g) {
        flash('danger', 'Foto tidak ditemukan atau bukan milik Anda. Perubahan ditolak.');
        redirect($listUrl);
    }
}

$fields = ['nama_makanan', 'daerah', 'kategori', 'deskripsi'];
$d = $g ? array_map('strval', array_intersect_key($g, array_flip($fields))) : array_fill_keys($fields, '');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($fields as $f) $d[$f] = post($f);
    $errors = validate_gallery($d);
    // Foto wajib saat menambah; boleh dikosongkan saat edit (atau bila data demo belum punya foto)
    $up = check_upload('file_foto', !$g);
    if ($up['error']) $errors['file_foto'] = $up['error'];

    if (!$errors) {
        $file = $g['file_foto'] ?? null;
        if ($up['present']) {
            $baru = store_upload('file_foto', 'galeri', $up['ext']);
            if ($baru) {
                delete_upload($file, 'galeri');
                $file = $baru;
            }
        }
        $vals = [$d['nama_makanan'], $d['daerah'], $d['kategori'], $d['deskripsi'], $file];
        if ($g) {
            $sql = 'UPDATE gallery SET nama_makanan=?, daerah=?, kategori=?, deskripsi=?, file_foto=? WHERE id = ?' . ($ADMIN_SCOPE ? '' : ' AND user_id = ?');
            $db->prepare($sql)->execute($ADMIN_SCOPE ? [...$vals, $id] : [...$vals, $id, $me['id']]);
            flash('success', 'Foto "' . $d['nama_makanan'] . '" berhasil diperbarui.');
        } else {
            $db->prepare('INSERT INTO gallery (nama_makanan, daerah, kategori, deskripsi, file_foto, user_id) VALUES (?,?,?,?,?,?)')
               ->execute([...$vals, $me['id']]);
            flash('success', 'Foto "' . $d['nama_makanan'] . '" berhasil ditambahkan ke galeri.');
        }
        redirect($listUrl);
    }
}

$pageTitle = $g ? 'Edit Foto Galeri' : 'Tambah Foto Galeri';
$activeMenu = $ADMIN_SCOPE ? 'a-galeri' : 'galeri';
require ROOT_PATH . '/includes/panel_header.php';
?>
<nav aria-label="breadcrumb"><ol class="breadcrumb small">
  <li class="breadcrumb-item"><a href="<?= e(url($listUrl)) ?>"><?= $ADMIN_SCOPE ? 'Kelola Galeri' : 'Galeri Saya' ?></a></li>
  <li class="breadcrumb-item active" aria-current="page"><?= e($pageTitle) ?></li>
</ol></nav>

<?php if ($errors): ?>
  <div class="alert alert-danger np-alert" role="alert">Foto belum tersimpan. Periksa isian yang ditandai merah.</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="js-validate form-column" novalidate>
  <?= csrf_field() ?>
  <div class="row g-4">
    <div class="col-12">
      <div class="np-card card-pad">
        <div class="row g-3">
          <?php if ($g && $ADMIN_SCOPE): ?>
            <p class="col-12 text-muted-np mb-0">Diunggah oleh <strong class="text-body"><?= e($g['pengunggah']) ?></strong>, <?= tanggal($g['created_at']) ?></p>
          <?php endif; ?>
          <div class="col-12 field">
            <label class="form-label" for="nama_makanan">Nama makanan</label>
            <input class="form-control<?= invalid($errors, 'nama_makanan') ?>" id="nama_makanan" name="nama_makanan" value="<?= e($d['nama_makanan']) ?>" maxlength="100" placeholder="Contoh: Pempek Lenjer" required>
            <?= field_error($errors, 'nama_makanan') ?>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="daerah">Daerah asal</label>
            <select class="form-select<?= invalid($errors, 'daerah') ?>" id="daerah" name="daerah" required><?= options(DAERAH_LIST, $d['daerah']) ?></select>
            <?= field_error($errors, 'daerah') ?>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="kategori">Jenis makanan</label>
            <select class="form-select<?= invalid($errors, 'kategori') ?>" id="kategori" name="kategori" required><?= options(KATEGORI_LIST, $d['kategori']) ?></select>
            <?= field_error($errors, 'kategori') ?>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="deskripsi">Deskripsi</label>
            <textarea class="form-control<?= invalid($errors, 'deskripsi') ?>" id="deskripsi" name="deskripsi" rows="5" placeholder="Ceritakan singkat tentang hidangan di foto" required><?= e($d['deskripsi']) ?></textarea>
            <?= field_error($errors, 'deskripsi') ?>
          </div>
        </div>
      </div>
    </div>
    <div class="col-12">
      <div class="np-card card-pad mb-4 field">
        <label class="form-label" for="file_foto">Foto makanan</label>
        <img id="fotoPreview" class="photo-preview wide mb-3 d-block" src="<?= e(img_src($g['file_foto'] ?? null, 'galeri', $d['nama_makanan'] ?: 'Foto galeri')) ?>" alt="Pratinjau foto" width="320" height="240">
        <input class="form-control<?= invalid($errors, 'file_foto') ?>" id="file_foto" name="file_foto" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-preview="#fotoPreview"<?= $g ? '' : ' required' ?>>
        <?= field_error($errors, 'file_foto') ?>
      </div>
      <div class="d-grid gap-2">
        <button class="btn btn-accent btn-lg" type="submit"><?= $g ? 'Simpan Perubahan' : 'Unggah ke Galeri' ?></button>
        <a class="btn btn-outline-np" href="<?= e(url($listUrl)) ?>">Batal</a>
      </div>
    </div>
  </div>
</form>
<?php require ROOT_PATH . '/includes/panel_footer.php'; ?>
