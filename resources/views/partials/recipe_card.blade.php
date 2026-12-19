@php
  use App\Support\Nusantara;
  $headingTag = $headingTag ?? 'h3';
  $href = route('articles.show', (int) $a->id);
  $desc = ($a->ringkasan ?? '') !== '' ? $a->ringkasan : Nusantara::excerpt($a->asal_usul ?? '', 110);
  $kesulitanList = config('nusantara.kesulitan');
@endphp
<article class="recipe-card">
  <div class="recipe-media">
    <img class="thumb" src="{{ Nusantara::imgSrc($a->gambar, 'artikel', $a->judul) }}" alt="{{ $a->judul }}" width="400" height="300" loading="lazy">
  </div>
  <div class="body">
    <div class="d-flex flex-wrap gap-2">
      <span class="badge badge-daerah">{{ $a->daerah }}</span>
      <span class="badge badge-jenis">{{ $a->kategori }}</span>
    </div>
    <{{ $headingTag }}><a href="{{ $href }}">{{ $a->judul }}</a></{{ $headingTag }}>
    <p>{{ $desc }}</p>
    <div class="recipe-meta">
      <span><i class="fa-regular fa-clock me-1" aria-hidden="true"></i>{{ (int) $a->waktu_masak }} menit</span>
      <span><i class="fa-solid fa-signal me-1" aria-hidden="true"></i>{{ $kesulitanList[$a->kesulitan] ?? '' }}</span>
      @if (!empty($a->rating))
        <span><i class="fa-solid fa-star stars me-1" aria-hidden="true"></i>{{ $a->rating }}<span class="visually-hidden"> dari 5</span></span>
      @endif
      <span class="ms-auto"><i class="fa-regular fa-eye me-1" aria-hidden="true"></i>{{ number_format((int) $a->views, 0, ',', '.') }}<span class="visually-hidden"> kali dibaca</span></span>
    </div>
  </div>
</article>
