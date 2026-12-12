<?php
require __DIR__ . '/includes/init.php';

$art = $db->query("SELECT daerah, COUNT(*) n, GROUP_CONCAT(judul ORDER BY views DESC SEPARATOR '||') judul
                   FROM articles WHERE status = 'publish' GROUP BY daerah")->fetchAll(PDO::FETCH_UNIQUE);
$gal = $db->query("SELECT daerah, COUNT(*) n FROM gallery GROUP BY daerah")->fetchAll(PDO::FETCH_KEY_PAIR);
$max = max([1, ...array_map(fn($r) => (int)$r['n'], $art)]);

$pageTitle = 'Peta Rasa Daerah';
$activeNav = 'daerah';
require __DIR__ . '/includes/header.php';
?>
<header class="page-head batik-motif">
  <div class="container">
    <h1>Peta rasa per daerah</h1>
    <p>Persebaran resep dan foto kuliner yang sudah terdokumentasi di setiap daerah. Daerah dengan bilah pendek masih menunggu kontribusi Anda.</p>
  </div>
</header>

<div class="container">
  <div class="row g-3 g-lg-4">
    <?php foreach (DAERAH_LIST as $d):
        $n = (int)($art[$d]['n'] ?? 0);
        $g = (int)($gal[$d] ?? 0);
        $contoh = $n ? array_slice(explode('||', $art[$d]['judul']), 0, 3) : []; ?>
      <div class="col-12 col-md-6 col-lg-4">
        <section class="region-card d-flex flex-column">
          <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
            <h2 class="h5 mb-0"><?= e($d) ?></h2>
            <small class="text-muted-np text-end"><?= $n ?> resep · <?= $g ?> foto</small>
          </div>
          <div class="region-bar mb-3" role="img" aria-label="<?= $n ?> resep"><span style="width: <?= round($n / $max * 100) ?>%"></span></div>
          <?php if ($contoh): ?>
            <ul class="small ps-3 mb-3">
              <?php foreach ($contoh as $j): ?><li><?= e($j) ?></li><?php endforeach; ?>
            </ul>
          <?php else: ?>
            <p class="small text-muted-np mb-3">Belum ada resep dari daerah ini.</p>
          <?php endif; ?>
          <div class="d-flex gap-2 mt-auto">
            <a class="btn btn-sm btn-outline-np btn-tap flex-fill" href="<?= e(url('artikel.php?daerah=' . urlencode($d))) ?>">Lihat resep</a>
            <a class="btn btn-sm btn-outline-np btn-tap flex-fill" href="<?= e(url('galeri.php?daerah=' . urlencode($d))) ?>">Lihat foto</a>
          </div>
        </section>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
