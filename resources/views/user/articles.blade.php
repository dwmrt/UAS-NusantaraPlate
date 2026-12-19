@extends('layouts.panel')

@section('content')
@php use App\Support\Nusantara; @endphp
<section class="np-card">
  <div class="card-head">
    <h2>{{ count($rows) }} resep</h2>
    <a class="btn btn-accent" href="{{ route('user.articles.create') }}"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Tulis Resep Baru</a>
  </div>
  @if ($rows)
    <div class="table-responsive">
      <table class="table table-np js-datatable">
        <thead><tr><th data-sort="false">Foto</th><th>Judul</th><th>Daerah</th><th>Jenis</th><th>Status</th><th>Dibaca</th><th>Tanggal</th><th data-sort="false" class="text-end">Aksi</th></tr></thead>
        <tbody>
          @foreach ($rows as $r)
            <tr>
              <td><img class="table-thumb" src="{{ Nusantara::imgSrc($r->gambar, 'artikel', $r->judul) }}" alt="" width="56" height="44" loading="lazy"></td>
              <td><a href="{{ route('articles.show', $r->id) }}">{{ $r->judul }}</a><br><small class="text-muted-np">{{ (int) $r->komentar }} komentar</small></td>
              <td>{{ $r->daerah }}</td>
              <td>{{ $r->kategori }}</td>
              <td>{!! Nusantara::statusBadge($r->status) !!}</td>
              <td>{{ (int) $r->views }}</td>
              <td data-order="{{ $r->created_at }}">{{ Nusantara::tanggal($r->created_at) }}</td>
              <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-np btn-tap" href="{{ route('user.articles.edit', $r->id) }}" aria-label="Edit {{ $r->judul }}"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                <form method="post" action="{{ route('user.articles.delete') }}" class="d-inline js-confirm" data-title="Hapus resep ini?" data-message="Resep &quot;{{ $r->judul }}&quot; beserta komentarnya akan dihapus permanen.">
                  @csrf
                  <input type="hidden" name="id" value="{{ (int) $r->id }}">
                  <button class="btn btn-sm btn-outline-np btn-tap text-danger" type="submit" aria-label="Hapus {{ $r->judul }}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="empty-state">
      <i class="fa-solid fa-book-open" aria-hidden="true"></i>
      <p class="mb-3">Belum ada resep. Tulis resep keluarga Anda lengkap dengan cerita asal-usulnya.</p>
      <a class="btn btn-accent" href="{{ route('user.articles.create') }}">Tulis Resep Pertama</a>
    </div>
  @endif
</section>
@endsection
