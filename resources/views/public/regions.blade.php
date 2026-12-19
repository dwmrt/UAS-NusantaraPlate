@extends('layouts.app')

@section('content')
<header class="page-head batik-motif">
  <div class="container">
    <h1>Peta rasa per daerah</h1>
    <p>Persebaran resep dan foto kuliner yang sudah terdokumentasi di setiap daerah. Daerah dengan bilah pendek masih menunggu kontribusi Anda.</p>
  </div>
</header>

<div class="container">
  <div class="row g-3 g-lg-4">
    @foreach (config('nusantara.daerah') as $d)
      @php
        $n = (int) ($art[$d]['n'] ?? 0);
        $g = (int) ($gal[$d] ?? 0);
        $contoh = $n ? array_slice(explode('||', $art[$d]['judul']), 0, 3) : [];
      @endphp
      <div class="col-12 col-md-6 col-lg-4">
        <section class="region-card d-flex flex-column">
          <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
            <h2 class="h5 mb-0">{{ $d }}</h2>
            <small class="text-muted-np text-end">{{ $n }} resep · {{ $g }} foto</small>
          </div>
          <div class="region-bar mb-3" role="img" aria-label="{{ $n }} resep"><span style="width: {{ round($n / $max * 100) }}%"></span></div>
          @if ($contoh)
            <ul class="small ps-3 mb-3">
              @foreach ($contoh as $j)<li>{{ $j }}</li>@endforeach
            </ul>
          @else
            <p class="small text-muted-np mb-3">Belum ada resep dari daerah ini.</p>
          @endif
          <div class="d-flex gap-2 mt-auto">
            <a class="btn btn-sm btn-outline-np btn-tap flex-fill" href="{{ route('articles.index', ['daerah' => $d]) }}">Lihat resep</a>
            <a class="btn btn-sm btn-outline-np btn-tap flex-fill" href="{{ route('gallery', ['daerah' => $d]) }}">Lihat foto</a>
          </div>
        </section>
      </div>
    @endforeach
  </div>
</div>
@endsection
