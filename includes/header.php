<?php
/** Header publik. Variabel opsional: $pageTitle, $activeNav, $pageDesc */
$pageTitle = $pageTitle ?? 'Nusantara Plate';
$activeNav = $activeNav ?? '';
$u = current_user();
$nav = [
    'beranda' => ['index.php', 'Beranda'],
    'tentang' => ['tentang.php', 'Tentang Kami'],
    'galeri'  => ['galeri.php', 'Galeri'],
    'artikel' => ['artikel.php', 'Resep'],
    'daerah'  => ['daerah.php', 'Peta Rasa'],
    'kontak'  => ['kontak.php', 'Contact Us'],
];
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> · Nusantara Plate</title>
  <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/img/favicon.svg')) ?>?v=1">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= e(url('assets/img/favicon-32.png')) ?>?v=1">
  <link rel="apple-touch-icon" sizes="180x180" href="<?= e(url('assets/img/apple-touch-icon.png')) ?>?v=1">
  <meta name="theme-color" content="#1C2536">
  <meta name="description" content="<?= e($pageDesc ?? 'Portal dokumentasi resep dan cerita kuliner tradisional Nusantara.') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Berkshire+Swash&family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
  <?php if (!empty($useDataTables)): ?>
  <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
  <?php endif; ?>
  <link href="<?= e(url('assets/css/style.css')) ?>?v=19" rel="stylesheet">
  <script>window.NP_BASE = <?= json_encode(BASE_URL) ?>;</script>
  <script>
    // Sembunyikan judul & kartu sampai motion.js siap, supaya tidak berkedip.
    // Batas 3 detik: kalau CDN gagal, konten tetap tampil.
    if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
      document.documentElement.classList.add('motion-pending');
      setTimeout(function () { document.documentElement.classList.remove('motion-pending'); }, 3000);
    }
  </script>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="visually-hidden-focusable skip-link" href="#konten">Lewati ke konten</a>

