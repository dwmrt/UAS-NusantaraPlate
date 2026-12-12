<?php
require __DIR__ . '/../includes/init.php';
$me = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'hapus') {
    csrf_check();
    // user_id ikut dicek: mengganti id tidak bisa menghapus artikel milik orang lain
    $st = $db->prepare('SELECT gambar, judul FROM articles WHERE id = ? AND user_id = ?');
    $st->execute([(int)$_POST['id'], $me['id']]);
    if ($row = $st->fetch()) {
        $db->prepare('DELETE FROM articles WHERE id = ? AND user_id = ?')->execute([(int)$_POST['id'], $me['id']]);
        delete_upload($row['gambar'], 'artikel');
        flash('success', 'Artikel "' . $row['judul'] . '" berhasil dihapus.');
    } else {
        flash('danger', 'Artikel tidak ditemukan atau bukan milik Anda.');
    }
    redirect('user/artikel.php');
}

$st = $db->prepare('SELECT a.*, (SELECT COUNT(*) FROM comments c WHERE c.article_id = a.id) komentar
                    FROM articles a WHERE a.user_id = ? ORDER BY a.created_at DESC');
$st->execute([$me['id']]);
$rows = $st->fetchAll();

$pageTitle = 'Resep Saya';
$activeMenu = 'artikel';
$useDataTables = true;
require ROOT_PATH . '/includes/panel_header.php';
?>
<section class="np-card">
  <div class="card-head">
    <h2><?= count($rows) ?> resep</h2>
    <a class="btn btn-accent" href="<?= e(url('user/artikel_form.php')) ?>"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Tulis Resep Baru</a>
  </div>
  <?php if ($rows): ?>
    <div class="table-responsive">
      <table class="table table-np js-datatable">
        <thead><tr><th data-sort="false">Foto</th><th>Judul</th><th>Daerah</th><th>Jenis</th><th>Status</th><th>Dibaca</th><th>Tanggal</th><th data-sort="false" class="text-end">Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><img class="table-thumb" src="<?= e(img_src($r['gambar'], 'artikel', $r['judul'])) ?>" alt="" width="56" height="44" loading="lazy"></td>
              <td><a href="<?= e(url('artikel_detail.php?id=' . $r['id'])) ?>"><?= e($r['judul']) ?></a><br><small class="text-muted-np"><?= (int)$r['komentar'] ?> komentar</small></td>
              <td><?= e($r['daerah']) ?></td>
              <td><?= e($r['kategori']) ?></td>
              <td><?= status_badge($r['status']) ?></td>
              <td><?= (int)$r['views'] ?></td>
              <td data-order="<?= e($r['created_at']) ?>"><?= tanggal($r['created_at']) ?></td>
              <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-np btn-tap" href="<?= e(url('user/artikel_form.php?id=' . $r['id'])) ?>" aria-label="Edit <?= e($r['judul']) ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                <form method="post" class="d-inline js-confirm" data-title="Hapus resep ini?" data-message="Resep &quot;<?= e($r['judul']) ?>&quot; beserta komentarnya akan dihapus permanen.">
                  <?= csrf_field() ?><input type="hidden" name="action" value="hapus"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <button class="btn btn-sm btn-outline-np btn-tap text-danger" type="submit" aria-label="Hapus <?= e($r['judul']) ?>"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="empty-state"><i class="fa-solid fa-book-open" aria-hidden="true"></i><p class="mb-3">Belum ada resep. Tulis resep keluarga Anda lengkap dengan cerita asal-usulnya.</p>
      <a class="btn btn-accent" href="<?= e(url('user/artikel_form.php')) ?>">Tulis Resep Pertama</a></div>
  <?php endif; ?>
</section>
<?php require ROOT_PATH . '/includes/panel_footer.php'; ?>
