<?php
require __DIR__ . '/../includes/init.php';
$me = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'hapus') {
    csrf_check();
    $db->prepare('DELETE FROM favorites WHERE article_id = ? AND user_id = ?')->execute([(int)$_POST['id'], $me['id']]);
    flash('info', 'Resep dihapus dari daftar favorit.');
    redirect('user/favorit.php');
}

$st = $db->prepare("SELECT " . ARTICLE_CARD_SELECT . " FROM favorites f JOIN articles a ON a.id = f.article_id JOIN users u ON u.id = a.user_id
                    WHERE f.user_id = ? AND a.status = 'publish' ORDER BY f.created_at DESC");
$st->execute([$me['id']]);
$rows = $st->fetchAll();

$pageTitle = 'Resep Favorit';
$activeMenu = 'favorit';
require ROOT_PATH . '/includes/panel_header.php';
?>
<?php if ($rows): ?>
  <div class="row g-4">
    <?php foreach ($rows as $a): ?>
      <div class="col-md-6 col-xxl-4">
        <?= recipe_card($a, 'h2') ?>
        <form method="post" class="mt-2">
          <?= csrf_field() ?><input type="hidden" name="action" value="hapus"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
          <button class="btn btn-sm btn-link text-danger p-0" type="submit">Hapus dari favorit</button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
<?php else: ?>
  <?= empty_state('fa-bookmark', 'Belum ada resep favorit.', 'Tekan tombol "Simpan ke Favorit" di halaman resep untuk menyimpannya di sini.',
      '<a class="btn btn-accent" href="' . e(url('artikel.php')) . '">Cari Resep</a>') ?>
<?php endif; ?>
<?php require ROOT_PATH . '/includes/panel_footer.php'; ?>
