<?php
require __DIR__ . '/includes/init.php';

$q        = trim((string)($_GET['q'] ?? ''));
$daerah   = in_array($_GET['daerah'] ?? '', DAERAH_LIST, true) ? $_GET['daerah'] : '';
$kategori = in_array($_GET['kategori'] ?? '', KATEGORI_LIST, true) ? $_GET['kategori'] : '';
$urut     = ($_GET['urut'] ?? '') === 'populer' ? 'populer' : 'terbaru';

$where = ["a.status = 'publish'"];
$params = [];
if ($q !== '') {
    $where[] = '(a.judul LIKE ? OR a.ringkasan LIKE ? OR a.asal_usul LIKE ? OR a.bahan LIKE ? OR a.daerah LIKE ?)';
    array_push($params, ...array_fill(0, 5, "%$q%"));
}
if ($daerah !== '')   { $where[] = 'a.daerah = ?';   $params[] = $daerah; }
if ($kategori !== '') { $where[] = 'a.kategori = ?'; $params[] = $kategori; }
$whereSql = implode(' AND ', $where);

$st = $db->prepare("SELECT COUNT(*) FROM articles a WHERE $whereSql");
$st->execute($params);
$total = (int)$st->fetchColumn();
[$page, $pages, $offset] = paginate($total, 9);

$order = $urut === 'populer' ? 'a.views DESC' : 'a.created_at DESC';
$st = $db->prepare("SELECT " . ARTICLE_CARD_SELECT . " FROM articles a JOIN users u ON u.id = a.user_id
                    WHERE $whereSql ORDER BY $order, a.id DESC LIMIT 9 OFFSET $offset");
$st->execute($params);
$rows = $st->fetchAll();

$pageTitle = $urut === 'populer' ? 'Resep Terpopuler' : 'Resep Nusantara';
$activeNav = 'artikel';
require __DIR__ . '/includes/header.php';
?>
<header class="page-head batik-motif">
  <div class="container">
    <h1><?= $urut === 'populer' ? 'Resep terpopuler' : 'Resep Nusantara' ?></h1>
    <p>Cari berdasarkan nama hidangan, bahan, atau saring menurut daerah dan jenis makanan.</p>
  </div>
</header>

<div class="container">
  <form class="filter-bar row g-2 align-items-end" method="get" role="search">
    <div class="col-12 col-lg-4">
      <label class="form-label" for="fq">Kata kunci</label>
      <input class="form-control" id="fq" type="search" name="q" value="<?= e($q) ?>" placeholder="Misal: kluwek, soto, santan">
    </div>
    <div class="col-6 col-lg-3">
      <label class="form-label" for="fd">Daerah</label>
      <select class="form-select" id="fd" name="daerah"><?= options(DAERAH_LIST, $daerah, 'Semua daerah') ?></select>
    </div>
    <div class="col-6 col-lg-2">
      <label class="form-label" for="fk">Jenis</label>
      <select class="form-select" id="fk" name="kategori"><?= options(KATEGORI_LIST, $kategori, 'Semua jenis') ?></select>
    </div>
    <div class="col-6 col-lg-1">
      <label class="form-label" for="fu">Urutan</label>
      <select class="form-select" id="fu" name="urut">
        <option value="terbaru">Terbaru</option>
        <option value="populer"<?= $urut === 'populer' ? ' selected' : '' ?>>Populer</option>
      </select>
    </div>
    <div class="col-6 col-lg-2 d-flex gap-2">
      <button class="btn btn-accent flex-fill" type="submit">Terapkan</button>
      <?php if ($q || $daerah || $kategori || $urut !== 'terbaru'): ?>
        <a class="btn btn-outline-np" href="<?= e(url('artikel.php')) ?>" aria-label="Hapus filter"><i class="fa-solid fa-xmark" aria-hidden="true"></i></a>
      <?php endif; ?>
    </div>
  </form>

  <p class="text-muted-np mb-3" aria-live="polite"><?= $total ?> resep ditemukan<?= $q !== '' ? ' untuk "' . e($q) . '"' : '' ?>.</p>

  <?php if ($rows): ?>
    <div class="row g-4 mb-4">
      <?php foreach ($rows as $a): ?>
        <div class="col-12 col-md-6 col-lg-4"><?= recipe_card($a, 'h2') ?></div>
      <?php endforeach; ?>
    </div>
    <?= pagination_links($page, $pages) ?>
  <?php else: ?>
    <?= empty_state('fa-bowl-food', 'Tidak ada resep yang cocok.', 'Coba kata kunci lain atau hapus filter daerah dan jenis.',
        '<a class="btn btn-outline-np" href="' . e(url('artikel.php')) . '">Tampilkan semua resep</a>') ?>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
