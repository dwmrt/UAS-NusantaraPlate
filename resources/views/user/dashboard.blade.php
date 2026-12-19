@extends('layouts.panel')

@section('content')
@php use App\Support\Nusantara; @endphp

<section class="creator-banner mb-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div class="d-flex align-items-center gap-3 min-w-0">
      <img src="{{ $me->avatarUrl() }}" class="creator-avatar flex-shrink-0" alt="Foto profil {{ $me->nama }}" width="64" height="64">
      <div class="min-w-0">
        <h2 class="creator-name mb-1 text-truncate">Halo, {{ $me->nama }}</h2>
        <p class="creator-meta mb-0 text-truncate">
          {{ '@' . $me->username }} · {{ $me->alamat }} · Bergabung {{ Nusantara::tanggal($me->created_at) }}
        </p>
      </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-outline-light-np btn-tap" href="{{ route('user.galleries.create') }}">
        <i class="fa-solid fa-camera me-2" aria-hidden="true"></i>Unggah Foto
      </a>
      <a class="btn btn-accent btn-tap" href="{{ route('user.articles.create') }}">
        <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Tulis Resep
      </a>
    </div>
  </div>

  <div class="creator-stats mt-4 pt-3">
    <a class="creator-stat" href="{{ route('user.articles') }}">
      <strong>{{ number_format((int) $c->views, 0, ',', '.') }}</strong>
      <span>Total pembaca{{ $c->komentar > 0 ? ' · ★ ' . $c->avg_rating : '' }}</span>
    </a>
    <a class="creator-stat" href="{{ route('user.articles') }}">
      <strong>{{ (int) $c->artikel }}</strong>
      <span>Resep ditulis{{ $c->pending ? ' (' . (int) $c->pending . ' menunggu)' : '' }}</span>
    </a>
    <a class="creator-stat" href="{{ route('user.galleries') }}">
      <strong>{{ (int) $c->foto }}</strong>
      <span>Foto di galeri</span>
    </a>
    <a class="creator-stat" href="{{ route('user.favorites') }}">
      <strong>{{ (int) $c->favorit }}</strong>
      <span>Resep favorit</span>
    </a>
  </div>
</section>

