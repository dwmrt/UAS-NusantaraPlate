@extends('layouts.panel')

@section('content')
@php use App\Support\Nusantara; @endphp
<nav aria-label="breadcrumb"><ol class="breadcrumb small">
  <li class="breadcrumb-item"><a href="{{ route('admin.users') }}">Kelola User</a></li>
  <li class="breadcrumb-item active" aria-current="page">{{ $pageTitle }}</li>
</ol></nav>

@if ($errorsMap)
  <div class="alert alert-danger np-alert" role="alert">Data belum tersimpan. Periksa isian yang ditandai merah.</div>
@endif

<form method="post" action="{{ $u ? route('admin.users.update', $u->id) : route('admin.users.store') }}" enctype="multipart/form-data" class="np-card card-pad js-validate" novalidate style="max-width:640px">
  @csrf
  <div class="row g-3">
    <div class="col-12 field">
      <label class="form-label" for="nama">Nama lengkap</label>
      <input class="form-control{{ isset($errorsMap['nama']) ? ' is-invalid' : '' }}" id="nama" name="nama" value="{{ $d['nama'] }}" maxlength="100" placeholder="Nama lengkap sesuai identitas" required>
      <div class="invalid-feedback" data-for="nama">{{ $errorsMap['nama'] ?? '' }}</div>
    </div>
    <div class="col-12 field">
      <label class="form-label" for="username">Username</label>
      <input class="form-control{{ isset($errorsMap['username']) ? ' is-invalid' : '' }}" id="username" name="username" value="{{ $d['username'] }}" maxlength="20" placeholder="contoh_username" data-check-unique data-except="{{ $id }}" required>
      <div class="invalid-feedback" data-for="username">{{ $errorsMap['username'] ?? '' }}</div>
    </div>
    <div class="col-12 field">
      <label class="form-label" for="email">Email</label>
      <input class="form-control{{ isset($errorsMap['email']) ? ' is-invalid' : '' }}" id="email" name="email" type="email" value="{{ $d['email'] }}" placeholder="nama@domain.com" data-check-unique data-except="{{ $id }}" required>
      <div class="invalid-feedback" data-for="email">{{ $errorsMap['email'] ?? '' }}</div>
    </div>
    <div class="col-12 field">
      <label class="form-label" for="telp">Telepon</label>
      <input class="form-control{{ isset($errorsMap['telp']) ? ' is-invalid' : '' }}" id="telp" name="telp" value="{{ $d['telp'] }}" inputmode="tel" placeholder="081234567890" required>
      <div class="invalid-feedback" data-for="telp">{{ $errorsMap['telp'] ?? '' }}</div>
    </div>
    <div class="col-12 field">
      <label class="form-label" for="alamat">Domisili</label>
      <input class="form-control{{ isset($errorsMap['alamat']) ? ' is-invalid' : '' }}" id="alamat" name="alamat" value="{{ $d['alamat'] }}" autocomplete="address-level2" placeholder="Contoh: Kota Kediri, Jawa Timur" required>
      <div class="invalid-feedback" data-for="alamat">{{ $errorsMap['alamat'] ?? '' }}</div>
    </div>
    <div class="col-12 field">
      <label class="form-label" for="role">Role</label>
      <select class="form-select{{ isset($errorsMap['role']) ? ' is-invalid' : '' }}" id="role" name="role">{!! Nusantara::options(['user' => 'User (kontributor)', 'admin' => 'Admin'], $d['role'], 'Pilih role', true) !!}</select>
      <div class="invalid-feedback" data-for="role">{{ $errorsMap['role'] ?? '' }}</div>
    </div>
    <div class="col-12 field">
      <label class="form-label" for="status">Status akun</label>
      <select class="form-select{{ isset($errorsMap['status']) ? ' is-invalid' : '' }}" id="status" name="status">{!! Nusantara::options(['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif (tidak bisa login)'], $d['status'], 'Pilih status', true) !!}</select>
      <div class="invalid-feedback" data-for="status">{{ $errorsMap['status'] ?? '' }}</div>
    </div>
    <div class="col-12 field">
      <label class="form-label" for="password">{{ $u ? 'Password baru' : 'Password' }}</label>
      <input class="form-control{{ isset($errorsMap['password']) ? ' is-invalid' : '' }}" id="password" name="password" type="password" autocomplete="new-password" placeholder="{{ $u ? 'Kosongkan jika tidak diganti' : 'Minimal 8 karakter' }}"{!! $u ? ' data-optional' : ' required' !!}>
      <div class="invalid-feedback" data-for="password">{{ $errorsMap['password'] ?? '' }}</div>
    </div>
    <div class="col-12 field">
      <label class="form-label" for="password2">Ulangi password</label>
      <input class="form-control{{ isset($errorsMap['password2']) ? ' is-invalid' : '' }}" id="password2" name="password2" type="password" autocomplete="new-password" placeholder="Ulangi password yang sama">
      <div class="invalid-feedback" data-for="password2">{{ $errorsMap['password2'] ?? '' }}</div>
    </div>
    <div class="col-12 field">
      <span class="form-label d-block">Foto profil <span class="fw-normal text-muted-np">(opsional)</span></span>
      @include('partials.avatar_picker', ['fotoFile' => $u->foto ?? null, 'nama' => $d['nama'] ?: 'N P', 'errorsMap' => $errorsMap, 'allowDelete' => (bool) $u])
    </div>
    <div class="col-12 d-flex gap-2">
      <button class="btn btn-accent" type="submit">{{ $u ? 'Simpan Perubahan' : 'Tambah User' }}</button>
      <a class="btn btn-outline-np" href="{{ route('admin.users') }}">Batal</a>
    </div>
  </div>
</form>
@endsection
