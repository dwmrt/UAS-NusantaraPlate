@extends('layouts.app')

@section('content')
<header class="page-head batik-motif">
  <div class="container">
    <h1>Hubungi kami</h1>
    <p>Punya pertanyaan, koreksi resep, atau laporan konten yang menyalin dari situs lain? Kirim pesan lewat formulir ini.</p>
  </div>
</header>

<div class="container">
  <div class="row g-4 g-lg-5">
    <div class="col-lg-7">
      <form method="post" action="{{ route('contact.send') }}" class="np-card p-4 p-lg-5 js-validate" novalidate>
        @csrf
        <p class="form-legend-wajib mb-3">Isian bertanda <span aria-hidden="true">*</span> wajib diisi.</p>
        <div class="row g-3">
          <div class="col-12 field">
            <label class="form-label" for="nama">Nama</label>
            <input class="form-control{{ isset($errorsMap['nama']) ? ' is-invalid' : '' }}" id="nama" name="nama" value="{{ $d['nama'] }}" autocomplete="name" maxlength="100" placeholder="Nama lengkap Anda" required>
            <div class="invalid-feedback" data-for="nama">{{ $errorsMap['nama'] ?? '' }}</div>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="email">Email</label>
            <input class="form-control{{ isset($errorsMap['email']) ? ' is-invalid' : '' }}" id="email" name="email" type="email" value="{{ $d['email'] }}" autocomplete="email" placeholder="nama@domain.com" required>
            <div class="invalid-feedback" data-for="email">{{ $errorsMap['email'] ?? '' }}</div>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="pesan">Pesan</label>
            <textarea class="form-control{{ isset($errorsMap['pesan']) ? ' is-invalid' : '' }}" id="pesan" name="pesan" rows="6" maxlength="2000" placeholder="Tulis pesan Anda, minimal 10 karakter" data-counter="#pesanCount" data-min="10" aria-describedby="hint-pesan" required>{{ $d['pesan'] }}</textarea>
            <div class="form-text text-end" id="hint-pesan"><span id="pesanCount"></span></div>
            <div class="invalid-feedback" data-for="pesan">{{ $errorsMap['pesan'] ?? '' }}</div>
          </div>
          <div class="col-12 field">
            @include('partials.captcha_field', ['errorsMap' => $errorsMap])
          </div>
          <div class="col-12">
            <button class="btn btn-accent px-4" type="submit">Kirim Pesan</button>
          </div>
        </div>
      </form>
    </div>
    <div class="col-lg-5">
      <div class="np-card p-4">
        <h2 class="h5">Yang bisa Anda kirimkan</h2>
        <ul class="text-muted-np mb-0 ps-3">
          <li class="mb-2">Koreksi takaran atau langkah pada resep tertentu (sertakan judul resepnya).</li>
          <li class="mb-2">Laporan konten yang menyalin teks atau foto dari situs lain.</li>
          <li class="mb-2">Masalah saat mendaftar, login, atau mengunggah foto.</li>
          <li>Usulan daerah atau jenis makanan baru.</li>
        </ul>
      </div>
    </div>
  </div>
</div>
@endsection
