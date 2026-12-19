@extends('layouts.app')

@section('content')
<section class="container py-5 text-center">
  <div class="np-card p-5 mx-auto" style="max-width:560px">
    <i class="fa-solid fa-ban fa-3x text-accent mb-3"></i>
    <h1 class="h3">403: Akses Ditolak</h1>
    <p class="text-muted-np">Halaman ini khusus untuk admin. Akun Anda tidak memiliki hak akses.</p>
    <a class="btn btn-accent" href="{{ route('user.dashboard') }}">Kembali ke Dashboard</a>
  </div>
</section>
@endsection
