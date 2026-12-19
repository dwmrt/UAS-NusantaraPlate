@extends('layouts.app')

@php
  $pageTitle = '419 · Sesi Halaman Kedaluwarsa';
@endphp

@section('content')
<section class="container py-5">
  <div class="np-card p-4 p-md-5 mx-auto text-center" style="max-width:580px">
    <div class="small fw-semibold text-uppercase text-accent mb-2" style="letter-spacing:.08em">Kode 419</div>
    <i class="fa-solid fa-clock-rotate-left fa-3x text-accent mb-3" aria-hidden="true"></i>
    <h1 class="h3 mb-2">Sesi formulir kedaluwarsa</h1>
    <p class="text-muted-np mb-4">Halaman terlalu lama terbuka sebelum formulir dikirim. Muat ulang halaman lalu coba kirim kembali.</p>
    <div class="d-flex flex-wrap justify-content-center gap-2">
      <a class="btn btn-accent" href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}">Kembali &amp; Muat Ulang</a>
      <a class="btn btn-outline-np" href="{{ route('home') }}">Ke Beranda</a>
    </div>
  </div>
</section>
@endsection
