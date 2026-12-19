@extends('layouts.app')

@section('content')
<div class="container py-5">
  <div class="empty-state np-card">
    <i class="fa-solid fa-bowl-food" aria-hidden="true"></i>
    <p class="h5 text-body">Resep tidak ditemukan.</p>
    <p class="mb-3">Mungkin resep sudah dihapus atau belum disetujui admin.</p>
    <a class="btn btn-accent" href="{{ route('articles.index') }}">Kembali ke daftar resep</a>
  </div>
</div>
@endsection