<nav class="navbar navbar-expand-lg np-navbar sticky-top">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2" href="<?= e(url()) ?>">

      <span>Nusantara<span class="text-accent">Plate</span></span>
    </a>
    <div class="d-flex align-items-center gap-2 d-lg-none ms-auto">
      <?php if ($u): ?>
        <a class="btn btn-nav-user d-none d-md-inline-flex align-items-center gap-2" href="<?= e(url($u['role'] === 'admin' ? 'admin/index.php' : 'user/index.php')) ?>">
          <img src="<?= e(avatar_src($u['foto'], $u['nama'])) ?>" class="avatar-sm" alt="">
          <span><?= e(explode(' ', $u['nama'])[0]) ?></span>
        </a>
      <?php else: ?>
        <a class="btn btn-outline-light-np btn-sm d-none d-md-inline-flex align-items-center" href="<?= e(url('login.php')) ?>">Masuk</a>
        <a class="btn btn-accent btn-sm d-none d-md-inline-flex align-items-center" href="<?= e(url('register.php')) ?>">Daftar</a>
      <?php endif; ?>
      <button class="navbar-toggler d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#navUtama" aria-controls="navUtama" aria-label="Buka menu">
        <i class="fa-solid fa-bars" aria-hidden="true"></i>
        <span class="d-none d-md-inline small fw-medium">Menu</span>
      </button>
    </div>
    <div class="offcanvas-lg offcanvas-end np-drawer" tabindex="-1" id="navUtama" aria-labelledby="navUtamaLabel">
      <div class="offcanvas-header">
        <span class="navbar-brand mb-0" id="navUtamaLabel">Nusantara<span class="text-accent">Plate</span></span>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#navUtama" aria-label="Tutup menu"></button>
      </div>
      <div class="offcanvas-body align-items-lg-center">
        <ul class="navbar-nav mx-lg-auto">
          <?php foreach ($nav as $key => [$href, $label]): ?>
            <li class="nav-item">
              <a class="nav-link<?= $activeNav === $key ? ' active' : '' ?>" href="<?= e(url($href)) ?>"<?= $activeNav === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
            </li>
          <?php endforeach; ?>
        </ul>

        <?php if ($u): ?>
          <div class="dropdown d-none d-lg-block">
            <button class="btn btn-nav-user dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
              <img src="<?= e(avatar_src($u['foto'], $u['nama'])) ?>" class="avatar-sm" alt="">
              <span><?= e(explode(' ', $u['nama'])[0]) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
              <?php if ($u['role'] === 'admin'): ?>
                <li><a class="dropdown-item" href="<?= e(url('admin/index.php')) ?>"><i class="fa-solid fa-gauge me-2" aria-hidden="true"></i>Dashboard Admin</a></li>
              <?php endif; ?>
              <li><a class="dropdown-item" href="<?= e(url('user/index.php')) ?>"><i class="fa-solid fa-house-user me-2" aria-hidden="true"></i>Dashboard Saya</a></li>
              <li><a class="dropdown-item" href="<?= e(url('user/artikel.php')) ?>"><i class="fa-solid fa-book-open me-2" aria-hidden="true"></i>Resep Saya</a></li>
              <li><a class="dropdown-item" href="<?= e(url('user/favorit.php')) ?>"><i class="fa-solid fa-heart me-2" aria-hidden="true"></i>Favorit</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item js-logout" href="<?= e(url('logout.php?token=' . csrf_token())) ?>"><i class="fa-solid fa-right-from-bracket me-2" aria-hidden="true"></i>Logout</a></li>
            </ul>
          </div>

          <div class="drawer-account d-lg-none">
            <div class="drawer-user">
              <img src="<?= e(avatar_src($u['foto'], $u['nama'])) ?>" class="avatar-sm flex-shrink-0" alt="">
              <div class="min-w-0">
                <div class="fw-semibold text-white text-truncate"><?= e($u['nama']) ?></div>
                <small class="text-white-50 d-block text-truncate">@<?= e($u['username']) ?></small>
              </div>
            </div>
            <div class="d-flex flex-column gap-1">
              <?php if ($u['role'] === 'admin'): ?>
                <a class="side-link" href="<?= e(url('admin/index.php')) ?>"><i class="fa-solid fa-gauge fa-fw" aria-hidden="true"></i><span>Dashboard Admin</span></a>
              <?php endif; ?>
              <a class="side-link" href="<?= e(url('user/index.php')) ?>"><i class="fa-solid fa-house-user fa-fw" aria-hidden="true"></i><span>Dashboard Saya</span></a>
              <a class="side-link" href="<?= e(url('user/artikel.php')) ?>"><i class="fa-solid fa-book-open fa-fw" aria-hidden="true"></i><span>Resep Saya</span></a>
              <a class="side-link" href="<?= e(url('user/favorit.php')) ?>"><i class="fa-solid fa-heart fa-fw" aria-hidden="true"></i><span>Favorit</span></a>
              <a class="side-link js-logout" href="<?= e(url('logout.php?token=' . csrf_token())) ?>"><i class="fa-solid fa-right-from-bracket fa-fw" aria-hidden="true"></i><span>Logout</span></a>
            </div>
          </div>
        <?php else: ?>
          <div class="d-flex flex-column flex-lg-row gap-2 align-items-stretch align-items-lg-center mt-4 mt-lg-0 pt-3 pt-lg-0 drawer-guest d-md-none d-lg-flex">
            <a class="btn btn-outline-light-np" href="<?= e(url('login.php')) ?>">Masuk</a>
            <a class="btn btn-accent" href="<?= e(url('register.php')) ?>">Daftar</a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<main id="konten">
<?php $flashes = get_flashes(); if ($flashes): ?>
  <div class="container pt-3">
    <?php foreach ($flashes as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show np-alert" role="alert">
        <?= e($f['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
