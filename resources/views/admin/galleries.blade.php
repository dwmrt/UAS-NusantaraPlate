@extends('layouts.panel')

@section('content')
@php use App\Support\Nusantara; @endphp
<section class="np-card">
  <div class="card-head">
    <h2>{{ count($rows) }} foto</h2>
    <a class="btn btn-accent btn-sm btn-tap" href="{{ route('admin.galleries.create') }}"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Tambah Foto</a>
  </div>
  <div class="table-responsive">
    <table class="table table-np js-datatable">
      <thead><tr><th data-sort="false">Foto</th><th>Nama makanan</th><th>Daerah</th><th>Jenis</th><th>Pengunggah</th><th>Tanggal</th><th data-sort="false" class="text-end">Aksi</th></tr></thead>
      <tbody>
      @foreach ($rows as $g)
        <tr>
          <td><img class="table-thumb" src="{{ Nusantara::imgSrc($g->file_foto, 'galeri', $g->nama_makanan) }}" alt="" width="56" height="44" loading="lazy"></td>
          <td>{{ $g->nama_makanan }}<br><small class="text-muted-np">{{ Nusantara::excerpt($g->deskripsi, 60) }}</small></td>
          <td>{{ $g->daerah }}</td>
          <td>{{ $g->kategori }}</td>
          <td>{{ $g->pengunggah }}</td>
          <td data-order="{{ $g->created_at }}" class="text-nowrap">{{ Nusantara::tanggal($g->created_at) }}</td>
          <td class="text-end text-nowrap">
            <a class="btn btn-sm btn-outline-np btn-tap" href="{{ route('admin.galleries.edit', $g->id) }}" aria-label="Edit {{ $g->nama_makanan }}"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
            <form method="post" action="{{ route('admin.galleries.delete') }}" class="d-inline js-confirm" data-title="Hapus foto ini?" data-message="Foto &quot;{{ $g->nama_makanan }}&quot; dari {{ $g->pengunggah }} akan dihapus permanen.">
              @csrf
              <input type="hidden" name="id" value="{{ (int) $g->id }}">
              <button class="btn btn-sm btn-outline-np btn-tap text-danger" type="submit" aria-label="Hapus {{ $g->nama_makanan }}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
            </form>
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
</section>
@endsection
