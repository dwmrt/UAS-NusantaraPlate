@extends('layouts.panel')

@section('content')
@php use App\Support\Nusantara; @endphp
<section class="np-card">
  <div class="card-head"><h2>{{ count($rows) }} pesan dari Contact Us</h2></div>
  @if ($rows)
    <div class="table-responsive">
      <table class="table table-np js-datatable">
        <thead><tr><th>Tanggal</th><th>Pengirim</th><th>Pesan</th><th data-sort="false" class="text-end">Aksi</th></tr></thead>
        <tbody>
        @foreach ($rows as $m)
          <tr>
            <td data-order="{{ $m->created_at }}" class="text-nowrap">{{ Nusantara::tanggal($m->created_at, true) }}</td>
            <td>{{ $m->nama }}<br><a class="small" href="mailto:{{ $m->email }}">{{ $m->email }}</a></td>
            <td style="min-width:260px;max-width:520px">{!! nl2br(e($m->pesan)) !!}</td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-np btn-tap" href="mailto:{{ $m->email }}?subject={{ rawurlencode('Balasan dari Nusantara Plate') }}" aria-label="Balas lewat email ke {{ $m->nama }}"><i class="fa-solid fa-reply" aria-hidden="true"></i></a>
              <form method="post" action="{{ route('admin.messages.delete') }}" class="d-inline js-confirm" data-title="Hapus pesan ini?" data-message="Pesan dari {{ $m->nama }} akan dihapus permanen.">
                @csrf
                <input type="hidden" name="id" value="{{ (int) $m->id }}">
                <button class="btn btn-sm btn-outline-np btn-tap text-danger" type="submit" aria-label="Hapus pesan dari {{ $m->nama }}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
              </form>
            </td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="empty-state"><i class="fa-solid fa-inbox" aria-hidden="true"></i><p class="mb-0">Belum ada pesan masuk dari halaman Contact Us.</p></div>
  @endif
</section>
@endsection
