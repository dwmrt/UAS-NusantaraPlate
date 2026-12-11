<?php
require __DIR__ . '/includes/init.php';

$pub = "a.status = 'publish'";
$pilihan = $db->query("SELECT " . ARTICLE_CARD_SELECT . " FROM articles a JOIN users u ON u.id = a.user_id
                       WHERE $pub ORDER BY a.views DESC LIMIT 3")->fetchAll();
$terbaru = $db->query("SELECT " . ARTICLE_CARD_SELECT . " FROM articles a JOIN users u ON u.id = a.user_id
                       WHERE $pub ORDER BY a.created_at DESC LIMIT 6")->fetchAll();
$galeri = $db->query("SELECT g.*, u.nama AS pengunggah FROM gallery g JOIN users u ON u.id = g.user_id
                      ORDER BY g.created_at DESC LIMIT 8")->fetchAll();
$daerah = $db->query("SELECT daerah, COUNT(*) n FROM articles WHERE status = 'publish' GROUP BY daerah ORDER BY n DESC")->fetchAll();
$jumlah = $db->query("SELECT
    (SELECT COUNT(*) FROM articles WHERE status='publish') resep,
    (SELECT COUNT(DISTINCT daerah) FROM articles WHERE status='publish') daerah,
    (SELECT COUNT(*) FROM users WHERE role='user' AND status='aktif') kontributor")->fetch();

$pageTitle = 'Beranda';
$activeNav = 'beranda';
require __DIR__ . '/includes/header.php';
$utama = $pilihan[0] ?? null;
?>

<section class="hero batik-motif">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <h1 class="mb-3">Resep warisan dapur Nusantara, lengkap dengan ceritanya.</h1>
        <p class="lead mb-4">Kumpulan resep tradisional yang ditulis anggota dari ingatan nenek, catatan ibu, dan buku lama keluarga. Setiap resep mencantumkan narasumber dan asal-usul hidangannya.</p>
        <form class="hero-search d-flex gap-2 mb-4" action="<?= e(url('artikel.php')) ?>" method="get" role="search">
          <label for="heroCari" class="visually-hidden">Cari resep</label>
          <input id="heroCari" class="form-control" type="search" name="q" placeholder="Cari rawon, gudeg, pempek…">
          <button class="btn btn-accent px-4 text-nowrap" type="submit">Cari Resep</button>
        </form>
        <?php if ($jumlah['resep'] > 0): ?>
        <div class="d-flex flex-wrap gap-4">
          <div class="hero-stat"><strong><?= (int)$jumlah['resep'] ?></strong><span>resep tayang</span></div>
          <div class="hero-stat"><strong><?= (int)$jumlah['daerah'] ?></strong><span>daerah asal</span></div>
          <div class="hero-stat"><strong><?= (int)$jumlah['kontributor'] ?></strong><span>kontributor aktif</span></div>
        </div>
        <?php endif; ?>
      </div>
      <div class="col-lg-6">
        <?php if ($utama): ?>
          <a href="<?= e(url('artikel_detail.php?id=' . $utama['id'])) ?>" class="d-block text-decoration-none">
            <img class="hero-img" src="<?= e(img_src($utama['gambar'], 'artikel', $utama['judul'])) ?>" alt="<?= e($utama['judul']) ?>" width="640" height="480" fetchpriority="high">
            <div class="d-flex justify-content-between align-items-center mt-3 gap-3">
              <div class="min-w-0">
                <small class="text-muted-np">Paling banyak dibaca</small>
                <div class="h5 mb-0 text-truncate"><?= e($utama['judul']) ?></div>
              </div>
              <span class="badge badge-daerah flex-shrink-0"><?= e($utama['daerah']) ?></span>
            </div>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php if (count($pilihan) > 1): ?>
<section class="section">
  <div class="container">
    <div class="row g-4 align-items-end mb-2">
      <div class="col-md-8">
        <h2 class="section-title">Makanan khas pilihan pembaca</h2>
        <p class="section-sub mb-0">Diurutkan dari jumlah pembaca terbanyak.</p>
      </div>
      <div class="col-md-4 text-md-end"><a href="<?= e(url('artikel.php?urut=populer')) ?>">Lihat semua resep terpopuler</a></div>
    </div>
    <div class="row g-4 mt-1">
      <?php foreach ($pilihan as $i => $a): ?>
        <div class="<?= $i === 0 ? 'col-lg-6' : 'col-md-6 col-lg-3' ?>"><?= recipe_card($a) ?></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <h2 class="section-title">Resep terbaru dari anggota</h2>
    <p class="section-sub">Baru saja ditulis dan dibagikan oleh kontributor.</p>
    <?php if ($terbaru): ?>
      <div class="row g-4">
        <?php foreach ($terbaru as $a): ?>
          <div class="col-sm-6 col-lg-4"><?= recipe_card($a) ?></div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <?= empty_state('fa-book-open', 'Belum ada resep yang tayang.', 'Jadilah yang pertama membagikan resep keluarga Anda.') ?>
    <?php endif; ?>
  </div>
</section>

<?php if ($daerah): ?>
<section class="section">
  <div class="container">
    <div class="np-card p-4 p-lg-5">
      <div class="row g-4 align-items-center">
        <div class="col-lg-4">
          <h2 class="section-title">Jelajah rasa per daerah</h2>
          <p class="text-muted-np mb-0">Pilih daerah untuk melihat resep khasnya, atau buka peta rasa untuk melihat persebarannya.</p>
          <a class="btn btn-outline-np mt-3" href="<?= e(url('daerah.php')) ?>">Buka Peta Rasa</a>
        </div>
        <div class="col-lg-8 d-flex flex-wrap gap-2">
          <?php foreach ($daerah as $d): ?>
            <a class="chip" href="<?= e(url('artikel.php?daerah=' . urlencode($d['daerah']))) ?>">
              <?= e($d['daerah']) ?> <span class="count"><?= (int)$d['n'] ?> resep</span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
      <div>
        <h2 class="section-title">Dari galeri foto</h2>
        <p class="section-sub mb-0">Foto makanan khas daerah kiriman anggota. Klik foto untuk memperbesar.</p>
      </div>
      <a href="<?= e(url('galeri.php')) ?>">Buka galeri lengkap</a>
    </div>
    <?php if ($galeri): ?>
      <div class="row g-3">
        <?php foreach ($galeri as $g): ?>
          <div class="col-6 col-md-4 col-lg-3"><?= gallery_item($g) ?></div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <?= empty_state('fa-images', 'Galeri masih kosong.') ?>
    <?php endif; ?>
  </div>
</section>

<?php if (!is_logged_in()): ?>
<section class="section">
  <div class="container">
    <div class="row g-4 align-items-center border-top pt-5">
      <div class="col-lg-7">
        <h2 class="section-title">Punya resep turun-temurun di rumah?</h2>
        <p class="text-muted-np mb-0">Daftar sebagai kontributor, tulis resepnya dengan kata-kata sendiri, dan cantumkan siapa yang mengajarkannya.</p>
      </div>
      <div class="col-lg-5 text-lg-end">
        <a class="btn btn-accent btn-lg" href="<?= e(url('register.php')) ?>">Daftar Jadi Kontributor</a>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<?= lightbox_modal() ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
