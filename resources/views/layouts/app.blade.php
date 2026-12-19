@php
  use App\Support\Nusantara;
  use Illuminate\Support\Facades\Auth;

  $u = Auth::user();
  $activeNav = $activeNav ?? '';
  $pageTitle = $pageTitle ?? 'Nusantara Plate';
  $nav = [
      'beranda' => [route('home'), 'Beranda'],
      'tentang' => [route('about'), 'Tentang Kami'],
      'galeri'  => [route('gallery'), 'Galeri'],
      'artikel' => [route('articles.index'), 'Resep'],
      'daerah'  => [route('regions'), 'Peta Rasa'],
      'kontak'  => [route('contact'), 'Contact Us'],
  ];
  $flashes = Nusantara::getFlashes();
@endphp
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $pageTitle }} · Nusantara Plate</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('assets/img/favicon.svg') }}?v=5">
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/img/favicon-32.png') }}?v=5">
  <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/img/apple-touch-icon.png') }}?v=5">
  <meta name="theme-color" content="#2E1F1A">
  <meta name="description" content="{{ $pageDesc ?? 'Portal dokumentasi resep dan cerita kuliner tradisional Nusantara.' }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Berkshire+Swash&family=Lora:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
  @if (!empty($useDataTables))
  <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
  @endif
  <link href="{{ asset('assets/css/style.css') }}?v=39" rel="stylesheet">
  <script>window.NP_BASE = @json(rtrim(url('/'), '/'));</script>
  <script>
    if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
      document.documentElement.classList.add('motion-pending');
      setTimeout(function () { document.documentElement.classList.remove('motion-pending'); }, 3000);
    }
  </script>
</head>
<body class="{{ $bodyClass ?? '' }}">
<a class="visually-hidden-focusable skip-link" href="#konten">Lewati ke konten</a>

