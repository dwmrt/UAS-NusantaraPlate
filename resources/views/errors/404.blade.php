@extends('layouts.app')

@php
  $pageTitle = '404 · Halaman Tidak Ditemukan';
@endphp

@section('content')
<section class="container py-5">
  <div class="np-card p-4 p-md-5 mx-auto text-center" style="max-width:580px">
    <div class="small fw-semibold text-uppercase text-accent mb-2" style="letter-spacing:.08em">Kode 404</div>
    <i class="fa-solid fa-compass fa-3x text-accent mb-3" aria-hidden="true"></i>
    <h1 class="h3 mb-2">Halaman tidak ditemukan</h1>
    <p class="text-muted-np mb-4">Tautan yang Anda buka mungkin sudah dipindahkan, dihapus, atau alamatnya keliru ketik.</p>
    <div class="d-flex flex-wrap justify-content-center gap-2">
      <a class="btn btn-accent" href="{{ route('home') }}">Kembali ke Beranda</a>
      <a class="btn btn-outline-np" href="{{ route('articles.index') }}">Jelajahi Resep</a>
      <a class="btn btn-outline-np" href="{{ route('regions') }}">Peta Rasa</a>
    </div>
  </div>
</section>
@endsection
