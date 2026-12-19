@extends('layouts.app')

@section('content')
@php use Illuminate\Support\Facades\Auth; @endphp
<header class="page-head batik-motif">
  <div class="container">
    <h1>Tentang Nusantara Plate</h1>
    <p>Portal untuk mendokumentasikan resep dan cerita kuliner tradisional Nusantara, ditulis oleh masyarakat umum dan pecinta masakan daerah.</p>
  </div>
</header>

<div class="container">
  <div class="row g-5">
    <div class="col-lg-7">
      <h2 class="h3">Kenapa portal ini dibuat</h2>
      <div class="prose">
        <p>Banyak resep tradisional hanya tersimpan di ingatan orang tua atau di buku catatan yang mulai lusuh. Ketika generasi berganti, takaran bumbu dan cerita di balik sebuah hidangan ikut hilang.</p>
        <p>Nusantara Plate mengumpulkan resep-resep itu dalam satu tempat yang mudah dicari menurut daerah dan jenis makanan. Setiap resep wajib mencantumkan narasumber, misalnya nenek, ibu, atau buku resep keluarga, supaya asal pengetahuannya tetap tercatat.</p>
      </div>

      <h2 class="h3 mt-5">Tujuan kami</h2>
      <ol class="step-list mt-3">
        <li><strong>Melestarikan</strong> resep dan cerita makanan tradisional dari berbagai daerah dalam satu tempat yang mudah dicari.</li>
        <li><strong>Memudahkan anggota</strong> berbagi resep warisan keluarga lengkap dengan narasumbernya.</li>
        <li><strong>Menjaga keaslian konten:</strong> resep ditulis dengan kata-kata sendiri, dan foto memakai foto pribadi atau foto bebas pakai.</li>
      </ol>
    </div>
    <div class="col-lg-5">
      <div class="np-card p-4">
        <h2 class="h5">Aturan berbagi resep</h2>
        <ul class="small text-muted-np mb-3 ps-3">
          <li>Tulis resep dengan kata-kata sendiri, jangan menyalin dari situs lain.</li>
          <li>Cantumkan narasumber resep.</li>
          <li>Gunakan foto sendiri atau foto bebas pakai.</li>
        </ul>
        <a class="btn btn-accent w-100" href="{{ Auth::check() ? route('user.articles.create') : route('register') }}">
          {{ Auth::check() ? 'Tulis Resep Baru' : 'Daftar Jadi Kontributor' }}
        </a>
      </div>
    </div>
  </div>
</div>
@endsection
