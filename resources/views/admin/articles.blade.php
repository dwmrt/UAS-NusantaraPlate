@extends('layouts.panel')

@section('content')
@php use App\Support\Nusantara; @endphp
@if (config('nusantara.moderasi_artikel'))
  <p class="text-muted-np">Moderasi aktif: artikel baru dari user berstatus <em>Menunggu</em> sampai Anda setujui.</p>
@endif

<section class="np-card">
  <div class="card-head">
    <div class="btn-group" role="group" aria-label="Saring status">
      <a class="btn btn-sm btn-outline-np btn-tap{{ $filter === '' ? ' active' : '' }}" href="{{ route('admin.articles') }}">Semua</a>
      <a class="btn btn-sm btn-outline-np btn-tap{{ $filter === 'publish' ? ' active' : '' }}" href="{{ route('admin.articles', ['status' => 'publish']) }}">Tayang</a>
      <a class="btn btn-sm btn-outline-np btn-tap{{ $filter === 'pending' ? ' active' : '' }}" href="{{ route('admin.articles', ['status' => 'pending']) }}">Menunggu ({{ $pending }})</a>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-outline-np btn-sm btn-tap" href="{{ route('admin.export', ['data' => 'articles', 'format' => 'excel']) }}"><i class="fa-solid fa-file-excel me-1" aria-hidden="true"></i>Excel</a>
      <a class="btn btn-outline-np btn-sm btn-tap" href="{{ route('admin.export', ['data' => 'articles', 'format' => 'pdf']) }}" target="_blank" rel="noopener"><i class="fa-solid fa-file-pdf me-1" aria-hidden="true"></i>PDF</a>
      <a class="btn btn-accent btn-sm btn-tap" href="{{ route('admin.articles.create') }}"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Tambah Artikel</a>
    </div>
  </div>
  <div class="table-responsive">
    <table class="table table-np js-datatable">
      <thead><tr><th data-sort="false">Foto</th><th>Judul</th><th>Penulis</th><th>Daerah</th><th>Jenis</th><th>Status</th><th>Dibaca</th><th>Tanggal</th><th data-sort="false" class="text-end">Aksi</th></tr></thead>
      <tbody>
      @foreach ($rows as $r)
        <tr>
          <td><img class="table-thumb" src="{{ Nusantara::imgSrc($r->gambar, 'artikel', $r->judul) }}" alt="" width="56" height="44" loading="lazy"></td>
          <td><a href="{{ route('articles.show', $r->id) }}">{{ $r->judul }}</a></td>
          <td>{{ $r->penulis }}</td>
          <td>{{ $r->daerah }}</td>
          <td>{{ $r->kategori }}</td>
          <td>{!! Nusantara::statusBadge($r->status) !!}</td>
          <td>{{ (int) $r->views }}</td>
          <td data-order="{{ $r->created_at }}" class="text-nowrap">{{ Nusantara::tanggal($r->created_at) }}</td>
          <td class="text-end text-nowrap">
            <form method="post" action="{{ route('admin.articles.action', $filter ? ['status' => $filter] : []) }}" class="d-inline">
              @csrf
              <input type="hidden" name="action" value="status">
              <input type="hidden" name="id" value="{{ (int) $r->id }}">
              <button class="btn btn-sm btn-outline-np btn-tap" type="submit" title="{{ $r->status === 'publish' ? 'Tarik ke Menunggu' : 'Setujui & tayangkan' }}" aria-label="{{ $r->status === 'publish' ? 'Tarik ke menunggu' : 'Setujui' }} {{ $r->judul }}">
                <i class="fa-solid {{ $r->status === 'publish' ? 'fa-eye-slash' : 'fa-check' }}" aria-hidden="true"></i>
              </button>
            </form>
            <a class="btn btn-sm btn-outline-np btn-tap" href="{{ route('admin.articles.edit', $r->id) }}" aria-label="Edit {{ $r->judul }}"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
            <form method="post" action="{{ route('admin.articles.action', $filter ? ['status' => $filter] : []) }}" class="d-inline js-confirm" data-title="Hapus artikel ini?" data-message="&quot;{{ $r->judul }}&quot; karya {{ $r->penulis }} akan dihapus permanen.">
              @csrf
              <input type="hidden" name="action" value="hapus">
              <input type="hidden" name="id" value="{{ (int) $r->id }}">
              <button class="btn btn-sm btn-outline-np btn-tap text-danger" type="submit" aria-label="Hapus {{ $r->judul }}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
            </form>
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
</section>
@endsection
