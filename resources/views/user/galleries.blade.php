@extends('layouts.panel')

@section('content')
@php use App\Support\Nusantara; @endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <p class="text-muted-np mb-0">{{ count($rows) }} foto milik Anda</p>
  <a class="btn btn-accent" href="{{ route('user.galleries.create') }}"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Tambah Foto</a>
</div>
@if ($rows)
  <div class="row g-3 g-lg-4">
    @foreach ($rows as $g)
      <div class="col-sm-6 col-lg-4 col-xxl-3">
        <div class="np-card h-100 overflow-hidden d-flex flex-column">
          <img src="{{ Nusantara::imgSrc($g->file_foto, 'galeri', $g->nama_makanan) }}" alt="{{ $g->nama_makanan }}" width="400" height="300" style="aspect-ratio:4/3;object-fit:cover;width:100%;height:auto;display:block" loading="lazy">
          <div class="p-3 d-flex flex-column flex-fill">
            <h2 class="h6 mb-1">{{ $g->nama_makanan }}</h2>
            <small class="text-muted-np mb-2">{{ $g->daerah }} · {{ $g->kategori }}</small>
            <p class="small mb-3">{{ Nusantara::excerpt($g->deskripsi, 90) }}</p>
            <div class="d-flex gap-2 mt-auto">
              <a class="btn btn-sm btn-outline-np btn-tap flex-fill" href="{{ route('user.galleries.edit', $g->id) }}"><i class="fa-solid fa-pen me-1" aria-hidden="true"></i>Edit</a>
              <form method="post" action="{{ route('user.galleries.delete') }}" class="flex-fill js-confirm" data-title="Hapus foto ini?" data-message="Foto &quot;{{ $g->nama_makanan }}&quot; akan dihapus dari galeri.">
                @csrf
                <input type="hidden" name="id" value="{{ (int) $g->id }}">
                <button class="btn btn-sm btn-outline-np btn-tap text-danger w-100" type="submit"><i class="fa-solid fa-trash me-1" aria-hidden="true"></i>Hapus</button>
              </form>
            </div>
          </div>
        </div>
      </div>
    @endforeach
  </div>
@else
  <div class="empty-state np-card">
    <i class="fa-solid fa-camera-retro" aria-hidden="true"></i>
    <p class="h5 text-body">Galeri Anda masih kosong.</p>
    <p class="mb-3">Unggah foto makanan khas daerah hasil masakan atau jepretan Anda sendiri.</p>
    <a class="btn btn-accent" href="{{ route('user.galleries.create') }}">Unggah Foto Pertama</a>
  </div>
@endif
@endsection
