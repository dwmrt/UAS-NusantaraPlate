<?php
require __DIR__ . '/../includes/init.php';
require_admin();

$stat = $db->query("SELECT
    (SELECT COUNT(*) FROM users) users,
    (SELECT COUNT(*) FROM users WHERE status = 'nonaktif') nonaktif,
    (SELECT COUNT(*) FROM articles) artikel,
    (SELECT COUNT(*) FROM articles WHERE status = 'pending') pending,
    (SELECT COUNT(*) FROM gallery) foto,
    (SELECT COUNT(*) FROM messages) pesan")->fetch();

// Pendaftar per bulan: 12 bulan terakhir, bulan tanpa pendaftar tetap ditampilkan (0)
$raw = $db->query("SELECT DATE_FORMAT(created_at, '%Y-%m') ym, COUNT(*) n FROM users
                   WHERE created_at >= DATE_FORMAT(NOW() - INTERVAL 11 MONTH, '%Y-%m-01') GROUP BY ym")->fetchAll(PDO::FETCH_KEY_PAIR);
$namaBulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$bulan = [];
for ($i = 11; $i >= 0; $i--) {
    $t = strtotime(date('Y-m-01') . " -$i month");
    $bulan[] = ['label' => $namaBulan[(int)date('n', $t)] . ' ' . date('y', $t), 'n' => (int)($raw[date('Y-m', $t)] ?? 0)];
}
$perDaerah = $db->query('SELECT daerah label, COUNT(*) n FROM articles GROUP BY daerah ORDER BY n DESC, daerah')->fetchAll();
$perJenis  = $db->query('SELECT kategori label, COUNT(*) n FROM articles GROUP BY kategori ORDER BY n DESC, kategori')->fetchAll();

$users = $db->query('SELECT id, nama, username, email, role, status, foto, created_at FROM users ORDER BY created_at DESC LIMIT 5')->fetchAll();
$articles = $db->query('SELECT a.id, a.judul, a.daerah, a.status, a.views, a.created_at, u.nama penulis FROM articles a JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC LIMIT 5')->fetchAll();

$pageTitle = 'Dashboard Laporan';
$activeMenu = 'a-dashboard';
$useChart = true;
require ROOT_PATH . '/includes/panel_header.php';

$cards = [
    ['users', 'fa-users', 'User terdaftar', $stat['nonaktif'] ? $stat['nonaktif'] . ' nonaktif' : '', 'admin/users.php', 'nila'],
    ['artikel', 'fa-book', 'Artikel resep', $stat['pending'] ? $stat['pending'] . ' menunggu persetujuan' : '', 'admin/artikel.php', ''],
    ['foto', 'fa-images', 'Foto galeri', '', 'admin/galeri.php', 'nila'],
    ['pesan', 'fa-envelope', 'Pesan masuk', '', 'admin/pesan.php', ''],
];

function chart_table(array $rows, string $kolom): string
{
    $h = '<details class="mt-2 small"><summary class="text-muted-np">Lihat sebagai tabel</summary><table class="table table-sm table-np mt-2"><thead><tr><th>'
       . e($kolom) . '</th><th class="text-end">Jumlah</th></tr></thead><tbody>';
    foreach ($rows as $r) $h .= '<tr><td>' . e($r['label']) . '</td><td class="text-end">' . (int)$r['n'] . '</td></tr>';
    return $h . '</tbody></table></details>';
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <p class="text-muted-np mb-0">Data per <?= tanggal(date('Y-m-d H:i:s'), true) ?> WIB</p>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-outline-np btn-sm btn-tap" href="<?= e(url('admin/export.php?data=users&format=excel')) ?>"><i class="fa-solid fa-file-excel me-1" aria-hidden="true"></i>User ke Excel</a>
    <a class="btn btn-outline-np btn-sm btn-tap" href="<?= e(url('admin/export.php?data=articles&format=excel')) ?>"><i class="fa-solid fa-file-excel me-1" aria-hidden="true"></i>Artikel ke Excel</a>
    <a class="btn btn-outline-np btn-sm btn-tap" href="<?= e(url('admin/export.php?data=users&format=pdf')) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-file-pdf me-1" aria-hidden="true"></i>User ke PDF</a>
    <a class="btn btn-outline-np btn-sm btn-tap" href="<?= e(url('admin/export.php?data=articles&format=pdf')) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-file-pdf me-1" aria-hidden="true"></i>Artikel ke PDF</a>
  </div>
</div>

<div class="row g-3 mb-4">
  <?php foreach ($cards as [$key, $icon, $label, $note, $href, $tone]): ?>
    <div class="col-6 col-xl-3">
      <a class="stat-card text-decoration-none text-body" href="<?= e(url($href)) ?>">
        <span class="icon <?= $tone ?>"><i class="fa-solid <?= $icon ?>" aria-hidden="true"></i></span>
        <span class="min-w-0">
          <span class="value d-block"><?= (int)$stat[$key] ?></span>
          <span class="label d-block"><?= e($label) ?></span>
          <?php if ($note): ?><small class="text-accent d-block"><?= e($note) ?></small><?php endif; ?>
        </span>
      </a>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-4 mb-4">
  <div class="col-12">
    <section class="np-card card-pad">
      <h2 class="h5 mb-1">Pendaftar per bulan</h2>
      <p class="small text-muted-np mb-3">Jumlah akun baru, 12 bulan terakhir.</p>
      <div class="chart-box"><canvas id="chartBulan" role="img" aria-label="Grafik batang jumlah pendaftar per bulan selama 12 bulan terakhir"></canvas></div>
      <?= chart_table($bulan, 'Bulan') ?>
    </section>
  </div>
  <div class="col-lg-6">
    <section class="np-card card-pad h-100">
      <h2 class="h5 mb-1">Resep per daerah</h2>
      <p class="small text-muted-np mb-3">Semua artikel, termasuk yang menunggu persetujuan.</p>
      <?php if ($perDaerah): ?>
        <div class="chart-box"><canvas id="chartDaerah" role="img" aria-label="Grafik batang jumlah resep per daerah"></canvas></div>
        <?= chart_table($perDaerah, 'Daerah') ?>
      <?php else: ?><p class="text-muted-np">Belum ada artikel.</p><?php endif; ?>
    </section>
  </div>
  <div class="col-lg-6">
    <section class="np-card card-pad h-100">
      <h2 class="h5 mb-1">Artikel per jenis makanan</h2>
      <p class="small text-muted-np mb-3">Sebaran artikel menurut jenis.</p>
      <?php if ($perJenis): ?>
        <div class="chart-box"><canvas id="chartJenis" role="img" aria-label="Grafik batang jumlah artikel per jenis makanan"></canvas></div>
        <?= chart_table($perJenis, 'Jenis') ?>
      <?php else: ?><p class="text-muted-np">Belum ada artikel.</p><?php endif; ?>
    </section>
  </div>
</div>

<div class="row g-4">
  <div class="col-xl-6">
    <section class="np-card h-100">
      <div class="card-head"><h2>5 user terbaru</h2><a href="<?= e(url('admin/users.php')) ?>" class="small">Kelola user</a></div>
      <div class="table-responsive">
        <table class="table table-np">
          <thead><tr><th>Nama</th><th>Role</th><th>Status</th><th>Daftar</th></tr></thead>
          <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><div class="d-flex align-items-center gap-2"><img src="<?= e(avatar_src($u['foto'], $u['nama'])) ?>" class="avatar-sm" alt="" width="30" height="30"><span><?= e($u['nama']) ?><br><small class="text-muted-np">@<?= e($u['username']) ?></small></span></div></td>
              <td><?= $u['role'] === 'admin' ? 'Admin' : 'User' ?></td>
              <td><?= status_badge($u['status']) ?></td>
              <td class="text-nowrap"><?= tanggal($u['created_at']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
  <div class="col-xl-6">
    <section class="np-card h-100">
      <div class="card-head"><h2>5 artikel terbaru</h2><a href="<?= e(url('admin/artikel.php')) ?>" class="small">Kelola artikel</a></div>
      <div class="table-responsive">
        <table class="table table-np">
          <thead><tr><th>Judul</th><th>Penulis</th><th>Status</th><th class="text-end">Dibaca</th></tr></thead>
          <tbody>
          <?php foreach ($articles as $a): ?>
            <tr>
              <td><a href="<?= e(url('artikel_detail.php?id=' . $a['id'])) ?>"><?= e($a['judul']) ?></a><br><small class="text-muted-np"><?= e($a['daerah']) ?> · <?= tanggal($a['created_at']) ?></small></td>
              <td><?= e($a['penulis']) ?></td>
              <td><?= status_badge($a['status']) ?></td>
              <td class="text-end"><?= (int)$a['views'] ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</div>

<?php
$chartData = json_encode([
    'bulan'  => ['labels' => array_column($bulan, 'label'), 'data' => array_column($bulan, 'n')],
    'daerah' => ['labels' => array_column($perDaerah, 'label'), 'data' => array_map('intval', array_column($perDaerah, 'n'))],
    'jenis'  => ['labels' => array_column($perJenis, 'label'), 'data' => array_map('intval', array_column($perJenis, 'n'))],
]);
$extraScripts = <<<HTML
<script>
(function () {
  const D = $chartData;
  const INK = '#5C6470', GRID = '#E4E0D8';
  Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
  Chart.defaults.color = INK;
  const base = (horizontal) => ({
    responsive: true, maintainAspectRatio: false,
    indexAxis: horizontal ? 'y' : 'x',
    plugins: { legend: { display: false },
      tooltip: { backgroundColor: '#1C2536', padding: 10, displayColors: false,
                 callbacks: { label: c => c.parsed[horizontal ? 'x' : 'y'] + (horizontal ? ' artikel' : ' pendaftar') } } },
    scales: {
      [horizontal ? 'x' : 'y']: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: GRID }, border: { display: false } },
      [horizontal ? 'y' : 'x']: { grid: { display: false }, border: { color: GRID } },
    },
  });
  const bar = (id, d, color, horizontal) => {
    const el = document.getElementById(id);
    if (!el) return;
    new Chart(el, { type: 'bar', options: base(horizontal), data: { labels: d.labels, datasets: [{
      data: d.data, backgroundColor: color, hoverBackgroundColor: color + 'CC',
      borderRadius: horizontal ? { topRight: 4, bottomRight: 4 } : { topLeft: 4, topRight: 4 },
      borderSkipped: false, maxBarThickness: 28 }] } });
  };
  bar('chartBulan', D.bulan, '#1C2536', false);
  bar('chartDaerah', D.daerah, '#B85D3B', true);
  bar('chartJenis', D.jenis, '#B85D3B', true);
})();
</script>
HTML;
require ROOT_PATH . '/includes/panel_footer.php';
