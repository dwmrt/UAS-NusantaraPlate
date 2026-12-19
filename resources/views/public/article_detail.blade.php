@extends('layouts.app')

@section('content')
@php
  use App\Support\Nusantara;
  use Illuminate\Support\Facades\Auth;
  $me = Auth::user();
  $kesulitanList = config('nusantara.kesulitan');
@endphp
<article class="container py-4 py-lg-5">
  <nav aria-label="breadcrumb" class="no-print mb-3">
    <ol class="breadcrumb small">
      <li class="breadcrumb-item"><a href="{{ route('articles.index') }}">Resep</a></li>
      <li class="breadcrumb-item"><a href="{{ route('articles.index', ['daerah' => $a->daerah]) }}">{{ $a->daerah }}</a></li>
      <li class="breadcrumb-item active text-truncate" aria-current="page">{{ $a->judul }}</li>
    </ol>
  </nav>

  @if ($a->status !== 'publish')
    <div class="alert alert-warning np-alert no-print">Resep ini masih <strong>menunggu persetujuan admin</strong> dan belum tampil untuk publik.</div>
  @endif

  <div class="row g-4 g-lg-5">
    <div class="col-lg-8">
      <div class="d-flex flex-wrap gap-2 mb-3">
        <a class="badge badge-daerah text-decoration-none" href="{{ route('articles.index', ['daerah' => $a->daerah]) }}">{{ $a->daerah }}</a>
        <a class="badge badge-jenis text-decoration-none" href="{{ route('articles.index', ['kategori' => $a->kategori]) }}">{{ $a->kategori }}</a>
      </div>
      <h1 class="article-title mb-3">{{ $a->judul }}</h1>
      @if ($a->ringkasan)<p class="lead text-muted-np">{{ $a->ringkasan }}</p>@endif

      <div class="d-flex flex-wrap align-items-center gap-3 mb-4 text-muted-np small">
        <a class="author-link d-inline-flex align-items-center gap-2" href="{{ route('contributors.show', $a->penulis_username) }}">
          <img src="{{ Nusantara::avatarSrc($a->penulis_foto, $a->penulis) }}" class="avatar-sm" alt="" width="30" height="30">
          <span>Ditulis oleh <strong class="text-body">{{ $a->penulis }}</strong></span>
        </a>
        <span>{{ Nusantara::tanggal($a->created_at) }}</span>
        <span><i class="fa-regular fa-eye me-1" aria-hidden="true"></i>{{ number_format((int) $a->views, 0, ',', '.') }} kali dibaca</span>
        @if ($avg)<span><i class="fa-solid fa-star stars me-1" aria-hidden="true"></i>{{ $avg }} dari 5 ({{ count($comments) }} ulasan)</span>@endif
      </div>

      <img class="article-hero-img mb-4" src="{{ Nusantara::imgSrc($a->gambar, 'artikel', $a->judul) }}" alt="{{ $a->judul }}" width="960" height="540" fetchpriority="high">

      <div class="d-flex flex-wrap gap-2 mb-4 no-print">
        <form method="post" action="{{ route('articles.action', $a->id) }}" class="d-inline">
          @csrf
          <input type="hidden" name="action" value="favorit">
          <button class="btn {{ $isFav ? 'btn-accent' : 'btn-outline-np' }}" type="submit" aria-pressed="{{ $isFav ? 'true' : 'false' }}">
            <i class="fa-{{ $isFav ? 'solid' : 'regular' }} fa-bookmark me-2" aria-hidden="true"></i>{{ $isFav ? 'Tersimpan di Favorit' : 'Simpan ke Favorit' }}
          </button>
        </form>
        <form method="post" action="{{ route('articles.action', $a->id) }}" class="d-inline">
          @csrf
          <input type="hidden" name="action" value="like">
          <button class="btn btn-outline-np{{ $isLiked ? ' active' : '' }}" type="submit" aria-pressed="{{ $isLiked ? 'true' : 'false' }}">
            <i class="fa-{{ $isLiked ? 'solid' : 'regular' }} fa-heart me-2" aria-hidden="true"></i>Suka · {{ $likeCount }}
          </button>
        </form>
        <button class="btn btn-outline-np" type="button" data-print><i class="fa-solid fa-print me-2" aria-hidden="true"></i>Cetak Resep</button>
        <div class="dropdown d-inline-block">
          <button class="btn btn-outline-np dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="fa-solid fa-share-nodes me-2" aria-hidden="true"></i>Bagikan
          </button>
          <ul class="dropdown-menu">
            <li>
              <button
                class="dropdown-item js-copy-link"
                type="button"
                data-url="{{ route('articles.show', $a->id) }}"
              >
                <i class="fa-regular fa-copy me-2" aria-hidden="true"></i>Salin tautan resep
              </button>
            </li>
            <li>
              <a
                class="dropdown-item"
                href="https://wa.me/?text={{ rawurlencode('Resep ' . $a->judul . ' (' . $a->daerah . ') di Nusantara Plate: ' . route('articles.show', $a->id)) }}"
                target="_blank"
                rel="noopener noreferrer"
              >
                <i class="fa-brands fa-whatsapp me-2" aria-hidden="true"></i>Bagikan ke WhatsApp
              </a>
            </li>
          </ul>
        </div>
        @if ($canEdit)
          <a class="btn btn-outline-np" href="{{ ($me->isAdmin() && $me->id != $a->user_id) ? route('admin.articles.edit', $a->id) : route('user.articles.edit', $a->id) }}">
            <i class="fa-solid fa-pen me-2" aria-hidden="true"></i>Edit
          </a>
        @endif
      </div>

      <section class="mb-5">
        <h2 class="h3 mb-3">Cerita asal-usul</h2>
        <div class="prose">{!! nl2br(e($a->asal_usul)) !!}</div>
        <p class="mt-3 mb-0 small text-muted-np"><i class="fa-solid fa-user-tag me-2" aria-hidden="true"></i>Narasumber: <strong class="text-body">{{ $a->narasumber }}</strong></p>
      </section>

      <section id="bahan" class="mb-5">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-2">
          <h2 class="h3 mb-0">Bahan</h2>
          <div class="d-flex align-items-center gap-2 no-print">
            <label for="porsiInput" class="small text-muted-np mb-0">Hitung untuk</label>
            <div class="portion-box">
              <button type="button" data-porsi="-1" aria-label="Kurangi porsi"><i class="fa-solid fa-minus" aria-hidden="true"></i></button>
              <input id="porsiInput" type="number" min="1" max="100" value="{{ (int) $a->porsi }}" data-base="{{ (int) $a->porsi }}">
              <button type="button" data-porsi="1" aria-label="Tambah porsi"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
            </div>
            <span class="small text-muted-np">porsi</span>
          </div>
        </div>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 no-print">
          <small class="text-muted-np" id="bahanProgress" aria-live="polite">Centang bahan yang sudah disiapkan (0 dari {{ count($bahan) }} siap)</small>
          <button type="button" class="btn btn-sm btn-link text-accent p-0 d-none" id="btnResetBahan">Reset ceklis</button>
        </div>
        <ul class="ingredient-list ingredient-checklist" data-total="{{ count($bahan) }}">
          @foreach ($bahan as $idx => $b)
            <li data-text="{{ $b }}">
              <label class="ingredient-check" for="bahan-{{ $idx }}">
                <input type="checkbox" class="ingredient-checkbox no-print" id="bahan-{{ $idx }}">
                <span class="ingredient-text">{{ $b }}</span>
              </label>
            </li>
          @endforeach
        </ul>
      </section>

      <section class="mb-5">
        <h2 class="h3 mb-3">Langkah memasak</h2>
        <ol class="step-list">
          @foreach ($langkah as $l)<li>{{ $l }}</li>@endforeach
        </ol>
      </section>

      <section id="komentar" class="np-card p-4 no-print">
        <h2 class="h4 mb-3">Komentar &amp; rating ({{ count($comments) }})</h2>
        @if ($me)
          <form method="post" action="{{ route('articles.action', $a->id) }}" class="js-validate mb-4">
            @csrf
            <input type="hidden" name="action" value="komentar">
            <fieldset class="mb-2">
              <legend class="form-label">Rating Anda</legend>
              <div class="star-input">
                @for ($s = 5; $s >= 1; $s--)
                  <input type="radio" id="r{{ $s }}" name="rating" value="{{ $s }}"{{ $s === 5 ? ' checked' : '' }}>
                  <label for="r{{ $s }}" aria-label="{{ $s }} bintang"><i class="fa-solid fa-star" aria-hidden="true"></i></label>
                @endfor
              </div>
            </fieldset>
            <div class="field mb-3">
              <label class="form-label" for="isi">Komentar</label>
              <textarea class="form-control" id="isi" name="isi" rows="3" maxlength="1000" placeholder="Bagikan pengalaman Anda memasak resep ini"></textarea>
              <div class="invalid-feedback" data-for="isi"></div>
            </div>
            <button class="btn btn-accent" type="submit">Kirim Komentar</button>
          </form>
        @else
          <p class="text-muted-np"><a href="{{ route('login') }}">Login</a> untuk menulis komentar dan memberi rating.</p>
        @endif

        @if (!$comments)
          <p class="text-muted-np mb-0">Belum ada komentar. Sudah mencoba resep ini? Ceritakan hasilnya.</p>
        @endif
        @foreach ($comments as $c)
          <div class="comment d-flex gap-3">
            <a href="{{ route('contributors.show', $c->username) }}" class="flex-shrink-0" aria-label="Lihat profil {{ $c->nama }}">
              <img src="{{ Nusantara::avatarSrc($c->foto, $c->nama) }}" class="avatar-md" alt="" width="46" height="46">
            </a>
            <div class="flex-fill min-w-0">
              <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('contributors.show', $c->username) }}" class="author-link fw-semibold text-body">{{ $c->nama }}</a>
                <span class="stars" aria-label="{{ (int) $c->rating }} dari 5 bintang">{{ str_repeat('★', (int) $c->rating) }}<span class="text-muted-np opacity-50">{{ str_repeat('★', 5 - (int) $c->rating) }}</span></span>
                <small class="text-muted-np">{{ Nusantara::tanggal($c->created_at, true) }}</small>
                @if ($me && ($me->isAdmin() || $me->id == $c->user_id))
                  <form method="post" action="{{ route('articles.action', $a->id) }}" class="ms-auto js-confirm" data-title="Hapus komentar ini?">
                    @csrf
                    <input type="hidden" name="action" value="hapus_komentar">
                    <input type="hidden" name="comment_id" value="{{ (int) $c->id }}">
                    <button class="btn btn-sm btn-link text-danger p-0" type="submit">Hapus</button>
                  </form>
                @endif
              </div>
              <p class="mb-0 mt-1">{!! nl2br(e($c->isi)) !!}</p>
            </div>
          </div>
        @endforeach
      </section>
    </div>

    <aside class="col-lg-4">
      <div class="np-card p-4 mb-4" style="position:sticky;top:90px">
        <h2 class="h5 mb-3">Ringkasan resep</h2>
        <div class="fact-grid">
          <div class="fact"><small>Porsi</small><strong>{{ (int) $a->porsi }} orang</strong></div>
          <div class="fact"><small>Waktu masak</small><strong>{{ (int) $a->waktu_masak }} menit</strong></div>
          <div class="fact"><small>Kesulitan</small><strong>{{ $kesulitanList[$a->kesulitan] ?? '' }}</strong></div>
          <div class="fact"><small>Jumlah bahan</small><strong>{{ count($bahan) }} item</strong></div>
        </div>
        @if ($related)
          <h2 class="h6 mt-4 mb-2 no-print">Resep serupa</h2>
          <ul class="list-unstyled mb-0 no-print">
            @foreach ($related as $r)
              <li class="py-2 border-top">
                <a class="text-decoration-none d-flex gap-3 align-items-center" href="{{ route('articles.show', $r->id) }}">
                  <img src="{{ Nusantara::imgSrc($r->gambar, 'artikel', $r->judul) }}" class="table-thumb" alt="" width="56" height="44" loading="lazy">
                  <span><span class="d-block text-body fw-semibold">{{ $r->judul }}</span><small class="text-muted-np">{{ $r->daerah }}</small></span>
                </a>
              </li>
            @endforeach
          </ul>
        @endif
      </div>
    </aside>
  </div>
</article>
@endsection
