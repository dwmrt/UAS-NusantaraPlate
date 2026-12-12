<?php
require __DIR__ . '/../includes/init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $st = $db->prepare('SELECT judul, gambar, status FROM articles WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        flash('danger', 'Artikel tidak ditemukan.');
    } elseif (($_POST['action'] ?? '') === 'hapus') {
        $db->prepare('DELETE FROM articles WHERE id = ?')->execute([$id]);
        delete_upload($row['gambar'], 'artikel');
        flash('success', 'Artikel "' . $row['judul'] . '" dihapus.');
    } elseif (($_POST['action'] ?? '') === 'status') {
        $baru = $row['status'] === 'publish' ? 'pending' : 'publish';
        $db->prepare('UPDATE articles SET status = ? WHERE id = ?')->execute([$baru, $id]);
        flash('success', 'Artikel "' . $row['judul'] . '" ' . ($baru === 'publish' ? 'disetujui dan kini tayang.' : 'ditarik ke status menunggu.'));
    }
    redirect('admin/artikel.php' . (isset($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
}

$filter = in_array($_GET['status'] ?? '', ['publish', 'pending'], true) ? $_GET['status'] : '';
$sql = 'SELECT a.*, u.nama penulis FROM articles a JOIN users u ON u.id = a.user_id' . ($filter ? ' WHERE a.status = ?' : '') . ' ORDER BY a.created_at DESC';
$st = $db->prepare($sql);
$st->execute($filter ? [$filter] : []);
$rows = $st->fetchAll();
$pending = (int)$db->query("SELECT COUNT(*) FROM articles WHERE status = 'pending'")->fetchColumn();

$pageTitle = 'Kelola Artikel';
$activeMenu = 'a-artikel';
$useDataTables = true;
require ROOT_PATH . '/includes/panel_header.php';
?>
<?php if (MODERASI_ARTIKEL): ?>
  <p class="text-muted-np">Moderasi aktif: artikel baru dari user berstatus <em>Menunggu</em> sampai Anda setujui.</p>
<?php endif; ?>
<section class="np-card">
  <div class="card-head">
    <div class="btn-group" role="group" aria-label="Saring status">
      <a class="btn btn-sm btn-outline-np btn-tap<?= $filter === '' ? ' active' : '' ?>" href="<?= e(url('admin/artikel.php')) ?>">Semua</a>
      <a class="btn btn-sm btn-outline-np btn-tap<?= $filter === 'publish' ? ' active' : '' ?>" href="<?= e(url('admin/artikel.php?status=publish')) ?>">Tayang</a>
      <a class="btn btn-sm btn-outline-np btn-tap<?= $filter === 'pending' ? ' active' : '' ?>" href="<?= e(url('admin/artikel.php?status=pending')) ?>">Menunggu (<?= $pending ?>)</a>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-outline-np btn-sm btn-tap" href="<?= e(url('admin/export.php?data=articles&format=excel')) ?>"><i class="fa-solid fa-file-excel me-1" aria-hidden="true"></i>Excel</a>
      <a class="btn btn-outline-np btn-sm btn-tap" href="<?= e(url('admin/export.php?data=articles&format=pdf')) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-file-pdf me-1" aria-hidden="true"></i>PDF</a>
      <a class="btn btn-accent btn-sm btn-tap" href="<?= e(url('admin/artikel_form.php')) ?>"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Tambah Artikel</a>
    </div>
  </div>
  <div class="table-responsive">
    <table class="table table-np js-datatable">
      <thead><tr><th data-sort="false">Foto</th><th>Judul</th><th>Penulis</th><th>Daerah</th><th>Jenis</th><th>Status</th><th>Dibaca</th><th>Tanggal</th><th data-sort="false" class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><img class="table-thumb" src="<?= e(img_src($r['gambar'], 'artikel', $r['judul'])) ?>" alt="" width="56" height="44" loading="lazy"></td>
          <td><a href="<?= e(url('artikel_detail.php?id=' . $r['id'])) ?>"><?= e($r['judul']) ?></a></td>
          <td><?= e($r['penulis']) ?></td>
          <td><?= e($r['daerah']) ?></td>
          <td><?= e($r['kategori']) ?></td>
          <td><?= status_badge($r['status']) ?></td>
          <td><?= (int)$r['views'] ?></td>
          <td data-order="<?= e($r['created_at']) ?>" class="text-nowrap"><?= tanggal($r['created_at']) ?></td>
          <td class="text-end text-nowrap">
            <form method="post" class="d-inline">
              <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn btn-sm btn-outline-np btn-tap" type="submit" title="<?= $r['status'] === 'publish' ? 'Tarik ke Menunggu' : 'Setujui & tayangkan' ?>" aria-label="<?= $r['status'] === 'publish' ? 'Tarik ke menunggu' : 'Setujui' ?> <?= e($r['judul']) ?>">
                <i class="fa-solid <?= $r['status'] === 'publish' ? 'fa-eye-slash' : 'fa-check' ?>" aria-hidden="true"></i>
              </button>
            </form>
            <a class="btn btn-sm btn-outline-np btn-tap" href="<?= e(url('admin/artikel_form.php?id=' . $r['id'])) ?>" aria-label="Edit <?= e($r['judul']) ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
            <form method="post" class="d-inline js-confirm" data-title="Hapus artikel ini?" data-message="&quot;<?= e($r['judul']) ?>&quot; karya <?= e($r['penulis']) ?> akan dihapus permanen.">
              <?= csrf_field() ?><input type="hidden" name="action" value="hapus"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn btn-sm btn-outline-np btn-tap text-danger" type="submit" aria-label="Hapus <?= e($r['judul']) ?>"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php require ROOT_PATH . '/includes/panel_footer.php'; ?>
