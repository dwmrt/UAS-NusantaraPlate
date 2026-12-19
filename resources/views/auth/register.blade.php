@extends('layouts.app')

@section('content')
<section class="auth-wrap batik-motif">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-7 col-xl-6">
        <div class="auth-card">
          <h1 class="h2 mb-1">Daftar jadi kontributor</h1>
          <p class="text-muted-np mb-2">Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a>.</p>
          <p class="form-legend-wajib mb-4">Isian bertanda <span aria-hidden="true">*</span> wajib diisi.</p>

          @if ($errorsMap)
            <div class="alert alert-danger np-alert" role="alert">Pendaftaran belum berhasil. Periksa {{ count($errorsMap) }} isian yang ditandai merah di bawah.</div>
          @endif

          <form method="post" action="{{ route('register.post') }}" enctype="multipart/form-data" class="js-validate" novalidate>
            @csrf
            <div class="row g-3">
              <div class="col-12"><h2 class="form-section-title first">Data diri</h2></div>
              <div class="col-12 field">
                <label class="form-label" for="nama">Nama lengkap</label>
                <input class="form-control{{ isset($errorsMap['nama']) ? ' is-invalid' : '' }}" id="nama" name="nama" value="{{ $d['nama'] }}" autocomplete="name" maxlength="100" placeholder="Nama lengkap sesuai identitas" required>
                <div class="invalid-feedback" data-for="nama">{{ $errorsMap['nama'] ?? '' }}</div>
              </div>
              <div class="col-12 field">
                <label class="form-label" for="username">Username</label>
                <input class="form-control{{ isset($errorsMap['username']) ? ' is-invalid' : '' }}" id="username" name="username" value="{{ $d['username'] }}" maxlength="20" autocomplete="username" placeholder="contoh_username" data-check-unique required>
                <div class="invalid-feedback" data-for="username">{{ $errorsMap['username'] ?? '' }}</div>
              </div>
              <div class="col-12 field">
                <label class="form-label" for="alamat">Domisili</label>
                <input class="form-control{{ isset($errorsMap['alamat']) ? ' is-invalid' : '' }}" id="alamat" name="alamat" value="{{ $d['alamat'] }}" autocomplete="address-level2" placeholder="Contoh: Kota Kediri, Jawa Timur" required>
                <div class="invalid-feedback" data-for="alamat">{{ $errorsMap['alamat'] ?? '' }}</div>
              </div>
              <div class="col-12 field">
                <label class="form-label" for="telp">Nomor telepon</label>
                <input class="form-control{{ isset($errorsMap['telp']) ? ' is-invalid' : '' }}" id="telp" name="telp" value="{{ $d['telp'] }}" inputmode="tel" autocomplete="tel" placeholder="081234567890" required>
                <div class="invalid-feedback" data-for="telp">{{ $errorsMap['telp'] ?? '' }}</div>
              </div>
              <div class="col-12 field">
                <label class="form-label" for="email">Alamat email</label>
                <input class="form-control{{ isset($errorsMap['email']) ? ' is-invalid' : '' }}" id="email" name="email" type="email" value="{{ $d['email'] }}" autocomplete="email" placeholder="nama@domain.com" data-check-unique required>
                <div class="invalid-feedback" data-for="email">{{ $errorsMap['email'] ?? '' }}</div>
              </div>
              <div class="col-12"><h2 class="form-section-title">Keamanan akun</h2></div>
              <div class="col-12 field">
                <label class="form-label" for="password">Password</label>
                <div class="input-group has-validation">
                  <input class="form-control{{ isset($errorsMap['password']) ? ' is-invalid' : '' }}" id="password" name="password" type="password" autocomplete="new-password" placeholder="Minimal 8 karakter" required>
                  <button class="btn btn-toggle-pass" type="button" data-toggle-pass="#password" aria-label="Tampilkan password"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                  <div class="invalid-feedback" data-for="password">{{ $errorsMap['password'] ?? '' }}</div>
                </div>
              </div>
              <div class="col-12 field">
                <label class="form-label" for="password2">Konfirmasi password</label>
                <div class="input-group has-validation">
                  <input class="form-control{{ isset($errorsMap['password2']) ? ' is-invalid' : '' }}" id="password2" name="password2" type="password" autocomplete="new-password" placeholder="Ulangi password yang sama" required>
                  <button class="btn btn-toggle-pass" type="button" data-toggle-pass="#password2" aria-label="Tampilkan password"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                  <div class="invalid-feedback" data-for="password2">{{ $errorsMap['password2'] ?? '' }}</div>
                </div>
              </div>
              <div class="col-12"><h2 class="form-section-title">Foto &amp; verifikasi</h2></div>
              <div class="col-12 field">
                <span class="form-label d-block">Foto profil <span class="fw-normal text-muted-np">(opsional)</span></span>
                @include('partials.avatar_picker', ['fotoFile' => null, 'nama' => $d['nama'] ?: 'N P', 'errorsMap' => $errorsMap, 'allowDelete' => false])
              </div>
              <div class="col-12 field">
                @include('partials.captcha_field', ['errorsMap' => $errorsMap])
              </div>
              <div class="col-12 field">
                <div class="form-check">
                  <input class="form-check-input{{ isset($errorsMap['setuju']) ? ' is-invalid' : '' }}" type="checkbox" id="setuju" name="setuju" value="1"{{ $setuju ? ' checked' : '' }}>
                  <label class="form-check-label" for="setuju">Saya akan menulis resep dengan kata-kata sendiri, mencantumkan narasumber, dan hanya memakai foto sendiri atau foto bebas pakai.</label>
                  <div class="invalid-feedback" data-for="setuju">{{ $errorsMap['setuju'] ?? '' }}</div>
                </div>
              </div>
              <div class="col-12">
                <button class="btn btn-accent btn-lg w-100" type="submit">Buat Akun Kontributor</button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection
