@extends('layouts.app')

@section('content')
@php use App\Support\Nusantara; @endphp
<header class="page-head batik-motif">
  <div class="container">
    <h1>{{ $urut === 'populer' ? 'Resep terpopuler' : 'Resep Nusantara' }}</h1>
    <p>Cari berdasarkan nama hidangan, bahan, atau saring menurut daerah dan jenis makanan.</p>
  </div>
</header>

<div class="container">
  <form class="filter-bar row g-2 align-items-end" method="get" role="search">
    <div class="col-12 col-lg-4">
      <label class="form-label" for="fq">Kata kunci</label>
      <input class="form-control" id="fq" type="search" name="q" value="{{ $q }}" placeholder="Misal: kluwek, soto, santan">
    </div>
    <div class="col-6 col-lg-3">
      <label class="form-label" for="fd">Daerah</label>
      <select class="form-select" id="fd" name="daerah">{!! Nusantara::options(config('nusantara.daerah'), $daerah, 'Semua daerah') !!}</select>
    </div>
    <div class="col-6 col-lg-2">
      <label class="form-label" for="fk">Jenis</label>
      <select class="form-select" id="fk" name="kategori">{!! Nusantara::options(config('nusantara.kategori'), $kategori, 'Semua jenis') !!}</select>
    </div>
    <div class="col-6 col-lg-1">
      <label class="form-label" for="fu">Urutan</label>
      <select class="form-select" id="fu" name="urut">
        <option value="terbaru">Terbaru</option>
        <option value="populer"{{ $urut === 'populer' ? ' selected' : '' }}>Populer</option>
      </select>
    </div>
    <div class="col-6 col-lg-2 d-flex gap-2">
      <button class="btn btn-accent flex-fill" type="submit">Terapkan</button>
      @if ($q || $daerah || $kategori || $urut !== 'terbaru')
        <a class="btn btn-outline-np" href="{{ route('articles.index') }}" aria-label="Hapus filter"><i class="fa-solid fa-xmark" aria-hidden="true"></i></a>
      @endif
    </div>
  </form>

  <p class="text-muted-np mb-3" aria-live="polite">{{ $total }} resep ditemukan{{ $q !== '' ? ' untuk "' . $q . '"' : '' }}.</p>

  <div data-skeleton-grid="recipe">
    @if ($rows)
      <div class="row g-4 mb-4">
        @foreach ($rows as $a)
          <div class="col-12 col-md-6 col-lg-4">
            @include('partials.recipe_card', ['a' => $a, 'headingTag' => 'h2'])
          </div>
        @endforeach
      </div>
      {!! Nusantara::paginationLinks($page, $pages, $query) !!}
    @else
      <div class="empty-state np-card">
        <i class="fa-solid fa-bowl-food" aria-hidden="true"></i>
        <p class="h5 text-body">Tidak ada resep yang cocok.</p>
        <p class="mb-3">Coba kata kunci lain atau hapus filter daerah dan jenis.</p>
        <a class="btn btn-outline-np" href="{{ route('articles.index') }}">Tampilkan semua resep</a>
      </div>
    @endif
  </div>
</div>
@endsection
