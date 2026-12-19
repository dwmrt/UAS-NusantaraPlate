@extends('layouts.app')

@section('content')
@php use App\Support\Nusantara; @endphp
<header class="page-head batik-motif">
  <div class="container">
    <h1>Galeri makanan khas daerah</h1>
    <p>Foto hidangan tradisional kiriman anggota. Klik foto untuk melihat ukuran besar beserta ceritanya.</p>
  </div>
</header>

<div class="container">
  <form class="filter-bar row g-2 align-items-end" method="get" role="search">
    <div class="col-12 col-lg-4">
      <label class="form-label" for="gq">Nama makanan</label>
      <input class="form-control" id="gq" type="search" name="q" value="{{ $q }}" placeholder="Misal: papeda">
    </div>
    <div class="col-6 col-lg-3">
      <label class="form-label" for="gd">Daerah</label>
      <select class="form-select" id="gd" name="daerah">{!! Nusantara::options(config('nusantara.daerah'), $daerah, 'Semua daerah') !!}</select>
    </div>
    <div class="col-6 col-lg-3">
      <label class="form-label" for="gk">Jenis</label>
      <select class="form-select" id="gk" name="kategori">{!! Nusantara::options(config('nusantara.kategori'), $kategori, 'Semua jenis') !!}</select>
    </div>
    <div class="col-12 col-lg-2 d-flex gap-2">
      <button class="btn btn-accent flex-fill" type="submit">Terapkan</button>
      @if ($q || $daerah || $kategori)
        <a class="btn btn-outline-np" href="{{ route('gallery') }}" aria-label="Hapus filter"><i class="fa-solid fa-xmark" aria-hidden="true"></i></a>
      @endif
    </div>
  </form>

  <p class="text-muted-np mb-3" aria-live="polite">{{ $total }} foto ditemukan.</p>

  <div data-skeleton-grid="gallery">
    @if ($rows)
      <div class="row g-3 g-lg-4 mb-4">
        @foreach ($rows as $g)
          <div class="col-6 col-lg-4">
            @include('partials.gallery_item', ['g' => $g])
          </div>
        @endforeach
      </div>
      {!! Nusantara::paginationLinks($page, $pages, $query) !!}
    @else
      <div class="empty-state np-card">
        <i class="fa-solid fa-images" aria-hidden="true"></i>
        <p class="h5 text-body">Belum ada foto untuk filter ini.</p>
        <p class="mb-3">Coba pilih daerah atau jenis makanan lain.</p>
        <a class="btn btn-outline-np" href="{{ route('gallery') }}">Tampilkan semua foto</a>
      </div>
    @endif
  </div>
</div>
@include('partials.lightbox_modal')
@endsection
