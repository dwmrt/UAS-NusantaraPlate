@extends('layouts.app')

@php
  $pageTitle = '403 · Akses Ditolak';
@endphp

@section('content')
<section class="container py-5">
  <div class="np-card p-4 p-md-5 mx-auto text-center" style="max-width:580px">
    <div class="small fw-semibold text-uppercase text-accent mb-2" style="letter-spacing:.08em">Kode 403</div>
    <i class="fa-solid fa-shield-halved fa-3x text-accent mb-3" aria-hidden="true"></i>
    <h1 class="h3 mb-2">Akses terbatas</h1>
    <p class="text-muted-np mb-4">Halaman ini khusus untuk administrator portal. Akun Anda tidak memiliki hak akses ke area ini.</p>
    <div class="d-flex flex-wrap justify-content-center gap-2">
      @if (auth()->check())
        <a class="btn btn-accent" href="{{ route('user.dashboard') }}">Kembali ke Dashboard</a>
      @else
        <a class="btn btn-accent" href="{{ route('login') }}">Masuk ke Akun</a>
      @endif
      <a class="btn btn-outline-np" href="{{ route('home') }}">Ke Beranda</a>
    </div>
  </div>
</section>
@endsection
