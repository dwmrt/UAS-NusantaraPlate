<?php
require __DIR__ . '/../includes/init.php';
$me = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'hapus') {
    csrf_check();
    $st = $db->prepare('SELECT file_foto, nama_makanan FROM gallery WHERE id = ? AND user_id = ?');
    $st->execute([(int)$_POST['id'], $me['id']]);
    if ($row = $st->fetch()) {
        $db->prepare('DELETE FROM gallery WHERE id = ? AND user_id = ?')->execute([(int)$_POST['id'], $me['id']]);
        delete_upload($row['file_foto'], 'galeri');
        flash('success', 'Foto "' . $row['nama_makanan'] . '" berhasil dihapus.');
    } else {
        flash('danger', 'Foto tidak ditemukan atau bukan milik Anda.');
    }
    redirect('user/galeri.php');
}

$st = $db->prepare('SELECT * FROM gallery WHERE user_id = ? ORDER BY created_at DESC');
$st->execute([$me['id']]);
$rows = $st->fetchAll();

$pageTitle = 'Galeri Saya';
$activeMenu = 'galeri';
require ROOT_PATH . '/includes/panel_header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <p class="text-muted-np mb-0"><?= count($rows) ?> foto milik Anda</p>
  <a class="btn btn-accent" href="<?= e(url('user/galeri_form.php')) ?>"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Tambah Foto</a>
</div>
<?php if ($rows): ?>
  <div class="row g-3 g-lg-4">
    <?php foreach ($rows as $g): ?>
      <div class="col-sm-6 col-lg-4 col-xxl-3">
        <div class="np-card h-100 overflow-hidden d-flex flex-column">
          <img src="<?= e(img_src($g['file_foto'], 'galeri', $g['nama_makanan'])) ?>" alt="<?= e($g['nama_makanan']) ?>" width="400" height="300" style="aspect-ratio:4/3;object-fit:cover;width:100%;height:auto;display:block" loading="lazy">
          <div class="p-3 d-flex flex-column flex-fill">
            <h2 class="h6 mb-1"><?= e($g['nama_makanan']) ?></h2>
            <small class="text-muted-np mb-2"><?= e($g['daerah']) ?> · <?= e($g['kategori']) ?></small>
            <p class="small mb-3"><?= e(excerpt($g['deskripsi'], 90)) ?></p>
            <div class="d-flex gap-2 mt-auto">
              <a class="btn btn-sm btn-outline-np btn-tap flex-fill" href="<?= e(url('user/galeri_form.php?id=' . $g['id'])) ?>"><i class="fa-solid fa-pen me-1" aria-hidden="true"></i>Edit</a>
              <form method="post" class="flex-fill js-confirm" data-title="Hapus foto ini?" data-message="Foto &quot;<?= e($g['nama_makanan']) ?>&quot; akan dihapus dari galeri.">
                <?= csrf_field() ?><input type="hidden" name="action" value="hapus"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
                <button class="btn btn-sm btn-outline-np btn-tap text-danger w-100" type="submit"><i class="fa-solid fa-trash me-1" aria-hidden="true"></i>Hapus</button>
              </form>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php else: ?>
  <?= empty_state('fa-camera-retro', 'Galeri Anda masih kosong.', 'Unggah foto makanan khas daerah hasil masakan atau jepretan Anda sendiri.',
      '<a class="btn btn-accent" href="' . e(url('user/galeri_form.php')) . '">Unggah Foto Pertama</a>') ?>
<?php endif; ?>
<?php require ROOT_PATH . '/includes/panel_footer.php'; ?>
