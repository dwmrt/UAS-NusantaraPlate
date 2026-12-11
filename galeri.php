<?php
require __DIR__ . '/includes/init.php';

$q        = trim((string)($_GET['q'] ?? ''));
$daerah   = in_array($_GET['daerah'] ?? '', DAERAH_LIST, true) ? $_GET['daerah'] : '';
$kategori = in_array($_GET['kategori'] ?? '', KATEGORI_LIST, true) ? $_GET['kategori'] : '';

$where = ['1=1'];
$params = [];
if ($q !== '')        { $where[] = '(g.nama_makanan LIKE ? OR g.deskripsi LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($daerah !== '')   { $where[] = 'g.daerah = ?';   $params[] = $daerah; }
if ($kategori !== '') { $where[] = 'g.kategori = ?'; $params[] = $kategori; }
$whereSql = implode(' AND ', $where);

$st = $db->prepare("SELECT COUNT(*) FROM gallery g WHERE $whereSql");
$st->execute($params);
$total = (int)$st->fetchColumn();
[$page, $pages, $offset] = paginate($total, 9);

$st = $db->prepare("SELECT g.*, u.nama AS pengunggah FROM gallery g JOIN users u ON u.id = g.user_id
                    WHERE $whereSql ORDER BY g.created_at DESC, g.id DESC LIMIT 9 OFFSET $offset");
$st->execute($params);
$rows = $st->fetchAll();

$pageTitle = 'Galeri Makanan';
$activeNav = 'galeri';
require __DIR__ . '/includes/header.php';
?>
<header class="page-head batik-motif">
  <div class="container">
    <h1>Galeri makanan khas daerah</h1>
    <p>Foto hidangan tradisional kiriman anggota. Klik foto untuk melihat ukuran besar beserta ceritanya.</p>
  </div>
</header>

<div class="container">
  <form class="filter-bar row g-2 align-items-end" method="get" role="search">
    <div class="col-12 col-lg-4">
      <label class="form-label" for="gq">Nama makanan</label>
      <input class="form-control" id="gq" type="search" name="q" value="<?= e($q) ?>" placeholder="Misal: papeda">
    </div>
    <div class="col-6 col-lg-3">
      <label class="form-label" for="gd">Daerah</label>
      <select class="form-select" id="gd" name="daerah"><?= options(DAERAH_LIST, $daerah, 'Semua daerah') ?></select>
    </div>
    <div class="col-6 col-lg-3">
      <label class="form-label" for="gk">Jenis</label>
      <select class="form-select" id="gk" name="kategori"><?= options(KATEGORI_LIST, $kategori, 'Semua jenis') ?></select>
    </div>
    <div class="col-12 col-lg-2 d-flex gap-2">
      <button class="btn btn-accent flex-fill" type="submit">Terapkan</button>
      <?php if ($q || $daerah || $kategori): ?>
        <a class="btn btn-outline-np" href="<?= e(url('galeri.php')) ?>" aria-label="Hapus filter"><i class="fa-solid fa-xmark" aria-hidden="true"></i></a>
      <?php endif; ?>
    </div>
  </form>

  <p class="text-muted-np mb-3" aria-live="polite"><?= $total ?> foto ditemukan.</p>

  <?php if ($rows): ?>
    <div class="row g-3 g-lg-4 mb-4">
      <?php foreach ($rows as $g): ?>
        <div class="col-6 col-lg-4"><?= gallery_item($g) ?></div>
      <?php endforeach; ?>
    </div>
    <?= pagination_links($page, $pages) ?>
  <?php else: ?>
    <?= empty_state('fa-images', 'Belum ada foto untuk filter ini.', 'Coba pilih daerah atau jenis makanan lain.',
        '<a class="btn btn-outline-np" href="' . e(url('galeri.php')) . '">Tampilkan semua foto</a>') ?>
  <?php endif; ?>
</div>
<?= lightbox_modal() ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
