@extends('layouts.panel')

@section('content')
@php use App\Support\Nusantara; @endphp
<section class="np-card">
  <div class="card-head">
    <h2>{{ count($rows) }} akun</h2>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-outline-np btn-sm btn-tap" href="{{ route('admin.export', ['data' => 'users', 'format' => 'excel']) }}"><i class="fa-solid fa-file-excel me-1" aria-hidden="true"></i>Excel</a>
      <a class="btn btn-outline-np btn-sm btn-tap" href="{{ route('admin.export', ['data' => 'users', 'format' => 'pdf']) }}" target="_blank" rel="noopener"><i class="fa-solid fa-file-pdf me-1" aria-hidden="true"></i>PDF</a>
      <a class="btn btn-accent btn-sm btn-tap" href="{{ route('admin.users.create') }}"><i class="fa-solid fa-user-plus me-1" aria-hidden="true"></i>Tambah User</a>
    </div>
  </div>
  <div class="table-responsive">
    <table class="table table-np js-datatable">
      <thead><tr><th>Nama</th><th>Email</th><th>Telepon</th><th>Role</th><th>Status</th><th>Konten</th><th>Daftar</th><th data-sort="false" class="text-end">Aksi</th></tr></thead>
      <tbody>
      @foreach ($rows as $u)
        @php $self = $u->id == $me->id; @endphp
        <tr>
          <td>
            <div class="d-flex align-items-center gap-2">
              <img src="{{ Nusantara::avatarSrc($u->foto, $u->nama) }}" class="avatar-sm" alt="" width="30" height="30">
              <span>{{ $u->nama }}@if ($self) <small class="text-accent">(Anda)</small>@endif<br><small class="text-muted-np">{{ '@' . $u->username }}</small></span>
            </div>
          </td>
          <td>{{ $u->email }}</td>
          <td class="text-nowrap">{{ $u->telp }}</td>
          <td>{!! $u->role === 'admin' ? '<strong>Admin</strong>' : 'User' !!}</td>
          <td>{!! Nusantara::statusBadge($u->status) !!}</td>
          <td class="text-nowrap small">{{ (int) $u->artikel }} resep · {{ (int) $u->foto }} foto</td>
          <td data-order="{{ $u->created_at }}" class="text-nowrap">{{ Nusantara::tanggal($u->created_at) }}</td>
          <td class="text-end text-nowrap">
            <a class="btn btn-sm btn-outline-np btn-tap" href="{{ route('admin.users.edit', $u->id) }}" aria-label="Edit {{ $u->nama }}"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
            @if (!$self)
              <form method="post" action="{{ route('admin.users.action') }}" class="d-inline js-confirm" data-icon="question"
                    data-title="{{ $u->status === 'aktif' ? 'Nonaktifkan akun ini?' : 'Aktifkan kembali akun ini?' }}"
                    data-message="{{ $u->status === 'aktif' ? $u->nama . ' tidak akan bisa login sampai diaktifkan lagi.' : $u->nama . ' bisa login kembali.' }}"
                    data-ok="{{ $u->status === 'aktif' ? 'Ya, nonaktifkan' : 'Ya, aktifkan' }}">
                @csrf
                <input type="hidden" name="action" value="status">
                <input type="hidden" name="id" value="{{ (int) $u->id }}">
                <button class="btn btn-sm btn-outline-np btn-tap" type="submit" aria-label="{{ $u->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }} {{ $u->nama }}">
                  <i class="fa-solid {{ $u->status === 'aktif' ? 'fa-user-lock' : 'fa-user-check' }}" aria-hidden="true"></i>
                </button>
              </form>
              <form method="post" action="{{ route('admin.users.action') }}" class="d-inline js-confirm" data-title="Hapus user ini?" data-message="Akun {{ $u->nama }} beserta {{ (int) $u->artikel }} resep dan {{ (int) $u->foto }} fotonya akan dihapus permanen.">
                @csrf
                <input type="hidden" name="action" value="hapus">
                <input type="hidden" name="id" value="{{ (int) $u->id }}">
                <button class="btn btn-sm btn-outline-np btn-tap text-danger" type="submit" aria-label="Hapus {{ $u->nama }}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
              </form>
            @endif
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
</section>
@endsection
