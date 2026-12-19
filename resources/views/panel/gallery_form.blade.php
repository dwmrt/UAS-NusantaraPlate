@extends('layouts.panel')

@section('content')
@php use App\Support\Nusantara; @endphp
<nav aria-label="breadcrumb"><ol class="breadcrumb small">
  <li class="breadcrumb-item"><a href="{{ $listUrl }}">{{ $adminScope ? 'Kelola Galeri' : 'Galeri Saya' }}</a></li>
  <li class="breadcrumb-item active" aria-current="page">{{ $pageTitle }}</li>
</ol></nav>

@if ($errorsMap)
  <div class="alert alert-danger np-alert" role="alert">Foto belum tersimpan. Periksa isian yang ditandai merah.</div>
@endif

<form method="post" action="{{ $formAction }}" enctype="multipart/form-data" class="js-validate form-column" novalidate>
  @csrf
  <div class="row g-4">
    <div class="col-12">
      <div class="np-card card-pad">
        <div class="row g-3">
          @if ($g && $adminScope)
            <p class="col-12 text-muted-np mb-0">Diunggah oleh <strong class="text-body">{{ $g->pengunggah }}</strong>, {{ Nusantara::tanggal($g->created_at) }}</p>
          @endif
          <div class="col-12 field">
            <label class="form-label" for="nama_makanan">Nama makanan</label>
            <input class="form-control{{ isset($errorsMap['nama_makanan']) ? ' is-invalid' : '' }}" id="nama_makanan" name="nama_makanan" value="{{ $d['nama_makanan'] }}" maxlength="100" placeholder="Contoh: Pempek Lenjer" required>
            <div class="invalid-feedback" data-for="nama_makanan">{{ $errorsMap['nama_makanan'] ?? '' }}</div>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="daerah">Daerah asal</label>
            <select class="form-select{{ isset($errorsMap['daerah']) ? ' is-invalid' : '' }}" id="daerah" name="daerah" required>{!! Nusantara::options(config('nusantara.daerah'), $d['daerah']) !!}</select>
            <div class="invalid-feedback" data-for="daerah">{{ $errorsMap['daerah'] ?? '' }}</div>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="kategori">Jenis makanan</label>
            <select class="form-select{{ isset($errorsMap['kategori']) ? ' is-invalid' : '' }}" id="kategori" name="kategori" required>{!! Nusantara::options(config('nusantara.kategori'), $d['kategori']) !!}</select>
            <div class="invalid-feedback" data-for="kategori">{{ $errorsMap['kategori'] ?? '' }}</div>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="deskripsi">Deskripsi</label>
            <textarea class="form-control{{ isset($errorsMap['deskripsi']) ? ' is-invalid' : '' }}" id="deskripsi" name="deskripsi" rows="5" placeholder="Ceritakan singkat tentang hidangan di foto" required>{{ $d['deskripsi'] }}</textarea>
            <div class="invalid-feedback" data-for="deskripsi">{{ $errorsMap['deskripsi'] ?? '' }}</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-12">
      <div class="np-card card-pad mb-4 field">
        <label class="form-label" for="file_foto">Foto makanan</label>
        <img id="fotoPreview" class="photo-preview wide mb-3 d-block" src="{{ Nusantara::imgSrc($g->file_foto ?? null, 'galeri', $d['nama_makanan'] ?: 'Foto galeri') }}" alt="Pratinjau foto" width="320" height="240">
        <input class="form-control{{ isset($errorsMap['file_foto']) ? ' is-invalid' : '' }}" id="file_foto" name="file_foto" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-preview="#fotoPreview"{!! $g ? '' : ' required' !!}>
        <div class="invalid-feedback" data-for="file_foto">{{ $errorsMap['file_foto'] ?? '' }}</div>
      </div>
      <div class="d-grid gap-2">
        <button class="btn btn-accent btn-lg" type="submit">{{ $g ? 'Simpan Perubahan' : 'Unggah ke Galeri' }}</button>
        <a class="btn btn-outline-np" href="{{ $listUrl }}">Batal</a>
      </div>
    </div>
  </div>
</form>
@endsection
