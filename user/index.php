<?php
require __DIR__ . '/../includes/init.php';
$me = require_login();

$st = $db->prepare("SELECT
    (SELECT COUNT(*) FROM articles WHERE user_id = ?) artikel,
    (SELECT COUNT(*) FROM articles WHERE user_id = ? AND status = 'publish') publish,
    (SELECT COUNT(*) FROM articles WHERE user_id = ? AND status = 'pending') pending,
    (SELECT COALESCE(SUM(views), 0) FROM articles WHERE user_id = ?) views,
    (SELECT COUNT(*) FROM gallery WHERE user_id = ?) foto,
    (SELECT COUNT(*) FROM favorites WHERE user_id = ?) favorit,
    (SELECT COUNT(*) FROM likes l JOIN articles a ON a.id = l.article_id WHERE a.user_id = ?) disukai,
    (SELECT COUNT(*) FROM comments cm JOIN articles a ON a.id = cm.article_id WHERE a.user_id = ?) komentar,
    (SELECT ROUND(AVG(cm.rating), 1) FROM comments cm JOIN articles a ON a.id = cm.article_id WHERE a.user_id = ?) avg_rating");
$st->execute(array_fill(0, 9, $me['id']));
$c = $st->fetch();

$stRec = $db->prepare("SELECT a.id, a.judul, a.daerah, a.kategori, a.gambar, a.waktu_masak, a.status, a.views, a.created_at,
    (SELECT ROUND(AVG(cm.rating), 1) FROM comments cm WHERE cm.article_id = a.id) rating,
    (SELECT COUNT(*) FROM likes l WHERE l.article_id = a.id) likes
    FROM articles a WHERE a.user_id = ? ORDER BY a.created_at DESC LIMIT 5");
$stRec->execute([$me['id']]);
$recipes = $stRec->fetchAll();

$stGal = $db->prepare('SELECT id, nama_makanan, daerah, file_foto FROM gallery WHERE user_id = ? ORDER BY created_at DESC LIMIT 4');
$stGal->execute([$me['id']]);
$recentGallery = $stGal->fetchAll();

$stCom = $db->prepare("SELECT cm.isi, cm.rating, cm.created_at, u.nama, u.foto, a.id AS article_id, a.judul
    FROM comments cm JOIN articles a ON a.id = cm.article_id JOIN users u ON u.id = cm.user_id
    WHERE a.user_id = ? ORDER BY cm.created_at DESC LIMIT 3");
$stCom->execute([$me['id']]);
$recentComments = $stCom->fetchAll();

$stFav = $db->prepare("SELECT a.id, a.judul, a.daerah, a.gambar, a.waktu_masak
    FROM favorites f JOIN articles a ON a.id = f.article_id
    WHERE f.user_id = ? AND a.status = 'publish' ORDER BY f.created_at DESC LIMIT 4");
$stFav->execute([$me['id']]);
$recentFavs = $stFav->fetchAll();

$pageTitle = 'Dashboard Saya';
$activeMenu = 'dashboard';
require ROOT_PATH . '/includes/panel_header.php';
?>

<!-- Banner sambutan & ringkasan kontributor -->
<section class="creator-banner mb-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div class="d-flex align-items-center gap-3 min-w-0">
      <img src="<?= e(avatar_src($me['foto'], $me['nama'])) ?>" class="creator-avatar flex-shrink-0" alt="Foto profil <?= e($me['nama']) ?>" width="64" height="64">
      <div class="min-w-0">
        <h2 class="creator-name mb-1 text-truncate">Halo, <?= e($me['nama']) ?></h2>
        <p class="creator-meta mb-0 text-truncate">
          @<?= e($me['username']) ?> · <?= e($me['alamat']) ?> · Bergabung <?= tanggal($me['created_at']) ?>
        </p>
      </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-outline-light-np btn-tap" href="<?= e(url('user/galeri_form.php')) ?>">
        <i class="fa-solid fa-camera me-2" aria-hidden="true"></i>Unggah Foto
      </a>
      <a class="btn btn-accent btn-tap" href="<?= e(url('user/artikel_form.php')) ?>">
        <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tulis Resep
      </a>
    </div>
  </div>

  <div class="creator-stats mt-4 pt-3">
    <a class="creator-stat" href="<?= e(url('user/artikel.php')) ?>">
      <strong><?= number_format((int)$c['views'], 0, ',', '.') ?></strong>
      <span>Total pembaca<?= $c['komentar'] > 0 ? ' · ★ ' . e($c['avg_rating']) : '' ?></span>
    </a>
    <a class="creator-stat" href="<?= e(url('user/artikel.php')) ?>">
      <strong><?= (int)$c['artikel'] ?></strong>
      <span>Resep ditulis<?= $c['pending'] ? ' (' . (int)$c['pending'] . ' menunggu)' : '' ?></span>
    </a>
    <a class="creator-stat" href="<?= e(url('user/galeri.php')) ?>">
      <strong><?= (int)$c['foto'] ?></strong>
      <span>Foto di galeri</span>
    </a>
    <a class="creator-stat" href="<?= e(url('user/favorit.php')) ?>">
      <strong><?= (int)$c['favorit'] ?></strong>
      <span>Resep favorit</span>
    </a>
  </div>
</section>

<div class="row g-4 align-items-start">
  <!-- Kolom utama: Karya resep & galeri -->
  <div class="col-xl-8 d-flex flex-column gap-4">
    <section class="dash-card">
      <div class="dash-head">
        <h2>Resep Saya</h2>
        <div class="d-flex align-items-center gap-2">
          <a class="btn btn-pill-outline" href="<?= e(url('user/artikel.php')) ?>">Kelola semua</a>
          <a class="btn btn-pill-dark" href="<?= e(url('user/artikel_form.php')) ?>">+ Tulis Resep</a>
        </div>
      </div>

      <?php if ($recipes): ?>
        <div class="d-flex flex-column">
          <?php foreach ($recipes as $r): ?>
            <article class="my-recipe-row">
              <a class="my-recipe-thumb flex-shrink-0" href="<?= e(url('artikel_detail.php?id=' . (int)$r['id'])) ?>">
                <img src="<?= e(img_src($r['gambar'], 'artikel', $r['judul'])) ?>" alt="<?= e($r['judul']) ?>" width="112" height="84" loading="lazy">
              </a>
              <div class="min-w-0 flex-fill">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                  <?= status_badge($r['status']) ?>
                  <span class="small text-muted-np"><?= e($r['daerah']) ?> · <?= e($r['kategori']) ?></span>
                </div>
                <h3 class="h6 mb-1 text-truncate">
                  <a class="text-body text-decoration-none" href="<?= e(url('artikel_detail.php?id=' . (int)$r['id'])) ?>"><?= e($r['judul']) ?></a>
                </h3>
                <div class="d-flex flex-wrap align-items-center gap-3 small text-muted-np">
                  <span><i class="fa-regular fa-eye me-1" aria-hidden="true"></i><?= number_format((int)$r['views'], 0, ',', '.') ?> dibaca</span>
                  <span><i class="fa-regular fa-heart me-1" aria-hidden="true"></i><?= (int)$r['likes'] ?> suka</span>
                  <?php if (!empty($r['rating'])): ?>
                    <span><i class="fa-solid fa-star stars me-1" aria-hidden="true"></i><?= e($r['rating']) ?></span>
                  <?php endif; ?>
                  <span class="d-none d-sm-inline"><?= tanggal($r['created_at']) ?></span>
                </div>
              </div>
              <div class="d-flex align-items-center gap-1 flex-shrink-0">
                <a class="btn btn-sm btn-outline-np btn-icon" href="<?= e(url('user/artikel_form.php?id=' . (int)$r['id'])) ?>" aria-label="Edit <?= e($r['judul']) ?>">
                  <i class="fa-solid fa-pen" aria-hidden="true"></i>
                </a>
                <a class="btn btn-sm btn-light-np btn-icon" href="<?= e(url('artikel_detail.php?id=' . (int)$r['id'])) ?>" aria-label="Lihat <?= e($r['judul']) ?>">
                  <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                </a>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="empty-state py-4">
          <i class="fa-solid fa-book-open" aria-hidden="true"></i>
          <p class="mb-3">Anda belum menulis resep. Mulai dokumentasikan hidangan keluarga lengkap dengan narasumbernya.</p>
          <a class="btn btn-accent" href="<?= e(url('user/artikel_form.php')) ?>">Tulis Resep Pertama</a>
        </div>
      <?php endif; ?>
    </section>

    <section class="dash-card">
      <div class="dash-head">
        <h2>Galeri Foto Saya</h2>
        <div class="d-flex align-items-center gap-2">
          <a class="btn btn-pill-outline" href="<?= e(url('user/galeri.php')) ?>">Semua foto</a>
          <a class="btn btn-pill-dark" href="<?= e(url('user/galeri_form.php')) ?>">+ Foto</a>
        </div>
      </div>

      <?php if ($recentGallery):
          $galCount = count($recentGallery);
          $galCol = $galCount === 1 ? 'col-12' : ($galCount === 2 ? 'col-6' : ($galCount === 3 ? 'col-6 col-sm-4' : 'col-6 col-sm-3'));
          $galWide = $galCount <= 2 ? ' is-wide' : ''; ?>
        <div class="row g-3">
          <?php foreach ($recentGallery as $g): ?>
            <div class="<?= $galCol ?>">
              <a class="user-gal-mini text-decoration-none" href="<?= e(url('user/galeri_form.php?id=' . (int)$g['id'])) ?>">
                <span class="user-gal-mini-media<?= $galWide ?>">
                  <img src="<?= e(img_src($g['file_foto'], 'galeri', $g['nama_makanan'])) ?>" alt="<?= e($g['nama_makanan']) ?>" width="280" height="210" loading="lazy">
                </span>
                <span class="user-gal-mini-cap">
                  <strong class="d-block text-truncate"><?= e($g['nama_makanan']) ?></strong>
                  <small class="text-muted-np d-block text-truncate"><?= e($g['daerah']) ?></small>
                </span>
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
          <p class="text-muted-np small mb-0">Belum ada foto hidangan yang Anda unggah ke galeri daerah.</p>
          <a class="btn btn-sm btn-outline-np" href="<?= e(url('user/galeri_form.php')) ?>">Unggah Foto Pertama</a>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <!-- Kolom samping: Tanggapan pembaca, daftar favorit, & akun -->
  <div class="col-xl-4 d-flex flex-column gap-4">
    <section class="dash-card">
      <div class="dash-head">
        <h2>Tanggapan Pembaca</h2>
        <span class="small text-muted-np"><?= (int)$c['komentar'] ?> ulasan</span>
      </div>
      <?php if ($recentComments): ?>
        <?php foreach ($recentComments as $cm): ?>
          <div class="creator-comment">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
              <div class="d-flex align-items-center gap-2 min-w-0">
                <img src="<?= e(avatar_src($cm['foto'], $cm['nama'])) ?>" class="avatar-sm flex-shrink-0" alt="" width="30" height="30" loading="lazy">
                <strong class="small text-truncate"><?= e($cm['nama']) ?></strong>
              </div>
              <span class="stars small flex-shrink-0" aria-label="Rating <?= (int)$cm['rating'] ?> dari 5">
                <?= str_repeat('★', (int)$cm['rating']) . str_repeat('☆', 5 - (int)$cm['rating']) ?>
              </span>
            </div>
            <p class="small mb-1"><?= e(excerpt($cm['isi'], 110)) ?></p>
            <a class="small" href="<?= e(url('artikel_detail.php?id=' . (int)$cm['article_id'] . '#komentar')) ?>">Pada <?= e($cm['judul']) ?></a>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <p class="text-muted-np small mb-0">Belum ada komentar dari pembaca pada resep Anda. Ulasan baru akan langsung muncul di sini.</p>
      <?php endif; ?>
    </section>

    <section class="dash-card">
      <div class="dash-head">
        <h2>Resep Favorit</h2>
        <a class="small" href="<?= e(url('user/favorit.php')) ?>">Lihat semua</a>
      </div>
      <?php if ($recentFavs): ?>
        <div class="d-flex flex-column">
          <?php foreach ($recentFavs as $fv): ?>
            <a class="creator-fav-row text-decoration-none" href="<?= e(url('artikel_detail.php?id=' . (int)$fv['id'])) ?>">
              <img src="<?= e(img_src($fv['gambar'], 'artikel', $fv['judul'])) ?>" class="table-thumb flex-shrink-0" alt="" width="56" height="44" loading="lazy">
              <div class="min-w-0 flex-fill">
                <div class="fw-medium text-body small text-truncate"><?= e($fv['judul']) ?></div>
                <small class="text-muted-np d-block text-truncate"><?= e($fv['daerah']) ?> · <?= (int)$fv['waktu_masak'] ?> menit</small>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="text-muted-np small mb-3">Belum ada resep yang disimpan ke daftar favorit.</p>
        <a class="btn btn-sm btn-outline-np w-100" href="<?= e(url('artikel.php')) ?>">Jelajahi Resep Nusantara</a>
      <?php endif; ?>
    </section>

    <section class="dash-card">
      <div class="dash-head">
        <h2>Informasi Akun</h2>
      </div>
      <dl class="small mb-3">
        <dt class="text-muted-np fw-normal">Email</dt><dd class="text-break"><?= e($me['email']) ?></dd>
        <dt class="text-muted-np fw-normal">Telepon</dt><dd><?= e($me['telp']) ?></dd>
        <dt class="text-muted-np fw-normal">Domisili</dt><dd class="mb-0"><?= e($me['alamat']) ?></dd>
      </dl>
      <div class="d-flex gap-2">
        <a class="btn btn-pill-dark flex-fill" href="<?= e(url('user/profil.php')) ?>">Edit Profil</a>
        <a class="btn btn-pill-outline flex-fill" href="<?= e(url('user/password.php')) ?>">Ganti Password</a>
      </div>
    </section>
  </div>
</div>

<?php require ROOT_PATH . '/includes/panel_footer.php'; ?>
