<?php
require __DIR__ . '/../includes/init.php';
$me = require_admin();

$stat = $db->query("SELECT
    (SELECT COUNT(*) FROM users) users,
    (SELECT COUNT(*) FROM users WHERE status = 'aktif') aktif_users,
    (SELECT COUNT(*) FROM users WHERE status = 'nonaktif') nonaktif,
    (SELECT COUNT(*) FROM articles) artikel,
    (SELECT COUNT(*) FROM articles WHERE status = 'publish') publish,
    (SELECT COUNT(*) FROM articles WHERE status = 'pending') pending,
    (SELECT COALESCE(SUM(views), 0) FROM articles WHERE status = 'publish') total_views,
    (SELECT COUNT(DISTINCT daerah) FROM articles WHERE status = 'publish') daerah_aktif,
    (SELECT COUNT(*) FROM gallery) foto,
    (SELECT COUNT(*) FROM messages) pesan,
    (SELECT COUNT(*) FROM comments) komentar,
    (SELECT ROUND(AVG(rating), 1) FROM comments) avg_rating")->fetch();

// Tren 7 bulan terakhir: Pendaftar, Artikel, dan Foto Galeri
$rawUsers = $db->query("SELECT DATE_FORMAT(created_at, '%Y-%m') ym, COUNT(*) n FROM users
                        WHERE created_at >= DATE_FORMAT(NOW() - INTERVAL 6 MONTH, '%Y-%m-01') GROUP BY ym")->fetchAll(PDO::FETCH_KEY_PAIR);
$rawArt   = $db->query("SELECT DATE_FORMAT(created_at, '%Y-%m') ym, COUNT(*) n FROM articles
                        WHERE created_at >= DATE_FORMAT(NOW() - INTERVAL 6 MONTH, '%Y-%m-01') GROUP BY ym")->fetchAll(PDO::FETCH_KEY_PAIR);
$rawGal   = $db->query("SELECT DATE_FORMAT(created_at, '%Y-%m') ym, COUNT(*) n FROM gallery
                        WHERE created_at >= DATE_FORMAT(NOW() - INTERVAL 6 MONTH, '%Y-%m-01') GROUP BY ym")->fetchAll(PDO::FETCH_KEY_PAIR);

$namaBulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$trendLabels = $trendUsers = $trendArt = $trendGal = [];
for ($i = 6; $i >= 0; $i--) {
    $t  = strtotime(date('Y-m-01') . " -$i month");
    $ym = date('Y-m', $t);
    $trendLabels[] = $namaBulan[(int)date('n', $t)];
    $trendUsers[]  = (int)($rawUsers[$ym] ?? 0);
    $trendArt[]    = (int)($rawArt[$ym] ?? 0);
    $trendGal[]    = (int)($rawGal[$ym] ?? 0);
}

$perJenis   = $db->query('SELECT kategori label, COUNT(*) n FROM articles GROUP BY kategori ORDER BY n DESC, kategori')->fetchAll();
$totalJenis = array_sum(array_map(fn($r) => (int)$r['n'], $perJenis));
$perDaerah  = $db->query('SELECT daerah label, COUNT(*) n FROM articles GROUP BY daerah ORDER BY n DESC, daerah')->fetchAll();

$topArticles = $db->query("SELECT id, judul, daerah, views FROM articles
                           WHERE status = 'publish' ORDER BY views DESC, id DESC LIMIT 6")->fetchAll();

// Gabungkan artikel terbaru & pesan masuk untuk panel filter (Semua / Tayang / Menunggu / Pesan)
$recentArt = $db->query("SELECT a.id, a.judul, a.daerah, a.status, a.created_at, u.nama penulis, u.foto
                         FROM articles a JOIN users u ON u.id = a.user_id
                         ORDER BY a.created_at DESC LIMIT 6")->fetchAll();
$recentMsg = $db->query('SELECT id, nama, email, pesan, created_at FROM messages ORDER BY created_at DESC LIMIT 4')->fetchAll();

$feedItems = [];
foreach ($recentArt as $a) {
    $feedItems[] = [
        'group'  => $a['status'], // publish | pending
        'avatar' => avatar_src($a['foto'], $a['penulis']),
        'who'    => $a['penulis'],
        'title'  => $a['judul'],
        'meta'   => $a['daerah'],
        'badge'  => status_badge($a['status']),
        'href'   => url('admin/artikel_form.php?id=' . (int)$a['id']),
        'date'   => $a['created_at'],
    ];
}
foreach ($recentMsg as $m) {
    $feedItems[] = [
        'group'  => 'pesan',
        'avatar' => avatar_src(null, $m['nama']),
        'who'    => $m['email'],
        'title'  => excerpt($m['pesan'], 48),
        'meta'   => $m['nama'],
        'badge'  => '<span class="badge badge-role">Pesan</span>',
        'href'   => url('admin/pesan.php'),
        'date'   => $m['created_at'],
    ];
}
usort($feedItems, fn($x, $y) => strcmp($y['date'], $x['date']));

$jenisColors = ['#1E5641', '#A9532F', '#D99B26', '#1C2536', '#4B304D'];

$pageTitle = 'Dashboard Laporan';
$activeMenu = 'a-dashboard';
$useChart = true;
require ROOT_PATH . '/includes/panel_header.php';
?>

<!-- Baris 1: 4 kartu KPI berwarna solid -->
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <a class="kpi-tile kpi-tile-sogan" href="<?= e(url('admin/artikel.php')) ?>">
      <span class="kpi-tile-label">Total Pembaca</span>
      <span class="kpi-tile-value"><?= number_format((int)$stat['total_views'], 0, ',', '.') ?></span>
      <span class="kpi-tile-sub"><?= $stat['komentar'] > 0 ? 'Rating ' . e($stat['avg_rating']) . '/5 · ' . (int)$stat['komentar'] . ' ulasan' : 'Pembaca artikel tayang' ?></span>
    </a>
  </div>
  <div class="col-6 col-xl-3">
    <a class="kpi-tile kpi-tile-daun" href="<?= e(url('admin/artikel.php')) ?>">
      <span class="kpi-tile-label">Artikel Resep</span>
      <span class="kpi-tile-value"><?= (int)$stat['artikel'] ?></span>
      <span class="kpi-tile-sub"><?= (int)$stat['publish'] ?> tayang<?= $stat['pending'] ? ' · ' . (int)$stat['pending'] . ' menunggu' : '' ?></span>
    </a>
  </div>
  <div class="col-6 col-xl-3">
    <a class="kpi-tile kpi-tile-nila" href="<?= e(url('admin/users.php')) ?>">
      <span class="kpi-tile-label">User Terdaftar</span>
      <span class="kpi-tile-value"><?= (int)$stat['users'] ?></span>
      <span class="kpi-tile-sub"><?= (int)$stat['aktif_users'] ?> aktif<?= $stat['nonaktif'] ? ' · ' . (int)$stat['nonaktif'] . ' nonaktif' : '' ?></span>
    </a>
  </div>
  <div class="col-6 col-xl-3">
    <a class="kpi-tile kpi-tile-manggis" href="<?= e(url('admin/galeri.php')) ?>">
      <span class="kpi-tile-label">Galeri &amp; Pesan</span>
      <span class="kpi-tile-value"><?= (int)$stat['foto'] ?></span>
      <span class="kpi-tile-sub">Foto galeri · <?= (int)$stat['pesan'] ?> pesan masuk</span>
    </a>
  </div>
</div>

<!-- Baris 2: Tren Bulanan (6) + Jenis Hidangan Doughnut (3) + Resep Terpopuler (3) -->
<div class="row g-3 g-lg-4 mb-4">
  <div class="col-xl-6">
    <section class="dash-card">
      <div class="dash-head">
        <h2>Tren Bulanan</h2>
        <div class="dash-legend" aria-hidden="true">
          <span><i class="dash-dot" style="background:#1C2536"></i>User</span>
          <span><i class="dash-dot" style="background:#A9532F"></i>Artikel</span>
          <span><i class="dash-dot" style="background:#4B304D"></i>Galeri</span>
        </div>
        <div class="dropdown">
          <button class="btn btn-pill-dark dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Export</button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="<?= e(url('admin/export.php?data=users&format=excel')) ?>"><i class="fa-solid fa-file-excel fa-fw me-2 text-success" aria-hidden="true"></i>User ke Excel</a></li>
            <li><a class="dropdown-item" href="<?= e(url('admin/export.php?data=articles&format=excel')) ?>"><i class="fa-solid fa-file-excel fa-fw me-2 text-success" aria-hidden="true"></i>Artikel ke Excel</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?= e(url('admin/export.php?data=users&format=pdf')) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-file-pdf fa-fw me-2 text-danger" aria-hidden="true"></i>User ke PDF</a></li>
            <li><a class="dropdown-item" href="<?= e(url('admin/export.php?data=articles&format=pdf')) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-file-pdf fa-fw me-2 text-danger" aria-hidden="true"></i>Artikel ke PDF</a></li>
          </ul>
        </div>
      </div>
      <div class="chart-box flex-fill">
        <canvas id="chartTren" role="img" aria-label="Grafik batang berkelompok jumlah user, artikel, dan galeri dalam 7 bulan terakhir"></canvas>
      </div>
    </section>
  </div>

  <div class="col-md-6 col-xl-3">
    <section class="dash-card">
      <div class="dash-head">
        <h2>Jenis Hidangan</h2>
        <a class="btn btn-pill-dark" href="<?= e(url('admin/artikel.php')) ?>">Detail</a>
      </div>
      <?php if ($perJenis): ?>
        <div class="doughnut-wrap">
          <div class="chart-box-sm"><canvas id="chartJenis" role="img" aria-label="Diagram donat sebaran artikel menurut jenis hidangan"></canvas></div>
          <div class="doughnut-center">
            <strong><?= $totalJenis ?></strong>
            <span>total resep</span>
          </div>
        </div>
        <ul class="legend-grid mt-auto">
          <?php foreach ($perJenis as $i => $j):
              $col = $jenisColors[$i % count($jenisColors)]; ?>
            <li title="<?= e($j['label']) ?>: <?= (int)$j['n'] ?>">
              <span class="dash-dot" style="background:<?= $col ?>" aria-hidden="true"></span>
              <span class="text-truncate"><?= e($j['label']) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="text-muted-np small my-auto">Belum ada artikel.</p>
      <?php endif; ?>
    </section>
  </div>

  <div class="col-md-6 col-xl-3">
    <section class="dash-card">
      <div class="dash-head">
        <h2>Resep Terpopuler</h2>
      </div>
      <?php if ($topArticles): ?>
        <ul class="tx-list">
          <?php foreach ($topArticles as $a): ?>
            <li class="tx-row">
              <a class="tx-title text-truncate" href="<?= e(url('artikel_detail.php?id=' . (int)$a['id'])) ?>"><?= e($a['judul']) ?></a>
              <span class="tx-pill"><?= e($a['daerah']) ?></span>
              <span class="tx-val"><?= number_format((int)$a['views'], 0, ',', '.') ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="text-muted-np small my-auto">Belum ada resep tayang.</p>
      <?php endif; ?>
      <a class="btn btn-accent w-100 mt-auto" href="<?= e(url('admin/artikel.php')) ?>">Lihat semua resep</a>
    </section>
  </div>
</div>

<!-- Baris 3: Aktivitas Artikel & Pesan dengan filter pill (6) + Sebaran Daerah (6) -->
<div class="row g-3 g-lg-4">
  <div class="col-xl-6">
    <section class="dash-card">
      <div class="dash-head">
        <h2>Aktivitas &amp; Moderasi</h2>
        <a class="btn btn-pill-dark" href="<?= e(url('admin/artikel_form.php')) ?>">+ Resep</a>
      </div>
      <div class="ticket-pills" role="tablist" aria-label="Saring aktivitas">
        <button type="button" class="ticket-pill active" data-feed-filter="all" aria-pressed="true">Semua</button>
        <button type="button" class="ticket-pill" data-feed-filter="publish" aria-pressed="false">Tayang</button>
        <button type="button" class="ticket-pill" data-feed-filter="pending" aria-pressed="false">Menunggu (<?= (int)$stat['pending'] ?>)</button>
        <button type="button" class="ticket-pill" data-feed-filter="pesan" aria-pressed="false">Pesan (<?= (int)$stat['pesan'] ?>)</button>
      </div>
      <div id="adminFeedList">
        <?php foreach (array_slice($feedItems, 0, 6) as $it): ?>
          <div class="ticket-row" data-feed-group="<?= e($it['group']) ?>">
            <img src="<?= e($it['avatar']) ?>" class="avatar-sm flex-shrink-0" alt="" width="30" height="30" loading="lazy">
            <div class="min-w-0 flex-fill">
              <a class="fw-medium text-body text-decoration-none d-block text-truncate" href="<?= e($it['href']) ?>"><?= e($it['title']) ?></a>
              <small class="text-muted-np d-block text-truncate"><?= e($it['who']) ?> · <?= e($it['meta']) ?></small>
            </div>
            <div class="flex-shrink-0"><?= $it['badge'] ?></div>
          </div>
        <?php endforeach; ?>
        <p id="adminFeedEmpty" class="text-muted-np small mb-0 py-3 d-none">Tidak ada data pada filter ini.</p>
      </div>
    </section>
  </div>

  <div class="col-xl-6">
    <section class="dash-card">
      <div class="dash-head">
        <h2>Sebaran Daerah</h2>
        <div class="dash-legend">
          <span><i class="dash-dot" style="background:#1C2536"></i><?= (int)$stat['daerah_aktif'] ?> daerah aktif</span>
          <span><i class="dash-dot" style="background:#E4E0D8"></i><?= max(0, count(DAERAH_LIST) - (int)$stat['daerah_aktif']) ?> belum terisi</span>
        </div>
      </div>
      <?php if ($perDaerah): ?>
        <div class="chart-box flex-fill">
          <canvas id="chartDaerah" role="img" aria-label="Grafik sebaran resep menurut daerah di Nusantara"></canvas>
        </div>
      <?php else: ?>
        <p class="text-muted-np small my-auto">Belum ada resep yang terdokumentasi.</p>
      <?php endif; ?>
    </section>
  </div>
</div>

<?php
$chartData = json_encode([
    'tren'   => ['labels' => $trendLabels, 'users' => $trendUsers, 'art' => $trendArt, 'gal' => $trendGal],
    'jenis'  => ['labels' => array_column($perJenis, 'label'), 'data' => array_map('intval', array_column($perJenis, 'n')), 'colors' => $jenisColors],
    'daerah' => ['labels' => array_column($perDaerah, 'label'), 'data' => array_map('intval', array_column($perDaerah, 'n'))],
]);
$extraScripts = <<<HTML
<script>
(function () {
  const D = $chartData;
  const INK = '#5C6470', GRID = '#ECE8E1';
  Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif";
  Chart.defaults.color = INK;

  const elTren = document.getElementById('chartTren');
  if (elTren) {
    new Chart(elTren, {
      type: 'bar',
      data: {
        labels: D.tren.labels,
        datasets: [
          { label: 'User', data: D.tren.users, backgroundColor: '#1C2536', borderRadius: 4, maxBarThickness: 14 },
          { label: 'Artikel', data: D.tren.art, backgroundColor: '#A9532F', borderRadius: 4, maxBarThickness: 14 },
          { label: 'Galeri', data: D.tren.gal, backgroundColor: '#4B304D', borderRadius: 4, maxBarThickness: 14 },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: { backgroundColor: '#1C2536', padding: 10 },
        },
        scales: {
          y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: GRID }, border: { display: false } },
          x: { grid: { display: false }, border: { color: GRID } },
        },
      },
    });
  }

  const elJenis = document.getElementById('chartJenis');
  if (elJenis && D.jenis.data.length) {
    new Chart(elJenis, {
      type: 'doughnut',
      data: {
        labels: D.jenis.labels,
        datasets: [{
          data: D.jenis.data,
          backgroundColor: D.jenis.colors,
          borderColor: '#FFFFFF',
          borderWidth: 2,
          hoverOffset: 4,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '64%',
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: '#1C2536',
            padding: 10,
            callbacks: { label: c => ' ' + c.label + ': ' + c.parsed + ' resep' },
          },
        },
      },
    });
  }

  const elDaerah = document.getElementById('chartDaerah');
  if (elDaerah && D.daerah.data.length) {
    new Chart(elDaerah, {
      type: 'bar',
      data: {
        labels: D.daerah.labels,
        datasets: [{
          data: D.daerah.data,
          backgroundColor: '#1C2536',
          hoverBackgroundColor: '#A9532F',
          borderRadius: { topRight: 5, bottomRight: 5 },
          borderSkipped: false,
          maxBarThickness: 22,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: 'y',
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: '#1C2536',
            padding: 10,
            displayColors: false,
            callbacks: { label: c => c.parsed.x + ' artikel resep' },
          },
        },
        scales: {
          x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: GRID }, border: { display: false } },
          y: { grid: { display: false }, border: { color: GRID } },
        },
      },
    });
  }

  // Filter pill interaktif pada panel Aktivitas & Moderasi
  const pills = document.querySelectorAll('[data-feed-filter]');
  const rows  = document.querySelectorAll('#adminFeedList [data-feed-group]');
  const empty = document.getElementById('adminFeedEmpty');
  pills.forEach(btn => {
    btn.addEventListener('click', () => {
      const f = btn.dataset.feedFilter;
      pills.forEach(p => {
        const on = p === btn;
        p.classList.toggle('active', on);
        p.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
      let shown = 0;
      rows.forEach(r => {
        const match = f === 'all' || r.dataset.feedGroup === f;
        r.classList.toggle('d-none', !match);
        if (match) shown++;
      });
      if (empty) empty.classList.toggle('d-none', shown > 0);
    });
  });
})();
</script>
HTML;
require ROOT_PATH . '/includes/panel_footer.php';
