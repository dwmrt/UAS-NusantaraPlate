<?php
require __DIR__ . '/../includes/init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'hapus') {
    csrf_check();
    $db->prepare('DELETE FROM messages WHERE id = ?')->execute([(int)$_POST['id']]);
    flash('success', 'Pesan dihapus.');
    redirect('admin/pesan.php');
}

$rows = $db->query('SELECT * FROM messages ORDER BY created_at DESC')->fetchAll();

$pageTitle = 'Pesan Masuk';
$activeMenu = 'a-pesan';
$useDataTables = true;
require ROOT_PATH . '/includes/panel_header.php';
?>
<section class="np-card">
  <div class="card-head"><h2><?= count($rows) ?> pesan dari Contact Us</h2></div>
  <?php if ($rows): ?>
    <div class="table-responsive">
      <table class="table table-np js-datatable">
        <thead><tr><th>Tanggal</th><th>Pengirim</th><th>Pesan</th><th data-sort="false" class="text-end">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $m): ?>
          <tr>
            <td data-order="<?= e($m['created_at']) ?>" class="text-nowrap"><?= tanggal($m['created_at'], true) ?></td>
            <td><?= e($m['nama']) ?><br><a class="small" href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a></td>
            <td style="min-width:260px;max-width:520px"><?= nl2br(e($m['pesan'])) ?></td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-np btn-tap" href="mailto:<?= e($m['email']) ?>?subject=<?= rawurlencode('Balasan dari Nusantara Plate') ?>" aria-label="Balas lewat email ke <?= e($m['nama']) ?>"><i class="fa-solid fa-reply" aria-hidden="true"></i></a>
              <form method="post" class="d-inline js-confirm" data-title="Hapus pesan ini?" data-message="Pesan dari <?= e($m['nama']) ?> akan dihapus permanen.">
                <?= csrf_field() ?><input type="hidden" name="action" value="hapus"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                <button class="btn btn-sm btn-outline-np btn-tap text-danger" type="submit" aria-label="Hapus pesan dari <?= e($m['nama']) ?>"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="empty-state"><i class="fa-solid fa-inbox" aria-hidden="true"></i><p class="mb-0">Belum ada pesan masuk dari halaman Contact Us.</p></div>
  <?php endif; ?>
</section>
<?php require ROOT_PATH . '/includes/panel_footer.php'; ?>
