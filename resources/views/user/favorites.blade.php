@extends('layouts.panel')

@section('content')
@if ($rows)
  <div class="row g-4">
    @foreach ($rows as $a)
      <div class="col-md-6 col-xxl-4">
        @include('partials.recipe_card', ['a' => $a, 'headingTag' => 'h2'])
        <form method="post" action="{{ route('user.favorites.remove') }}" class="mt-2">
          @csrf
          <input type="hidden" name="id" value="{{ (int) $a->id }}">
          <button class="btn btn-sm btn-link text-danger p-0" type="submit">Hapus dari favorit</button>
        </form>
      </div>
    @endforeach
  </div>
@else
  <div class="empty-state np-card">
    <i class="fa-solid fa-bookmark" aria-hidden="true"></i>
    <p class="h5 text-body">Belum ada resep favorit.</p>
    <p class="mb-3">Tekan tombol "Simpan ke Favorit" di halaman resep untuk menyimpannya di sini.</p>
    <a class="btn btn-accent" href="{{ route('articles.index') }}">Cari Resep</a>
  </div>
@endif
@endsection
