@extends('layouts.app')

@section('content')
@php use App\Support\Nusantara; @endphp

<header class="page-head batik-motif">
  <div class="container">
    <nav aria-label="breadcrumb" class="mb-3">
      <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
        <li class="breadcrumb-item"><a href="{{ route('articles.index') }}">Resep</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ '@' . $person->username }}</li>
      </ol>
    </nav>

    <div class="contributor-hero d-flex flex-column flex-md-row align-items-start align-items-md-center gap-4">
      <img
        src="{{ Nusantara::avatarSrc($person->foto, $person->nama) }}"
        alt="Foto profil {{ $person->nama }}"
        class="contributor-avatar flex-shrink-0"
        width="96"
        height="96"
      >
      <div class="flex-fill min-w-0">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
          <h1 class="h2 mb-0">{{ $person->nama }}</h1>
          @if ($person->role === 'admin')
            <span class="badge badge-daerah">Editor Portal</span>
          @else
            <span class="badge badge-jenis">Kontributor</span>
          @endif
        </div>
        <p class="small text-muted-np mb-3">
          <span>{{ '@' . $person->username }}</span>
          @if (!empty($person->alamat))
            <span> · <i class="fa-solid fa-location-dot me-1" aria-hidden="true"></i>{{ $person->alamat }}</span>
          @endif
          <span> · Bergabung {{ Nusantara::tanggal($person->created_at) }}</span>
        </p>
        <div class="contributor-stats d-flex flex-wrap gap-3 gap-md-4">
          <div class="contributor-stat">
            <strong>{{ count($articles) }}</strong>
            <span>Resep tayang</span>
          </div>
          <div class="contributor-stat">
            <strong>{{ count($galleries) }}</strong>
            <span>Foto galeri</span>
          </div>
          <div class="contributor-stat">
            <strong>{{ number_format($totalViews, 0, ',', '.') }}</strong>
            <span>Total pembaca</span>
          </div>
          @if ($regions)
            <div class="contributor-stat">
              <strong>{{ count($regions) }}</strong>
              <span>Daerah didokumentasikan</span>
            </div>
          @endif
        </div>
      </div>
    </div>
  </div>
</header>

<div class="container">
  {{-- Koleksi Resep Kontributor --}}
  <section class="mb-5" aria-labelledby="headingResepKontributor">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
      <div>
        <h2 class="h4 mb-1" id="headingResepKontributor">Resep karya {{ $person->nama }}</h2>
        <p class="small text-muted-np mb-0">
          {{ count($articles) }} resep tradisional yang sudah diterbitkan.
        </p>
      </div>
      <a class="btn btn-sm btn-outline-np" href="{{ route('articles.index') }}">Jelajahi semua resep</a>
    </div>

    @if ($articles)
      <div class="row g-3 g-lg-4">
        @foreach ($articles as $a)
          <div class="col-12 col-md-6 col-lg-4">
            @include('partials.recipe_card', ['a' => $a, 'headingTag' => 'h3'])
          </div>
        @endforeach
      </div>
    @else
      <div class="empty-state np-card">
        <i class="fa-solid fa-book-open" aria-hidden="true"></i>
        <p class="h5 text-body">Belum ada resep yang diterbitkan.</p>
        <p class="mb-0">Kontributor ini belum mempublikasikan resep kuliner.</p>
      </div>
    @endif
  </section>

  {{-- Galeri Foto Kontributor --}}
  <section aria-labelledby="headingGaleriKontributor">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
      <div>
        <h2 class="h4 mb-1" id="headingGaleriKontributor">Foto galeri kiriman {{ $person->nama }}</h2>
        <p class="small text-muted-np mb-0">
          {{ count($galleries) }} foto hidangan tradisional yang dibagikan.
        </p>
      </div>
      <a class="btn btn-sm btn-outline-np" href="{{ route('gallery') }}">Lihat semua galeri</a>
    </div>

    @if ($galleries)
      <div class="row g-3 g-lg-4">
        @foreach ($galleries as $g)
          <div class="col-6 col-lg-4">
            @include('partials.gallery_item', ['g' => $g])
          </div>
        @endforeach
      </div>
    @else
      <div class="empty-state np-card">
        <i class="fa-solid fa-images" aria-hidden="true"></i>
        <p class="h5 text-body">Belum ada foto galeri.</p>
        <p class="mb-0">Kontributor ini belum mengunggah foto hidangan.</p>
      </div>
    @endif
  </section>
</div>

@include('partials.lightbox_modal')
@endsection
