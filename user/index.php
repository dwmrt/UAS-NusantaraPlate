<?php
require __DIR__ . '/../includes/init.php';
$me = require_login();

$st = $db->prepare('SELECT
    (SELECT COUNT(*) FROM articles WHERE user_id = ?) artikel,
    (SELECT COUNT(*) FROM gallery WHERE user_id = ?) foto,
    (SELECT COUNT(*) FROM favorites WHERE user_id = ?) favorit,
    (SELECT COALESCE(SUM(views),0) FROM articles WHERE user_id = ?) views');
$st->execute(array_fill(0, 4, $me['id']));
$c = $st->fetch();

$st = $db->prepare('SELECT id, judul, daerah, status, views, created_at FROM articles WHERE user_id = ? ORDER BY created_at DESC LIMIT 5');
$st->execute([$me['id']]);
$recent = $st->fetchAll();

$pageTitle = 'Dashboard Saya';
$activeMenu = 'dashboard';
require ROOT_PATH . '/includes/panel_header.php';
?>
<div class="row g-4">
  <div class="col-xl-4">
    <section class="np-card card-pad text-center h-100">
      <img src="<?= e(avatar_src($me['foto'], $me['nama'])) ?>" class="avatar-lg mb-3" alt="Foto profil <?= e($me['nama']) ?>" width="112" height="112">
      <h2 class="h4 mb-0"><?= e($me['nama']) ?></h2>
      <p class="text-muted-np mb-3">@<?= e($me['username']) ?></p>
      <dl class="text-start small mb-4">
        <dt class="text-muted-np fw-normal">Email</dt><dd class="text-break"><?= e($me['email']) ?></dd>
        <dt class="text-muted-np fw-normal">Telepon</dt><dd><?= e($me['telp']) ?></dd>
        <dt class="text-muted-np fw-normal">Domisili</dt><dd><?= e($me['alamat']) ?></dd>
        <dt class="text-muted-np fw-normal">Bergabung</dt><dd class="mb-0"><?= tanggal($me['created_at']) ?></dd>
      </dl>
      <a class="btn btn-outline-np w-100" href="<?= e(url('user/profil.php')) ?>">Edit Profil</a>
    </section>
  </div>
  <div class="col-xl-8">
    <div class="row g-3 mb-4">
      <div class="col-6 col-md-3"><a class="stat-card text-decoration-none text-body" href="<?= e(url('user/artikel.php')) ?>"><div><div class="value"><?= (int)$c['artikel'] ?></div><div class="label">Resep saya</div></div></a></div>
      <div class="col-6 col-md-3"><a class="stat-card text-decoration-none text-body" href="<?= e(url('user/galeri.php')) ?>"><div><div class="value"><?= (int)$c['foto'] ?></div><div class="label">Foto galeri</div></div></a></div>
      <div class="col-6 col-md-3"><a class="stat-card text-decoration-none text-body" href="<?= e(url('user/favorit.php')) ?>"><div><div class="value"><?= (int)$c['favorit'] ?></div><div class="label">Favorit</div></div></a></div>
      <div class="col-6 col-md-3"><div class="stat-card"><div><div class="value"><?= number_format((int)$c['views'], 0, ',', '.') ?></div><div class="label">Total pembaca</div></div></div></div>
    </div>

    <section class="np-card">
      <div class="card-head">
        <h2>Resep terbaru saya</h2>
        <a class="btn btn-accent btn-sm" href="<?= e(url('user/artikel_form.php')) ?>"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Tulis Resep</a>
      </div>
      <?php if ($recent): ?>
        <div class="table-responsive">
          <table class="table table-np">
            <thead><tr><th>Judul</th><th>Daerah</th><th>Status</th><th class="text-end">Dibaca</th></tr></thead>
            <tbody>
              <?php foreach ($recent as $r): ?>
                <tr>
                  <td><a href="<?= e(url('artikel_detail.php?id=' . $r['id'])) ?>"><?= e($r['judul']) ?></a><br><small class="text-muted-np"><?= tanggal($r['created_at']) ?></small></td>
                  <td><?= e($r['daerah']) ?></td>
                  <td><?= status_badge($r['status']) ?></td>
                  <td class="text-end"><?= (int)$r['views'] ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="empty-state"><i class="fa-solid fa-book-open" aria-hidden="true"></i><p class="mb-3">Anda belum menulis resep. Mulai dari hidangan yang paling sering dimasak di rumah.</p>
          <a class="btn btn-accent" href="<?= e(url('user/artikel_form.php')) ?>">Tulis Resep Pertama</a></div>
      <?php endif; ?>
    </section>
  </div>
</div>
<?php require ROOT_PATH . '/includes/panel_footer.php'; ?>
