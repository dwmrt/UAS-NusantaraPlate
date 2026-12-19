@extends('layouts.panel')

@section('content')
<form method="post" action="{{ route('user.profile.update') }}" enctype="multipart/form-data" class="js-validate form-column" novalidate>
  @csrf
  <div class="np-card card-pad">
    <div class="row g-4">
      <div class="col-12 field">
        <span class="form-label d-block">Foto profil</span>
        @include('partials.avatar_picker', ['fotoFile' => $me->foto, 'nama' => $me->nama, 'errorsMap' => $errorsMap, 'allowDelete' => true])
      </div>
      <div class="col-12">
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label" for="username">Username</label>
            <input class="form-control" id="username" value="{{ $me->username }}" disabled>
          </div>
          <div class="col-12">
            <label class="form-label" for="emailRo">Email</label>
            <input class="form-control" id="emailRo" value="{{ $me->email }}" disabled>
          </div>
          <p class="col-12 form-text mt-1">Username dan email tidak dapat diubah sendiri. <a href="{{ route('contact') }}">Hubungi admin</a> bila perlu.</p>
          <div class="col-12 field">
            <label class="form-label" for="nama">Nama lengkap</label>
            <input class="form-control{{ isset($errorsMap['nama']) ? ' is-invalid' : '' }}" id="nama" name="nama" value="{{ $d['nama'] }}" maxlength="100" autocomplete="name" placeholder="Nama lengkap sesuai identitas" required>
            <div class="invalid-feedback" data-for="nama">{{ $errorsMap['nama'] ?? '' }}</div>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="telp">Nomor telepon</label>
            <input class="form-control{{ isset($errorsMap['telp']) ? ' is-invalid' : '' }}" id="telp" name="telp" value="{{ $d['telp'] }}" inputmode="tel" autocomplete="tel" placeholder="081234567890" required>
            <div class="invalid-feedback" data-for="telp">{{ $errorsMap['telp'] ?? '' }}</div>
          </div>
          <div class="col-12 field">
            <label class="form-label" for="alamat">Domisili</label>
            <input class="form-control{{ isset($errorsMap['alamat']) ? ' is-invalid' : '' }}" id="alamat" name="alamat" value="{{ $d['alamat'] }}" autocomplete="address-level2" placeholder="Contoh: Kota Kediri, Jawa Timur" required>
            <div class="invalid-feedback" data-for="alamat">{{ $errorsMap['alamat'] ?? '' }}</div>
          </div>
          <div class="col-12 d-flex flex-wrap gap-2">
            <button class="btn btn-accent" type="submit">Simpan Profil</button>
            <a class="btn btn-outline-np" href="{{ route('user.password') }}">Ganti Password</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</form>
@endsection
