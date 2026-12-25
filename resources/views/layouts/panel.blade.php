@php
  use App\Support\Nusantara;
  use Illuminate\Support\Facades\Auth;
  use Illuminate\Support\Facades\DB;

  $u = Auth::user();
  $activeMenu = $activeMenu ?? '';
  $pageTitle = $pageTitle ?? 'Dashboard';

  $menuAdmin = [
      'a-dashboard' => [route('admin.dashboard'), 'fa-chart-line', 'Dashboard Laporan'],
      'a-users'     => [route('admin.users'), 'fa-users', 'Kelola User'],
      'a-artikel'   => [route('admin.articles'), 'fa-book', 'Kelola Artikel'],
      'a-galeri'    => [route('admin.galleries'), 'fa-images', 'Kelola Galeri'],
      'a-pesan'     => [route('admin.messages'), 'fa-envelope', 'Pesan Masuk'],
  ];
  $menuUser = [
      'dashboard' => [route('user.dashboard'), 'fa-house-user', 'Dashboard Saya'],
      'artikel'   => [route('user.articles'), 'fa-book-open', 'Resep Saya'],
      'galeri'    => [route('user.galleries'), 'fa-camera-retro', 'Galeri Saya'],
      'favorit'   => [route('user.favorites'), 'fa-heart', 'Resep Favorit'],
      'profil'    => [route('user.profile'), 'fa-user-pen', 'Edit Profil'],
      'password'  => [route('user.password'), 'fa-key', 'Ganti Password'],
  ];
  $adminBadges = [];
  if ($u && $u->isAdmin()) {
      $ab = DB::selectOne("SELECT
          (SELECT COUNT(*) FROM articles WHERE status = 'pending') pending,
          (SELECT COUNT(*) FROM messages) pesan");
      if (!empty($ab->pending)) $adminBadges['a-artikel'] = (int) $ab->pending;
      if (!empty($ab->pesan))   $adminBadges['a-pesan']   = (int) $ab->pesan;
  }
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
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Berkshire+Swash&family=Lora:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
  @if (!empty($useDataTables))
  <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
  @endif
  <link href="{{ asset('assets/css/style.css') }}?v=40" rel="stylesheet">
  <script>window.NP_BASE = @json(rtrim(url('/'), '/'));</script>
</head>
<body class="panel-body">
<div class="panel-wrap">
  <aside class="offcanvas-lg offcanvas-start panel-side" tabindex="-1" id="sidebar" aria-label="Menu dashboard" data-lenis-prevent>
    <div class="offcanvas-header">
      <span class="side-brand">Nusantara<span class="text-accent">Plate</span></span>
      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column p-0 w-100">
      <a class="side-brand d-none d-lg-flex align-items-center gap-2" href="{{ route('home') }}">
        <span>Nusantara<span class="text-accent">Plate</span></span>
      </a>
      <div class="side-profile">
        <img src="{{ $u->avatarUrl() }}" alt="" class="avatar-md">
        <div class="min-w-0">
          <div class="fw-semibold text-truncate">{{ $u->nama }}</div>
          <span class="badge badge-role">{{ $u->isAdmin() ? 'Admin' : 'Kontributor' }}</span>
        </div>
      </div>
      <nav class="side-nav">
        @if ($u->isAdmin())
          <div class="side-heading">Administrasi</div>
          @foreach ($menuAdmin as $key => [$href, $icon, $label])
            @php $active = $activeMenu === $key; @endphp
            <a class="side-link{{ $active ? ' active' : '' }}" href="{{ $href }}"{!! $active ? ' aria-current="page"' : '' !!}>
              <i class="fa-solid {{ $icon }} fa-fw" aria-hidden="true"></i>
              <span class="flex-fill text-truncate">{{ $label }}</span>
              @if (!empty($adminBadges[$key]))
                <span class="side-badge">{{ $adminBadges[$key] }}</span>
              @endif
            </a>
          @endforeach
        @endif
        <div class="side-heading">Area Saya</div>
        @foreach ($menuUser as $key => [$href, $icon, $label])
          @php $active = $activeMenu === $key; @endphp
          <a class="side-link{{ $active ? ' active' : '' }}" href="{{ $href }}"{!! $active ? ' aria-current="page"' : '' !!}>
            <i class="fa-solid {{ $icon }} fa-fw" aria-hidden="true"></i>
            <span class="flex-fill text-truncate">{{ $label }}</span>
          </a>
        @endforeach
        <div class="side-heading">Portal</div>
        <a class="side-link" href="{{ route('home') }}"><i class="fa-solid fa-globe fa-fw"></i><span>Lihat Website</span></a>
        <a class="side-link js-logout" href="{{ route('logout', ['token' => csrf_token()]) }}"><i class="fa-solid fa-right-from-bracket fa-fw"></i><span>Logout</span></a>
      </nav>
    </div>
  </aside>

  <div class="panel-main">
    <header class="panel-top">
      <button class="btn btn-light-np d-lg-none btn-tap" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Buka menu">
        <i class="fa-solid fa-bars" aria-hidden="true"></i>
      </button>
      <div class="min-w-0">
        <h1 class="panel-title text-truncate">{{ $pageTitle }}</h1>
      </div>
      <div class="ms-auto d-flex align-items-center gap-2">
        <a class="btn btn-light-np d-none d-sm-inline-flex align-items-center gap-2" href="{{ route('home') }}"><i class="fa-solid fa-globe" aria-hidden="true"></i><span>Website</span></a>
        <a class="panel-user-chip d-none d-md-inline-flex align-items-center gap-2 text-decoration-none" href="{{ route('user.profile') }}" title="Edit Profil">
          <img src="{{ $u->avatarUrl() }}" alt="" class="avatar-sm" width="30" height="30">
          <span class="small fw-medium text-body">{{ explode(' ', $u->nama)[0] }}</span>
        </a>
      </div>
    </header>
    <div class="panel-content">
      @foreach ($flashes as $f)
        <div class="alert alert-{{ $f['type'] }} alert-dismissible fade show np-alert" role="alert">
          {{ $f['message'] }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endforeach

      @yield('content')
    </div>
  </div>
</div>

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
<script src="https://cdn.jsdelivr.net/npm/lenis@1.3.30/dist/lenis.min.js"></script>
<script src="{{ asset('assets/js/app.js') }}?v=14"></script>
<script src="{{ asset('assets/js/motion.js') }}?v=2"></script>
@stack('scripts')
</body>
</html>
