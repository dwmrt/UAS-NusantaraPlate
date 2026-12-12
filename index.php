<?php
require __DIR__ . '/includes/init.php';

$pub = "a.status = 'publish'";
$pilihan = $db->query("SELECT " . ARTICLE_CARD_SELECT . ", a.narasumber FROM articles a JOIN users u ON u.id = a.user_id
                       WHERE $pub ORDER BY a.views DESC LIMIT 3")->fetchAll();
$terbaru = $db->query("SELECT " . ARTICLE_CARD_SELECT . " FROM articles a JOIN users u ON u.id = a.user_id
                       WHERE $pub ORDER BY a.created_at DESC LIMIT 6")->fetchAll();
$galeri = $db->query("SELECT g.*, u.nama AS pengunggah FROM gallery g JOIN users u ON u.id = g.user_id
                      ORDER BY g.created_at DESC LIMIT 8")->fetchAll();
$daerah = $db->query("SELECT daerah, COUNT(*) n FROM articles WHERE status = 'publish' GROUP BY daerah ORDER BY n DESC")->fetchAll();
$kategori = $db->query("SELECT kategori, COUNT(*) n FROM articles WHERE status = 'publish' GROUP BY kategori ORDER BY n DESC")->fetchAll();
$ulasan = $db->query("SELECT c.isi, c.rating, c.created_at, u.nama, u.foto, u.alamat, a.id AS article_id, a.judul, a.daerah
                      FROM comments c
                      JOIN users u ON u.id = c.user_id
                      JOIN articles a ON a.id = c.article_id
                      WHERE a.status = 'publish'
                      ORDER BY c.created_at DESC LIMIT 3")->fetchAll();
$ulasanStat = $db->query("SELECT COUNT(*) total, ROUND(AVG(c.rating), 1) rata
                          FROM comments c JOIN articles a ON a.id = c.article_id
                          WHERE a.status = 'publish'")->fetch();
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
        <form class="hero-search d-flex gap-2 mb-3" action="<?= e(url('artikel.php')) ?>" method="get" role="search">
          <label for="heroCari" class="visually-hidden">Cari resep</label>
          <input id="heroCari" class="form-control" type="search" name="q" placeholder="Cari rawon, gudeg, pempek…">
          <button class="btn btn-accent px-4 text-nowrap" type="submit">Cari Resep</button>
        </form>
        <?php if ($kategori): ?>
        <div class="d-flex flex-wrap gap-2 mb-4" aria-label="Telusuri jenis hidangan">
          <?php foreach ($kategori as $k): ?>
            <a class="hero-cat-link" href="<?= e(url('artikel.php?kategori=' . urlencode($k['kategori']))) ?>">
              <?= e($k['kategori']) ?> <span class="count">(<?= (int)$k['n'] ?>)</span>
            </a>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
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
          <a href="<?= e(url('artikel_detail.php?id=' . $utama['id'])) ?>" class="hero-feature d-block text-decoration-none">
            <img class="hero-img" src="<?= e(img_src($utama['gambar'], 'artikel', $utama['judul'])) ?>" alt="<?= e($utama['judul']) ?>" width="640" height="480" fetchpriority="high">
            <div class="d-flex justify-content-between align-items-start mt-3 gap-3">
              <div class="min-w-0">
                <small class="text-muted-np d-block">Paling banyak dibaca</small>
                <div class="h5 mb-1 text-truncate text-body"><?= e($utama['judul']) ?></div>
                <?php if (!empty($utama['narasumber'])): ?>
                  <small class="text-muted-np d-block text-truncate">Narasumber: <?= e($utama['narasumber']) ?></small>
                <?php endif; ?>
              </div>
              <span class="badge badge-daerah flex-shrink-0 mt-1"><?= e($utama['daerah']) ?></span>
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
        <div class="<?= $i === 0 ? 'col-12 col-lg-6' : 'col-12 col-md-6 col-lg-3' ?>"><?= recipe_card($a) ?></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <div class="editorial-band">
      <div class="row g-4 g-lg-5 align-items-start">
        <div class="col-lg-5">
          <h2 class="editorial-title mb-3">Catatan dapur keluarga, bukan salinan mesin pencari.</h2>
          <p class="editorial-lead mb-4">Banyak resep daerah perlahan hilang saat buku catatan lama tidak lagi dibuka. Di Nusantara Plate, setiap hidangan dicatat bersama cerita dan narasumber yang mewariskannya.</p>
          <a class="editorial-link" href="<?= e(url('tentang.php')) ?>">Baca cerita portal ini</a>
        </div>
        <div class="col-lg-7">
          <ol class="editorial-list">
            <li>
              <span class="editorial-num" aria-hidden="true">01</span>
              <div>
                <h3>Narasumber dan asal-usul selalu tercatat</h3>
                <p>Setiap tulisan ditulis ulang dengan kata-kata sendiri dan menyertakan siapa yang mengajarkannya, dari nenek, ibu, hingga perajin makanan setempat.</p>
                <a class="editorial-item-link" href="<?= e(url('artikel.php')) ?>">Telusuri arsip resep</a>
              </div>
            </li>
            <li>
              <span class="editorial-num" aria-hidden="true">02</span>
              <div>
                <h3>Kalkulator porsi langsung di halaman resep</h3>
                <p>Ingin memasak untuk dua orang atau sepuluh orang? Ubah angka porsi di halaman resep, lalu takaran bahan dan bumbu otomatis menyesuaikan.</p>
                <?php if ($utama): ?>
                  <a class="editorial-item-link" href="<?= e(url('artikel_detail.php?id=' . $utama['id'] . '#bahan')) ?>">Coba pada resep <?= e($utama['judul']) ?></a>
                <?php endif; ?>
              </div>
            </li>
            <li>
              <span class="editorial-num" aria-hidden="true">03</span>
              <div>
                <h3>Peta rasa menurut daerah dan jenis hidangan</h3>
                <p>Saring hidangan dari berbagai provinsi di Indonesia berdasarkan daerah asal, tingkat kesulitan memasak, maupun kategori sajiannya.</p>
                <a class="editorial-item-link" href="<?= e(url('daerah.php')) ?>">Buka Peta Rasa</a>
              </div>
            </li>
          </ol>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
      <div>
        <h2 class="section-title">Resep terbaru dari anggota</h2>
        <p class="section-sub mb-0">Baru saja ditulis dan dibagikan oleh kontributor.</p>
      </div>
      <a href="<?= e(url('artikel.php')) ?>">Lihat semua resep</a>
    </div>
    <?php if ($terbaru): ?>
      <div class="row g-4">
        <?php foreach ($terbaru as $a): ?>
          <div class="col-12 col-md-6 col-lg-4"><?= recipe_card($a) ?></div>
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

<?php if ($ulasan): ?>
<section class="section">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-start">
      <div class="col-lg-4">
        <h2 class="section-title">Catatan dari dapur pembaca</h2>
        <p class="text-muted-np mb-4">Komentar asli dari anggota yang sudah mencoba memasak resep di portal ini.</p>
        <?php if (!empty($ulasanStat['total'])): ?>
        <div class="review-summary">
          <div class="review-score"><?= e($ulasanStat['rata']) ?><span>/5</span></div>
          <div>
            <div class="stars" aria-hidden="true">★★★★★</div>
            <small class="text-muted-np">Rata-rata dari <?= (int)$ulasanStat['total'] ?> ulasan pembaca</small>
          </div>
        </div>
        <?php endif; ?>
      </div>
      <div class="col-lg-8">
        <div class="row g-3">
          <?php foreach ($ulasan as $c): ?>
            <div class="col-12 col-md-6 col-lg-12">
              <article class="review-card h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start gap-3 mb-2 flex-wrap">
                  <div class="d-flex align-items-center gap-2 min-w-0">
                    <img src="<?= e(avatar_src($c['foto'], $c['nama'])) ?>" class="avatar-sm flex-shrink-0" alt="" width="30" height="30" loading="lazy">
                    <div class="min-w-0">
                      <strong class="d-block text-truncate"><?= e($c['nama']) ?></strong>
                      <small class="text-muted-np d-block text-truncate"><?= e($c['alamat']) ?></small>
                    </div>
                  </div>
                  <span class="stars small flex-shrink-0" aria-label="Rating <?= (int)$c['rating'] ?> dari 5">
                    <?= str_repeat('★', (int)$c['rating']) . str_repeat('☆', 5 - (int)$c['rating']) ?>
                  </span>
                </div>
                <p class="mb-2"><?= e($c['isi']) ?></p>
                <a class="small mt-auto" href="<?= e(url('artikel_detail.php?id=' . (int)$c['article_id'] . '#komentar')) ?>">
                  Resep: <?= e($c['judul']) ?> (<?= e($c['daerah']) ?>)
                </a>
              </article>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <div class="cta-panel batik-motif">
      <div class="row g-4 align-items-center">
        <?php if (!is_logged_in()): ?>
          <div class="col-lg-7">
            <h2 class="section-title mb-2">Punya resep turun-temurun di rumah?</h2>
            <p class="text-muted-np mb-0">Daftar sebagai kontributor untuk mendokumentasikan resep keluarga, mengunggah foto ke galeri daerah, dan menyimpan hidangan favorit Anda.</p>
          </div>
          <div class="col-lg-5 d-flex flex-wrap gap-2 justify-content-lg-end">
            <a class="btn btn-accent btn-lg" href="<?= e(url('register.php')) ?>">Daftar Jadi Kontributor</a>
            <a class="btn btn-outline-np btn-lg" href="<?= e(url('login.php')) ?>">Masuk</a>
          </div>
        <?php else: ?>
          <div class="col-lg-7">
            <h2 class="section-title mb-2">Bagikan resep keluarga Anda berikutnya.</h2>
            <p class="text-muted-np mb-0">Tulis resep dengan kata-kata sendiri lengkap dengan narasumbernya, atau tambahkan foto hidangan daerah ke galeri Nusantara Plate.</p>
          </div>
          <div class="col-lg-5 d-flex flex-wrap gap-2 justify-content-lg-end">
            <a class="btn btn-accent btn-lg" href="<?= e(url('user/artikel_form.php')) ?>">Tulis Resep Baru</a>
            <a class="btn btn-outline-np btn-lg" href="<?= e(url('user/galeri_form.php')) ?>">Unggah Foto Galeri</a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?= lightbox_modal() ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
