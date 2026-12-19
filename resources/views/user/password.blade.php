@extends('layouts.panel')

@section('content')
<form method="post" action="{{ route('user.password.update') }}" class="np-card card-pad js-validate" novalidate style="max-width:520px">
  @csrf
  @foreach ([
    ['password_lama', 'Password lama', 'current-password', 'Password yang dipakai saat ini'],
    ['password', 'Password baru', 'new-password', 'Minimal 8 karakter'],
    ['password2', 'Konfirmasi password baru', 'new-password', 'Ulangi password baru yang sama'],
  ] as [$name, $label, $auto, $placeholder])
    <div class="mb-3 field">
      <label class="form-label" for="{{ $name }}">{{ $label }}</label>
      <div class="input-group has-validation">
        <input class="form-control{{ isset($errorsMap[$name]) ? ' is-invalid' : '' }}" id="{{ $name }}" name="{{ $name }}" type="password" autocomplete="{{ $auto }}" placeholder="{{ $placeholder }}" required>
        <button class="btn btn-toggle-pass" type="button" data-toggle-pass="#{{ $name }}" aria-label="Tampilkan password"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
        <div class="invalid-feedback" data-for="{{ $name }}">{{ $errorsMap[$name] ?? '' }}</div>
      </div>
    </div>
  @endforeach
  <button class="btn btn-accent" type="submit">Simpan Password Baru</button>
</form>
@endsection
