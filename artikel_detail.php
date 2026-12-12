<?php
require __DIR__ . '/includes/init.php';

$id = (int)($_GET['id'] ?? 0);
$st = $db->prepare('SELECT a.*, u.nama AS penulis, u.foto AS penulis_foto FROM articles a JOIN users u ON u.id = a.user_id WHERE a.id = ?');
$st->execute([$id]);
$a = $st->fetch();

$me = current_user();
// Artikel pending hanya terlihat oleh penulis dan admin
if (!$a || ($a['status'] !== 'publish' && !($me && ($me['role'] === 'admin' || $me['id'] == $a['user_id'])))) {
    http_response_code(404);
    $pageTitle = 'Resep tidak ditemukan';
    require __DIR__ . '/includes/header.php';
    echo '<div class="container py-5">' . empty_state('fa-bowl-food', 'Resep tidak ditemukan.', 'Mungkin resep sudah dihapus atau belum disetujui admin.',
        '<a class="btn btn-accent" href="' . e(url('artikel.php')) . '">Kembali ke daftar resep</a>') . '</div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

// ---------------------------------------------------------------- Aksi (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $self = url('artikel_detail.php?id=' . $id);
    if (!$me) {
        flash('warning', 'Silakan login untuk memberi komentar, rating, atau menyimpan favorit.');
        redirect('login.php');
    }
    $action = $_POST['action'] ?? '';
    if ($action === 'komentar') {
        $isi = post('isi');
        $rating = (int)($_POST['rating'] ?? 0);
        if ($isi === '' || mb_strlen($isi) > 1000) {
            flash('danger', 'Komentar wajib diisi dan maksimal 1000 karakter.');
        } elseif ($rating < 1 || $rating > 5) {
            flash('danger', 'Pilih rating 1 sampai 5 bintang.');
        } else {
            $db->prepare('INSERT INTO comments (article_id, user_id, isi, rating) VALUES (?,?,?,?)')->execute([$id, $me['id'], $isi, $rating]);
            flash('success', 'Terima kasih, komentar dan rating Anda sudah tersimpan.');
        }
        redirect($self . '#komentar');
    }
    if ($action === 'hapus_komentar') {
        $cid = (int)($_POST['comment_id'] ?? 0);
        $sql = $me['role'] === 'admin' ? 'DELETE FROM comments WHERE id = ? AND article_id = ?'
                                       : 'DELETE FROM comments WHERE id = ? AND article_id = ? AND user_id = ?';
        $p = $me['role'] === 'admin' ? [$cid, $id] : [$cid, $id, $me['id']];
        $db->prepare($sql)->execute($p);
        flash('success', 'Komentar dihapus.');
        redirect($self . '#komentar');
    }
    if ($action === 'favorit' || $action === 'like') {
        $table = $action === 'favorit' ? 'favorites' : 'likes';
        $chk = $db->prepare("SELECT id FROM $table WHERE user_id = ? AND article_id = ?");
        $chk->execute([$me['id'], $id]);
        if ($chk->fetchColumn()) {
            $db->prepare("DELETE FROM $table WHERE user_id = ? AND article_id = ?")->execute([$me['id'], $id]);
            flash('info', $action === 'favorit' ? 'Resep dihapus dari favorit.' : 'Suka dibatalkan.');
        } else {
            $db->prepare("INSERT INTO $table (user_id, article_id) VALUES (?, ?)")->execute([$me['id'], $id]);
            flash('success', $action === 'favorit' ? 'Resep disimpan ke daftar favorit Anda.' : 'Anda menyukai resep ini.');
        }
        redirect($self);
    }
    redirect($self);
}

// ---------------------------------------------------------------- Views (1x per sesi)
if ($a['status'] === 'publish' && empty($_SESSION['viewed'][$id])) {
    $db->prepare('UPDATE articles SET views = views + 1 WHERE id = ?')->execute([$id]);
    $_SESSION['viewed'][$id] = true;
    $a['views']++;
}

