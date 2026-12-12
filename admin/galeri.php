<?php
require __DIR__ . '/../includes/init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'hapus') {
    csrf_check();
    $st = $db->prepare('SELECT nama_makanan, file_foto FROM gallery WHERE id = ?');
    $st->execute([(int)$_POST['id']]);
    if ($row = $st->fetch()) {
        $db->prepare('DELETE FROM gallery WHERE id = ?')->execute([(int)$_POST['id']]);
        delete_upload($row['file_foto'], 'galeri');
        flash('success', 'Foto "' . $row['nama_makanan'] . '" dihapus.');
    } else {
        flash('danger', 'Foto tidak ditemukan.');
    }
    redirect('admin/galeri.php');
}

$rows = $db->query('SELECT g.*, u.nama pengunggah FROM gallery g JOIN users u ON u.id = g.user_id ORDER BY g.created_at DESC')->fetchAll();

$pageTitle = 'Kelola Galeri';
$activeMenu = 'a-galeri';
$useDataTables = true;
require ROOT_PATH . '/includes/panel_header.php';
?>
<section class="np-card">
  <div class="card-head">
    <h2><?= count($rows) ?> foto</h2>
    <a class="btn btn-accent btn-sm btn-tap" href="<?= e(url('admin/galeri_form.php')) ?>"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Tambah Foto</a>
  </div>
  <div class="table-responsive">
    <table class="table table-np js-datatable">
      <thead><tr><th data-sort="false">Foto</th><th>Nama makanan</th><th>Daerah</th><th>Jenis</th><th>Pengunggah</th><th>Tanggal</th><th data-sort="false" class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $g): ?>
        <tr>
          <td><img class="table-thumb" src="<?= e(img_src($g['file_foto'], 'galeri', $g['nama_makanan'])) ?>" alt="" width="56" height="44" loading="lazy"></td>
          <td><?= e($g['nama_makanan']) ?><br><small class="text-muted-np"><?= e(excerpt($g['deskripsi'], 60)) ?></small></td>
          <td><?= e($g['daerah']) ?></td>
          <td><?= e($g['kategori']) ?></td>
          <td><?= e($g['pengunggah']) ?></td>
          <td data-order="<?= e($g['created_at']) ?>" class="text-nowrap"><?= tanggal($g['created_at']) ?></td>
          <td class="text-end text-nowrap">
            <a class="btn btn-sm btn-outline-np btn-tap" href="<?= e(url('admin/galeri_form.php?id=' . $g['id'])) ?>" aria-label="Edit <?= e($g['nama_makanan']) ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
            <form method="post" class="d-inline js-confirm" data-title="Hapus foto ini?" data-message="Foto &quot;<?= e($g['nama_makanan']) ?>&quot; dari <?= e($g['pengunggah']) ?> akan dihapus permanen.">
              <?= csrf_field() ?><input type="hidden" name="action" value="hapus"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
              <button class="btn btn-sm btn-outline-np btn-tap text-danger" type="submit" aria-label="Hapus <?= e($g['nama_makanan']) ?>"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php require ROOT_PATH . '/includes/panel_footer.php'; ?>
