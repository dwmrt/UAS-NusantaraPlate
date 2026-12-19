@php
  use App\Support\Nusantara;
  $src = Nusantara::imgSrc($g->file_foto, 'galeri', $g->nama_makanan);
@endphp
<button type="button" class="gallery-item" data-bs-toggle="modal" data-bs-target="#lightbox"
        data-src="{{ $src }}" data-title="{{ $g->nama_makanan }}" data-desc="{{ $g->deskripsi }}"
        data-meta="{{ $g->daerah . ' · ' . $g->kategori . ' · oleh ' . ($g->pengunggah ?? '-') }}">
  <span class="gallery-media">
    <img src="{{ $src }}" alt="{{ $g->nama_makanan }}" width="400" height="400" loading="lazy">
  </span>
  <span class="caption d-block">
    <strong>{{ $g->nama_makanan }}</strong>
    <small>{{ $g->daerah }} · {{ $g->kategori }}</small>
  </span>
</button>