<div class="row g-4 align-items-start">
  <div class="col-xl-8 d-flex flex-column gap-4">
    <section class="dash-card">
      <div class="dash-head">
        <h2>Resep Saya</h2>
        <div class="d-flex align-items-center gap-2">
          <a class="btn btn-pill-outline" href="{{ route('user.articles') }}">Kelola semua</a>
          <a class="btn btn-pill-dark" href="{{ route('user.articles.create') }}">+ Tulis Resep</a>
        </div>
      </div>

      @if ($recipes)
        <div class="d-flex flex-column">
          @foreach ($recipes as $r)
            <article class="my-recipe-row">
              <a class="my-recipe-thumb flex-shrink-0" href="{{ route('articles.show', $r->id) }}">
                <img src="{{ Nusantara::imgSrc($r->gambar, 'artikel', $r->judul) }}" alt="{{ $r->judul }}" width="112" height="84" loading="lazy">
              </a>
              <div class="min-w-0 flex-fill">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                  {!! Nusantara::statusBadge($r->status) !!}
                  <span class="small text-muted-np">{{ $r->daerah }} · {{ $r->kategori }}</span>
                </div>
                <h3 class="h6 mb-1 text-truncate">
                  <a class="text-body text-decoration-none" href="{{ route('articles.show', $r->id) }}">{{ $r->judul }}</a>
                </h3>
                <div class="d-flex flex-wrap align-items-center gap-3 small text-muted-np">
                  <span><i class="fa-regular fa-eye me-1" aria-hidden="true"></i>{{ number_format((int) $r->views, 0, ',', '.') }} dibaca</span>
                  <span><i class="fa-regular fa-heart me-1" aria-hidden="true"></i>{{ (int) $r->likes }} suka</span>
                  @if (!empty($r->rating))
                    <span><i class="fa-solid fa-star stars me-1" aria-hidden="true"></i>{{ $r->rating }}</span>
                  @endif
                  <span class="d-none d-sm-inline">{{ Nusantara::tanggal($r->created_at) }}</span>
                </div>
              </div>
              <div class="d-flex align-items-center gap-1 flex-shrink-0">
                <a class="btn btn-sm btn-outline-np btn-icon" href="{{ route('user.articles.edit', $r->id) }}" aria-label="Edit {{ $r->judul }}">
                  <i class="fa-solid fa-pen" aria-hidden="true"></i>
                </a>
                <a class="btn btn-sm btn-light-np btn-icon" href="{{ route('articles.show', $r->id) }}" aria-label="Lihat {{ $r->judul }}">
                  <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                </a>
              </div>
            </article>
          @endforeach
        </div>
      @else
        <div class="empty-state py-4">
          <i class="fa-solid fa-book-open" aria-hidden="true"></i>
          <p class="mb-3">Anda belum menulis resep. Mulai dokumentasikan hidangan keluarga lengkap dengan narasumbernya.</p>
          <a class="btn btn-accent" href="{{ route('user.articles.create') }}">Tulis Resep Pertama</a>
        </div>
      @endif
    </section>

    <section class="dash-card">
      <div class="dash-head">
        <h2>Galeri Foto Saya</h2>
        <div class="d-flex align-items-center gap-2">
          <a class="btn btn-pill-outline" href="{{ route('user.galleries') }}">Semua foto</a>
          <a class="btn btn-pill-dark" href="{{ route('user.galleries.create') }}">+ Foto</a>
        </div>
      </div>

      @if ($recentGallery)
        @php
          $galCount = count($recentGallery);
          $galCol = $galCount === 1 ? 'col-12' : ($galCount === 2 ? 'col-6' : ($galCount === 3 ? 'col-6 col-sm-4' : 'col-6 col-sm-3'));
          $galWide = $galCount <= 2 ? ' is-wide' : '';
        @endphp
        <div class="row g-3">
          @foreach ($recentGallery as $g)
            <div class="{{ $galCol }}">
              <a class="user-gal-mini text-decoration-none" href="{{ route('user.galleries.edit', $g->id) }}">
                <span class="user-gal-mini-media{{ $galWide }}">
                  <img src="{{ Nusantara::imgSrc($g->file_foto, 'galeri', $g->nama_makanan) }}" alt="{{ $g->nama_makanan }}" width="280" height="210" loading="lazy">
                </span>
                <span class="user-gal-mini-cap">
                  <strong class="d-block text-truncate">{{ $g->nama_makanan }}</strong>
                  <small class="text-muted-np d-block text-truncate">{{ $g->daerah }}</small>
                </span>
              </a>
            </div>
          @endforeach
        </div>
      @else
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
          <p class="text-muted-np small mb-0">Belum ada foto hidangan yang Anda unggah ke galeri daerah.</p>
          <a class="btn btn-sm btn-outline-np" href="{{ route('user.galleries.create') }}">Unggah Foto Pertama</a>
        </div>
      @endif
    </section>
  </div>

  <div class="col-xl-4 d-flex flex-column gap-4">
    <section class="dash-card">
      <div class="dash-head">
        <h2>Tanggapan Pembaca</h2>
        <span class="small text-muted-np">{{ (int) $c->komentar }} ulasan</span>
      </div>
      @if ($recentComments)
        @foreach ($recentComments as $cm)
          <div class="creator-comment">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
              <div class="d-flex align-items-center gap-2 min-w-0">
                <img src="{{ Nusantara::avatarSrc($cm->foto, $cm->nama) }}" class="avatar-sm flex-shrink-0" alt="" width="30" height="30" loading="lazy">
                <strong class="small text-truncate">{{ $cm->nama }}</strong>
              </div>
              <span class="stars small flex-shrink-0" aria-label="Rating {{ (int) $cm->rating }} dari 5">
                {{ str_repeat('★', (int) $cm->rating) . str_repeat('☆', 5 - (int) $cm->rating) }}
              </span>
            </div>
            <p class="small mb-1">{{ Nusantara::excerpt($cm->isi, 110) }}</p>
            <a class="small" href="{{ route('articles.show', $cm->article_id) }}#komentar">Pada {{ $cm->judul }}</a>
          </div>
        @endforeach
      @else
        <p class="text-muted-np small mb-0">Belum ada komentar dari pembaca pada resep Anda. Ulasan baru akan langsung muncul di sini.</p>
      @endif
    </section>

    <section class="dash-card">
      <div class="dash-head">
        <h2>Resep Favorit</h2>
        <a class="small" href="{{ route('user.favorites') }}">Lihat semua</a>
      </div>
      @if ($recentFavs)
        <div class="d-flex flex-column">
          @foreach ($recentFavs as $fv)
            <a class="creator-fav-row text-decoration-none" href="{{ route('articles.show', $fv->id) }}">
              <img src="{{ Nusantara::imgSrc($fv->gambar, 'artikel', $fv->judul) }}" class="table-thumb flex-shrink-0" alt="" width="56" height="44" loading="lazy">
              <div class="min-w-0 flex-fill">
                <div class="fw-medium text-body small text-truncate">{{ $fv->judul }}</div>
                <small class="text-muted-np d-block text-truncate">{{ $fv->daerah }} · {{ (int) $fv->waktu_masak }} menit</small>
              </div>
            </a>
          @endforeach
        </div>
      @else
        <p class="text-muted-np small mb-3">Belum ada resep yang disimpan ke daftar favorit.</p>
        <a class="btn btn-sm btn-outline-np w-100" href="{{ route('articles.index') }}">Jelajahi Resep Nusantara</a>
      @endif
    </section>

    <section class="dash-card">
      <div class="dash-head">
        <h2>Informasi Akun</h2>
      </div>
      <dl class="small mb-3">
        <dt class="text-muted-np fw-normal">Email</dt><dd class="text-break">{{ $me->email }}</dd>
        <dt class="text-muted-np fw-normal">Telepon</dt><dd>{{ $me->telp }}</dd>
        <dt class="text-muted-np fw-normal">Domisili</dt><dd class="mb-0">{{ $me->alamat }}</dd>
      </dl>
      <div class="d-flex gap-2">
        <a class="btn btn-pill-dark flex-fill" href="{{ route('user.profile') }}">Edit Profil</a>
        <a class="btn btn-pill-outline flex-fill" href="{{ route('user.password') }}">Ganti Password</a>
      </div>
    </section>
  </div>
</div>
@endsection