$st = $db->prepare('SELECT c.*, u.nama, u.foto FROM comments c JOIN users u ON u.id = c.user_id WHERE c.article_id = ? ORDER BY c.created_at DESC');
$st->execute([$id]);
$comments = $st->fetchAll();
$avg = $comments ? round(array_sum(array_column($comments, 'rating')) / count($comments), 1) : null;

$st = $db->prepare('SELECT COUNT(*) FROM likes WHERE article_id = ?');
$st->execute([$id]);
$likeCount = (int)$st->fetchColumn();

$isFav = $isLiked = false;
if ($me) {
    $st = $db->prepare('SELECT (SELECT COUNT(*) FROM favorites WHERE user_id = ? AND article_id = ?), (SELECT COUNT(*) FROM likes WHERE user_id = ? AND article_id = ?)');
    $st->execute([$me['id'], $id, $me['id'], $id]);
    [$isFav, $isLiked] = array_map('boolval', $st->fetch(PDO::FETCH_NUM));
}

$st = $db->prepare("SELECT " . ARTICLE_CARD_SELECT . " FROM articles a JOIN users u ON u.id = a.user_id
                    WHERE a.status = 'publish' AND a.id <> ? AND (a.daerah = ? OR a.kategori = ?)
                    ORDER BY (a.daerah = ?) DESC, a.views DESC LIMIT 3");
$st->execute([$id, $a['daerah'], $a['kategori'], $a['daerah']]);
$related = $st->fetchAll();

$bahan = lines($a['bahan']);
$langkah = lines($a['langkah']);
$canEdit = $me && ($me['role'] === 'admin' || $me['id'] == $a['user_id']);

$pageTitle = $a['judul'];
$pageDesc = $a['ringkasan'] ?: excerpt($a['asal_usul'], 150);
$activeNav = 'artikel';
require __DIR__ . '/includes/header.php';
?>
<article class="container py-4 py-lg-5">
  <nav aria-label="breadcrumb" class="no-print mb-3">
    <ol class="breadcrumb small">
      <li class="breadcrumb-item"><a href="<?= e(url('artikel.php')) ?>">Resep</a></li>
      <li class="breadcrumb-item"><a href="<?= e(url('artikel.php?daerah=' . urlencode($a['daerah']))) ?>"><?= e($a['daerah']) ?></a></li>
      <li class="breadcrumb-item active text-truncate" aria-current="page"><?= e($a['judul']) ?></li>
    </ol>
  </nav>

  <?php if ($a['status'] !== 'publish'): ?>
    <div class="alert alert-warning np-alert no-print">Resep ini masih <strong>menunggu persetujuan admin</strong> dan belum tampil untuk publik.</div>
  <?php endif; ?>

  <div class="row g-4 g-lg-5">
    <div class="col-lg-8">
      <div class="d-flex flex-wrap gap-2 mb-3">
        <a class="badge badge-daerah text-decoration-none" href="<?= e(url('artikel.php?daerah=' . urlencode($a['daerah']))) ?>"><?= e($a['daerah']) ?></a>
        <a class="badge badge-jenis text-decoration-none" href="<?= e(url('artikel.php?kategori=' . urlencode($a['kategori']))) ?>"><?= e($a['kategori']) ?></a>
      </div>
      <h1 class="article-title mb-3"><?= e($a['judul']) ?></h1>
      <?php if ($a['ringkasan']): ?><p class="lead text-muted-np"><?= e($a['ringkasan']) ?></p><?php endif; ?>

      <div class="d-flex flex-wrap align-items-center gap-3 mb-4 text-muted-np small">
        <span class="d-flex align-items-center gap-2">
          <img src="<?= e(avatar_src($a['penulis_foto'], $a['penulis'])) ?>" class="avatar-sm" alt="" width="30" height="30">
          Ditulis oleh <strong class="text-body"><?= e($a['penulis']) ?></strong>
        </span>
        <span><?= tanggal($a['created_at']) ?></span>
        <span><i class="fa-regular fa-eye me-1" aria-hidden="true"></i><?= number_format($a['views'], 0, ',', '.') ?> kali dibaca</span>
        <?php if ($avg): ?><span><i class="fa-solid fa-star stars me-1" aria-hidden="true"></i><?= $avg ?> dari 5 (<?= count($comments) ?> ulasan)</span><?php endif; ?>
      </div>

      <img class="article-hero-img mb-4" src="<?= e(img_src($a['gambar'], 'artikel', $a['judul'])) ?>" alt="<?= e($a['judul']) ?>" width="960" height="540" fetchpriority="high">

      <div class="d-flex flex-wrap gap-2 mb-4 no-print">
        <form method="post" class="d-inline">
          <?= csrf_field() ?><input type="hidden" name="action" value="favorit">
          <button class="btn <?= $isFav ? 'btn-accent' : 'btn-outline-np' ?>" type="submit" aria-pressed="<?= $isFav ? 'true' : 'false' ?>">
            <i class="fa-<?= $isFav ? 'solid' : 'regular' ?> fa-bookmark me-2" aria-hidden="true"></i><?= $isFav ? 'Tersimpan di Favorit' : 'Simpan ke Favorit' ?>
          </button>
        </form>
        <form method="post" class="d-inline">
          <?= csrf_field() ?><input type="hidden" name="action" value="like">
          <button class="btn btn-outline-np<?= $isLiked ? ' active' : '' ?>" type="submit" aria-pressed="<?= $isLiked ? 'true' : 'false' ?>">
            <i class="fa-<?= $isLiked ? 'solid' : 'regular' ?> fa-heart me-2" aria-hidden="true"></i>Suka · <?= $likeCount ?>
          </button>
        </form>
        <button class="btn btn-outline-np" type="button" data-print><i class="fa-solid fa-print me-2" aria-hidden="true"></i>Cetak Resep</button>
        <?php if ($canEdit): ?>
          <a class="btn btn-outline-np" href="<?= e(url(($me['role'] === 'admin' && $me['id'] != $a['user_id'] ? 'admin' : 'user') . '/artikel_form.php?id=' . $id)) ?>"><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>Edit</a>
        <?php endif; ?>
      </div>

      <section class="mb-5">
        <h2 class="h3 mb-3">Cerita asal-usul</h2>
        <div class="prose"><?= nl2br(e($a['asal_usul'])) ?></div>
        <p class="mt-3 mb-0 small text-muted-np"><i class="fa-solid fa-user-tag me-2" aria-hidden="true"></i>Narasumber: <strong class="text-body"><?= e($a['narasumber']) ?></strong></p>
      </section>

      <section id="bahan" class="mb-5">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
          <h2 class="h3 mb-0">Bahan</h2>
          <div class="d-flex align-items-center gap-2 no-print">
            <label for="porsiInput" class="small text-muted-np mb-0">Hitung untuk</label>
            <div class="portion-box">
              <button type="button" data-porsi="-1" aria-label="Kurangi porsi"><i class="fa-solid fa-minus" aria-hidden="true"></i></button>
              <input id="porsiInput" type="number" min="1" max="100" value="<?= (int)$a['porsi'] ?>" data-base="<?= (int)$a['porsi'] ?>">
              <button type="button" data-porsi="1" aria-label="Tambah porsi"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
            </div>
            <span class="small text-muted-np">porsi</span>
          </div>
        </div>
        <ul class="ingredient-list">
          <?php foreach ($bahan as $b): ?><li data-text="<?= e($b) ?>"><span><?= e($b) ?></span></li><?php endforeach; ?>
        </ul>
      </section>

      <section class="mb-5">
        <h2 class="h3 mb-3">Langkah memasak</h2>
        <ol class="step-list">
          <?php foreach ($langkah as $l): ?><li><?= e($l) ?></li><?php endforeach; ?>
        </ol>
      </section>

      <section id="komentar" class="np-card p-4 no-print">
        <h2 class="h4 mb-3">Komentar &amp; rating (<?= count($comments) ?>)</h2>
        <?php if ($me): ?>
          <form method="post" class="js-validate mb-4">
            <?= csrf_field() ?><input type="hidden" name="action" value="komentar">
            <fieldset class="mb-2">
              <legend class="form-label">Rating Anda</legend>
              <div class="star-input">
                <?php for ($s = 5; $s >= 1; $s--): ?>
                  <input type="radio" id="r<?= $s ?>" name="rating" value="<?= $s ?>"<?= $s === 5 ? ' checked' : '' ?>>
                  <label for="r<?= $s ?>" aria-label="<?= $s ?> bintang"><i class="fa-solid fa-star" aria-hidden="true"></i></label>
                <?php endfor; ?>
              </div>
            </fieldset>
            <div class="field mb-3">
              <label class="form-label" for="isi">Komentar</label>
              <textarea class="form-control" id="isi" name="isi" rows="3" maxlength="1000" placeholder="Bagikan pengalaman Anda memasak resep ini"></textarea>
              <div class="invalid-feedback" data-for="isi"></div>
            </div>
            <button class="btn btn-accent" type="submit">Kirim Komentar</button>
          </form>
        <?php else: ?>
          <p class="text-muted-np"><a href="<?= e(url('login.php')) ?>">Login</a> untuk menulis komentar dan memberi rating.</p>
        <?php endif; ?>

        <?php if (!$comments): ?>
          <p class="text-muted-np mb-0">Belum ada komentar. Sudah mencoba resep ini? Ceritakan hasilnya.</p>
        <?php endif; ?>
        <?php foreach ($comments as $c): ?>
          <div class="comment d-flex gap-3">
            <img src="<?= e(avatar_src($c['foto'], $c['nama'])) ?>" class="avatar-md" alt="" width="46" height="46">
            <div class="flex-fill min-w-0">
              <div class="d-flex flex-wrap align-items-center gap-2">
                <strong><?= e($c['nama']) ?></strong>
                <span class="stars" aria-label="<?= (int)$c['rating'] ?> dari 5 bintang"><?= str_repeat('★', (int)$c['rating']) ?><span class="text-muted-np opacity-50"><?= str_repeat('★', 5 - (int)$c['rating']) ?></span></span>
                <small class="text-muted-np"><?= tanggal($c['created_at'], true) ?></small>
                <?php if ($me && ($me['role'] === 'admin' || $me['id'] == $c['user_id'])): ?>
                  <form method="post" class="ms-auto js-confirm" data-title="Hapus komentar ini?">
                    <?= csrf_field() ?><input type="hidden" name="action" value="hapus_komentar"><input type="hidden" name="comment_id" value="<?= (int)$c['id'] ?>">
                    <button class="btn btn-sm btn-link text-danger p-0" type="submit">Hapus</button>
                  </form>
                <?php endif; ?>
              </div>
              <p class="mb-0 mt-1"><?= nl2br(e($c['isi'])) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </section>
    </div>

    <aside class="col-lg-4">
      <div class="np-card p-4 mb-4" style="position:sticky;top:90px">
        <h2 class="h5 mb-3">Ringkasan resep</h2>
        <div class="fact-grid">
          <div class="fact"><small>Porsi</small><strong><?= (int)$a['porsi'] ?> orang</strong></div>
          <div class="fact"><small>Waktu masak</small><strong><?= (int)$a['waktu_masak'] ?> menit</strong></div>
          <div class="fact"><small>Kesulitan</small><strong><?= e(KESULITAN_LIST[$a['kesulitan']]) ?></strong></div>
          <div class="fact"><small>Jumlah bahan</small><strong><?= count($bahan) ?> item</strong></div>
        </div>
        <?php if ($related): ?>
          <h2 class="h6 mt-4 mb-2 no-print">Resep serupa</h2>
          <ul class="list-unstyled mb-0 no-print">
            <?php foreach ($related as $r): ?>
              <li class="py-2 border-top">
                <a class="text-decoration-none d-flex gap-3 align-items-center" href="<?= e(url('artikel_detail.php?id=' . $r['id'])) ?>">
                  <img src="<?= e(img_src($r['gambar'], 'artikel', $r['judul'])) ?>" class="table-thumb" alt="" width="56" height="44" loading="lazy">
                  <span><span class="d-block text-body fw-semibold"><?= e($r['judul']) ?></span><small class="text-muted-np"><?= e($r['daerah']) ?></small></span>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </aside>
  </div>
</article>
<?php require __DIR__ . '/includes/footer.php'; ?>