<nav class="navbar navbar-expand-lg np-navbar sticky-top">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('home') }}">
      <span>Nusantara<span class="text-accent">Plate</span></span>
    </a>
    <div class="d-flex align-items-center gap-2 d-lg-none ms-auto">
      @if ($u)
        <a class="btn btn-nav-user d-none d-md-inline-flex align-items-center gap-2" href="{{ $u->isAdmin() ? route('admin.dashboard') : route('user.dashboard') }}">
          <img src="{{ $u->avatarUrl() }}" class="avatar-sm" alt="">
          <span>{{ explode(' ', $u->nama)[0] }}</span>
        </a>
      @else
        <a class="btn btn-outline-light-np btn-sm d-none d-md-inline-flex align-items-center" href="{{ route('login') }}">Masuk</a>
        <a class="btn btn-accent btn-sm d-none d-md-inline-flex align-items-center" href="{{ route('register') }}">Daftar</a>
      @endif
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
          @foreach ($nav as $key => [$href, $label])
            <li class="nav-item">
              <a class="nav-link{{ $activeNav === $key ? ' active' : '' }}" href="{{ $href }}"{!! $activeNav === $key ? ' aria-current="page"' : '' !!}>{{ $label }}</a>
            </li>
          @endforeach
        </ul>

        @if ($u)
          <div class="dropdown d-none d-lg-block">
            <button class="btn btn-nav-user dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
              <img src="{{ $u->avatarUrl() }}" class="avatar-sm" alt="">
              <span>{{ explode(' ', $u->nama)[0] }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
              @if ($u->isAdmin())
                <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-gauge me-2" aria-hidden="true"></i>Dashboard Admin</a></li>
              @endif
              <li><a class="dropdown-item" href="{{ route('user.dashboard') }}"><i class="fa-solid fa-house-user me-2" aria-hidden="true"></i>Dashboard Saya</a></li>
              <li><a class="dropdown-item" href="{{ route('user.articles') }}"><i class="fa-solid fa-book-open me-2" aria-hidden="true"></i>Resep Saya</a></li>
              <li><a class="dropdown-item" href="{{ route('user.favorites') }}"><i class="fa-solid fa-heart me-2" aria-hidden="true"></i>Favorit</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item js-logout" href="{{ route('logout', ['token' => csrf_token()]) }}"><i class="fa-solid fa-right-from-bracket me-2" aria-hidden="true"></i>Logout</a></li>
            </ul>
          </div>

          <div class="drawer-account d-lg-none">
            <div class="drawer-user">
              <img src="{{ $u->avatarUrl() }}" class="avatar-sm flex-shrink-0" alt="">
              <div class="min-w-0">
                <div class="fw-semibold text-white text-truncate">{{ $u->nama }}</div>
                <small class="text-white-50 d-block text-truncate">{{ '@' . $u->username }}</small>
              </div>
            </div>
            <div class="d-flex flex-column gap-1">
              @if ($u->isAdmin())
                <a class="side-link" href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-gauge fa-fw" aria-hidden="true"></i><span>Dashboard Admin</span></a>
              @endif
              <a class="side-link" href="{{ route('user.dashboard') }}"><i class="fa-solid fa-house-user fa-fw" aria-hidden="true"></i><span>Dashboard Saya</span></a>
              <a class="side-link" href="{{ route('user.articles') }}"><i class="fa-solid fa-book-open fa-fw" aria-hidden="true"></i><span>Resep Saya</span></a>
              <a class="side-link" href="{{ route('user.favorites') }}"><i class="fa-solid fa-heart fa-fw" aria-hidden="true"></i><span>Favorit</span></a>
              <a class="side-link js-logout" href="{{ route('logout', ['token' => csrf_token()]) }}"><i class="fa-solid fa-right-from-bracket fa-fw" aria-hidden="true"></i><span>Logout</span></a>
            </div>
          </div>
        @else
          <div class="d-flex flex-column flex-lg-row gap-2 align-items-stretch align-items-lg-center mt-4 mt-lg-0 pt-3 pt-lg-0 drawer-guest d-md-none d-lg-flex">
            <a class="btn btn-outline-light-np" href="{{ route('login') }}">Masuk</a>
            <a class="btn btn-accent" href="{{ route('register') }}">Daftar</a>
          </div>
        @endif
      </div>
    </div>
  </div>
</nav>

<main id="konten">
@if ($flashes)
  <div class="container pt-3">
    @foreach ($flashes as $f)
      <div class="alert alert-{{ $f['type'] }} alert-dismissible fade show np-alert" role="alert">
        {{ $f['message'] }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
      </div>
    @endforeach
  </div>
@endif

@yield('content')
</main>

<footer class="np-footer mt-5">
  <div class="container position-relative py-5">
    <div class="row g-4">
      <div class="col-lg-5">
        <a class="navbar-brand d-inline-flex align-items-center gap-2 mb-3" href="{{ route('home') }}">
          <span>Nusantara<span class="text-accent">Plate</span></span>
        </a>
        <p class="footer-muted mb-0">Merawat resep dan cerita kuliner tradisional dari Sabang sampai Merauke, ditulis oleh anggota dari dapur keluarga masing-masing.</p>
      </div>
      <div class="col-6 col-lg-3">
        <h2 class="footer-title">Jelajahi</h2>
        <ul class="list-unstyled footer-links">
          <li><a href="{{ route('articles.index') }}">Resep Nusantara</a></li>
          <li><a href="{{ route('gallery') }}">Galeri Makanan</a></li>
          <li><a href="{{ route('regions') }}">Peta Rasa Daerah</a></li>
          <li><a href="{{ route('articles.index', ['urut' => 'populer']) }}">Resep Terpopuler</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-4">
        <h2 class="footer-title">Portal</h2>
        <ul class="list-unstyled footer-links">
          <li><a href="{{ route('about') }}">Tentang Kami</a></li>
          <li><a href="{{ route('contact') }}">Contact Us</a></li>
          @if (!$u)
            <li><a href="{{ route('register') }}">Jadi Kontributor</a></li>
          @endif
        </ul>
      </div>
    </div>
    <hr class="footer-rule">
    <p class="footer-muted small mb-0">&copy; {{ date('Y') }} Nusantara Plate · Proyek UAS Pemrograman Web.</p>
  </div>
</footer>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@if (!empty($useDataTables))
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
@endif
@if (!empty($useChart))
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
@endif
<script src="https://cdn.jsdelivr.net/npm/gsap@3.15.1/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.15.1/dist/ScrollTrigger.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/motion@15.0.2/dist/motion.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.3.30/dist/lenis.min.js"></script>
<script src="{{ asset('assets/js/app.js') }}?v=10"></script>
<script src="{{ asset('assets/js/motion.js') }}?v=2"></script>
@stack('scripts')
</body>
</html>
