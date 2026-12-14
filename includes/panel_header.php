<?php
/** Layout dashboard user/admin. Variabel: $pageTitle, $activeMenu */
$u = current_user();
$activeMenu = $activeMenu ?? '';
$pageTitle = $pageTitle ?? 'Dashboard';

$menuAdmin = [
    'a-dashboard' => ['admin/index.php', 'fa-chart-line', 'Dashboard Laporan'],
    'a-users'     => ['admin/users.php', 'fa-users', 'Kelola User'],
    'a-artikel'   => ['admin/artikel.php', 'fa-book', 'Kelola Artikel'],
    'a-galeri'    => ['admin/galeri.php', 'fa-images', 'Kelola Galeri'],
    'a-pesan'     => ['admin/pesan.php', 'fa-envelope', 'Pesan Masuk'],
];
$menuUser = [
    'dashboard' => ['user/index.php', 'fa-house-user', 'Dashboard Saya'],
    'artikel'   => ['user/artikel.php', 'fa-book-open', 'Resep Saya'],
    'galeri'    => ['user/galeri.php', 'fa-camera-retro', 'Galeri Saya'],
    'favorit'   => ['user/favorit.php', 'fa-heart', 'Resep Favorit'],
    'profil'    => ['user/profil.php', 'fa-user-pen', 'Edit Profil'],
    'password'  => ['user/password.php', 'fa-key', 'Ganti Password'],
];
$adminBadges = [];
if ($u && $u['role'] === 'admin') {
    $ab = $db->query("SELECT
        (SELECT COUNT(*) FROM articles WHERE status = 'pending') pending,
        (SELECT COUNT(*) FROM messages) pesan")->fetch();
    if (!empty($ab['pending'])) $adminBadges['a-artikel'] = (int)$ab['pending'];
    if (!empty($ab['pesan']))   $adminBadges['a-pesan']   = (int)$ab['pesan'];
}
$bodyClass = 'panel-body';
$renderMenu = function (array $menu) use ($activeMenu, $adminBadges) {
    foreach ($menu as $key => [$href, $icon, $label]) {
        $active = $activeMenu === $key;
        $badge = !empty($adminBadges[$key]) ? '<span class="side-badge">' . (int)$adminBadges[$key] . '</span>' : '';
        echo '<a class="side-link' . ($active ? ' active' : '') . '" href="' . e(url($href)) . '"' . ($active ? ' aria-current="page"' : '') . '>'
           . '<i class="fa-solid ' . $icon . ' fa-fw" aria-hidden="true"></i><span class="flex-fill text-truncate">' . e($label) . '</span>' . $badge . '</a>';
    }
};
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> · Nusantara Plate</title>
  <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/img/favicon.svg')) ?>?v=5">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= e(url('assets/img/favicon-32.png')) ?>?v=5">
  <link rel="apple-touch-icon" sizes="180x180" href="<?= e(url('assets/img/apple-touch-icon.png')) ?>?v=5">
  <meta name="theme-color" content="#2E1F1A">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Berkshire+Swash&family=Lora:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
  <?php if (!empty($useDataTables)): ?>
  <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
  <?php endif; ?>
  <link href="<?= e(url('assets/css/style.css')) ?>?v=33" rel="stylesheet">
  <script>window.NP_BASE = <?= json_encode(BASE_URL) ?>;</script>
</head>
<body class="panel-body">
<div class="panel-wrap">
  <aside class="offcanvas-lg offcanvas-start panel-side" tabindex="-1" id="sidebar" aria-label="Menu dashboard" data-lenis-prevent>
    <div class="offcanvas-header">
      <span class="side-brand">Nusantara<span class="text-accent">Plate</span></span>
      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column p-0 w-100">
      <a class="side-brand d-none d-lg-flex align-items-center gap-2" href="<?= e(url()) ?>">

        <span>Nusantara<span class="text-accent">Plate</span></span>
      </a>
      <div class="side-profile">
        <img src="<?= e(avatar_src($u['foto'], $u['nama'])) ?>" alt="" class="avatar-md">
        <div class="min-w-0">
          <div class="fw-semibold text-truncate"><?= e($u['nama']) ?></div>
          <span class="badge badge-role"><?= $u['role'] === 'admin' ? 'Admin' : 'Kontributor' ?></span>
        </div>
      </div>
      <nav class="side-nav">
        <?php if ($u['role'] === 'admin'): ?>
          <div class="side-heading">Administrasi</div>
          <?php $renderMenu($menuAdmin); ?>
        <?php endif; ?>
        <div class="side-heading">Area Saya</div>
        <?php $renderMenu($menuUser); ?>
        <div class="side-heading">Portal</div>
        <a class="side-link" href="<?= e(url()) ?>"><i class="fa-solid fa-globe fa-fw"></i><span>Lihat Website</span></a>
        <a class="side-link js-logout" href="<?= e(url('logout.php?token=' . csrf_token())) ?>"><i class="fa-solid fa-right-from-bracket fa-fw"></i><span>Logout</span></a>
      </nav>
    </div>
  </aside>

  <div class="panel-main">
    <header class="panel-top">
      <button class="btn btn-light-np d-lg-none btn-tap" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Buka menu">
        <i class="fa-solid fa-bars" aria-hidden="true"></i>
      </button>
      <div class="min-w-0">
        <h1 class="panel-title text-truncate"><?= e($pageTitle) ?></h1>
      </div>
      <div class="ms-auto d-flex align-items-center gap-2">
        <a class="btn btn-light-np d-none d-sm-inline-flex align-items-center gap-2" href="<?= e(url()) ?>"><i class="fa-solid fa-globe" aria-hidden="true"></i><span>Website</span></a>
        <a class="panel-user-chip d-none d-md-inline-flex align-items-center gap-2 text-decoration-none" href="<?= e(url('user/profil.php')) ?>" title="Edit Profil">
          <img src="<?= e(avatar_src($u['foto'], $u['nama'])) ?>" alt="" class="avatar-sm" width="30" height="30">
          <span class="small fw-medium text-body"><?= e(explode(' ', $u['nama'])[0]) ?></span>
        </a>
      </div>
    </header>
    <div class="panel-content">
      <?php foreach (get_flashes() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show np-alert" role="alert">
          <?= e($f['message']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      <?php endforeach; ?>
