@extends('layouts.app')

@section('content')
<section class="auth-wrap batik-motif">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-8 col-lg-5">
        <div class="auth-card">
          <h1 class="h2 mb-1">Masuk ke akun</h1>
          <p class="text-muted-np mb-4">Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a>.</p>
          @if ($error)
            <div class="alert alert-danger np-alert" role="alert">{{ $error }}</div>
          @endif
          <form method="post" action="{{ route('login.post') }}" class="js-validate" novalidate>
            @csrf
            <div class="mb-3 field">
              <label class="form-label" for="email">Email</label>
              <input class="form-control" id="email" name="email" type="email" value="{{ $email }}" autocomplete="email" placeholder="nama@domain.com" required autofocus>
              <div class="invalid-feedback" data-for="email"></div>
            </div>
            <div class="mb-4 field">
              <label class="form-label" for="password">Password</label>
              <div class="input-group has-validation">
                <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" placeholder="Password akun Anda" data-login required>
                <button class="btn btn-toggle-pass" type="button" data-toggle-pass="#password" aria-label="Tampilkan password"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                <div class="invalid-feedback" data-for="password"></div>
              </div>
            </div>
            <button class="btn btn-accent btn-lg w-100" type="submit">Masuk</button>
          </form>
          <p class="small text-muted-np mt-4 mb-0">Demi keamanan, login diblokir sementara setelah {{ config('nusantara.login_max_attempts', 5) }} kali salah, dan sesi berakhir otomatis setelah 30 menit tanpa aktivitas.</p>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection
