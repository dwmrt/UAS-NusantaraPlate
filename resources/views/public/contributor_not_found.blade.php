@extends('layouts.app')

@section('content')
<div class="container py-5">
  <div class="empty-state np-card mx-auto" style="max-width:560px">
    <i class="fa-solid fa-user-slash" aria-hidden="true"></i>
    <h1 class="h4 text-body">Kontributor tidak ditemukan</h1>
    <p class="mb-4">Profil kontributor yang Anda cari tidak tersedia atau akunnya sedang tidak aktif.</p>
    <div class="d-flex flex-wrap justify-content-center gap-2">
      <a class="btn btn-accent" href="{{ route('articles.index') }}">Jelajahi Resep</a>
      <a class="btn btn-outline-np" href="{{ route('home') }}">Kembali ke Beranda</a>
    </div>
  </div>
</div>
@endsection
