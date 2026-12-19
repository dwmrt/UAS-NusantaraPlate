@extends('layouts.app')

@section('content')
@php
  $regionBySlug = [];
  foreach ($regionData as $item) {
      $regionBySlug[$item['slug']] = $item;
  }
  $initialRegion = collect($regionData)
      ->filter(fn ($r) => $r['coord'] !== null)
      ->sortByDesc('resep')
      ->first() ?? ($regionData[0] ?? null);
  $writeUrl = auth()->check() ? route('user.articles.create') : route('register');
  $provinces = $svgMap['provinces'] ?? [];
  $svgPins   = $svgMap['pins'] ?? [];
  $equatorY  = $svgMap['equatorY'] ?? 154.7;
  $viewBox   = $svgMap['viewBox'] ?? '0 0 1000 410';
@endphp

<header class="page-head batik-motif">
  <div class="container">
    <h1>Peta rasa Nusantara</h1>
    <p>Jelajahi persebaran resep dan foto kuliner tradisional pada peta kepulauan Indonesia. Arahkan kursor atau klik wilayah di peta untuk melihat koleksi resepnya.</p>
  </div>
</header>

<div class="container">
  {{-- Panggung Peta Vektor SVG Indonesia --}}
  <section class="map-stage mb-4 mb-lg-5" id="petaStage" aria-label="Peta vektor interaktif kuliner Indonesia">
    <div class="map-toolbar d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="map-stat-pill">
          <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>
          <strong>{{ $daerahAktif }}</strong> dari {{ $totalDaerah }} daerah terdokumentasi
        </span>
        <span class="map-stat-meta text-muted-np small">
          {{ $totalResep }} resep · {{ $totalFoto }} foto kuliner
        </span>
      </div>
      <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-sm btn-outline-np btn-tap" id="btnResetPeta">
          <i class="fa-solid fa-expand me-1" aria-hidden="true"></i>Tampilan Penuh Indonesia
        </button>
      </div>
    </div>

    <div class="row g-0">
      <div class="col-lg-8 svg-map-col position-relative">
        <div class="svg-map-canvas" id="svgMapWrap">
          <svg
            id="petaIndonesiaSvg"
            class="np-indo-svg"
            viewBox="{{ $viewBox }}"
            role="img"
            aria-label="Peta kepulauan Indonesia menampilkan persebaran resep Nusantara per daerah"
            preserveAspectRatio="xMidYMid meet"
          >
            {{-- Latar laut hangat & garis geografis halus --}}
            <rect x="0" y="0" width="1000" height="410" fill="#F4ECE2" />

            <g class="svg-graticule" aria-hidden="true">
              <line x1="0" y1="{{ $equatorY }}" x2="1000" y2="{{ $equatorY }}" class="svg-equator" />
              <line x1="250" y1="0" x2="250" y2="410" class="svg-meridian" />
              <line x1="500" y1="0" x2="500" y2="410" class="svg-meridian" />
              <line x1="750" y1="0" x2="750" y2="410" class="svg-meridian" />
              <text x="20" y="{{ $equatorY - 6 }}" class="svg-geo-label">0° Khatulistiwa</text>
              <text x="342" y="264" class="svg-sea-label">Laut Jawa</text>
              <text x="655" y="276" class="svg-sea-label">Laut Banda</text>
              <text x="155" y="346" class="svg-sea-label">Samudra Hindia</text>
            </g>

            {{-- Kompas minimalis di sudut kiri bawah --}}
            <g class="svg-compass" transform="translate(56, 336)" aria-hidden="true">
              <circle cx="0" cy="0" r="18" fill="none" stroke="#CBBBA9" stroke-width="1" />
              <path d="M0,-14 L3.5,0 L0,14 L-3.5,0 Z" fill="#B5A18D" opacity="0.45" />
              <path d="M0,-14 L3.5,0 L-3.5,0 Z" fill="#A64B2A" />
              <text x="0" y="-21" text-anchor="middle" class="svg-compass-label">U</text>
            </g>

            {{-- Poligon 32 provinsi Indonesia (geometri BAKOSURTANAL) --}}
            <g class="svg-provinces">
              @foreach ($provinces as $prov)
                @php
                  $slug = $prov['slug'];
                  $info = $regionBySlug[$slug] ?? null;
                  $resepCount = (int) ($info['resep'] ?? 0);
                  $isMapped = $prov['mapped'];
                  $isSelected = $initialRegion && $initialRegion['slug'] === $slug;
                  $stateClass = !$isMapped
                      ? 'is-other'
                      : ($resepCount > 0 ? ($info['persen'] >= 60 ? 'is-high' : 'is-filled') : 'is-empty');
                @endphp
                <path
                  d="{{ $prov['d'] }}"
                  class="svg-prov {{ $stateClass }}{{ $isSelected ? ' is-selected' : '' }}"
                  data-slug="{{ $slug }}"
                  data-prov="{{ $prov['prov'] }}"
                  data-mapped="{{ $isMapped ? '1' : '0' }}"
                  tabindex="{{ $isMapped ? '0' : '-1' }}"
                  role="button"
                  aria-label="{{ $prov['prov'] }}{{ $info ? ': ' . $info['resep'] . ' resep, ' . $info['foto'] . ' foto' : '' }}"
                />
              @endforeach
            </g>

            {{-- Garis penunjuk halus untuk DI Yogyakarta dan Bali agar pin lega --}}
            <g class="svg-leaders" aria-hidden="true">
              <line x1="344" y1="306" x2="344" y2="323.5" stroke="#8C3D21" stroke-width="1.2" stroke-dasharray="2,2" opacity="0.65" />
              <line x1="439.9" y1="322" x2="444.9" y2="329.7" stroke="#8C3D21" stroke-width="1.2" stroke-dasharray="2,2" opacity="0.65" />
            </g>

            {{-- Penanda jumlah resep per daerah --}}
            <g class="svg-pins">
              @foreach ($svgPins as $slug => $pt)
                @php
                  $info = $regionBySlug[$slug] ?? null;
                  if (!$info) continue;
                  $n = (int) $info['resep'];
                  $rPin = $n > 0 ? min(15.5, 10.5 + $n * 1.4) : 9.5;
                  $isSelected = $initialRegion && $initialRegion['slug'] === $slug;
                @endphp
                <g
                  class="svg-pin {{ $n > 0 ? 'is-filled' : 'is-empty' }}{{ $isSelected ? ' is-selected' : '' }}"
                  transform="translate({{ $pt['x'] }}, {{ $pt['y'] }})"
                  data-pin-slug="{{ $slug }}"
                  tabindex="0"
                  role="button"
                  aria-label="{{ $info['nama'] }}: {{ $n }} resep, {{ $info['foto'] }} foto"
                >
                  <circle class="svg-pin-ring" r="{{ $rPin + 3.5 }}" cx="0" cy="0" />
                  <circle class="svg-pin-dot" r="{{ $rPin }}" cx="0" cy="0" />
                  <text class="svg-pin-text" x="0" y="0.5" text-anchor="middle" dominant-baseline="central">{{ $n }}</text>
                </g>
              @endforeach
            </g>
          </svg>

          {{-- Kontrol Zoom SVG --}}
          <div class="svg-zoom-controls" aria-label="Kontrol perbesaran peta">
            <button type="button" class="svg-zoom-btn" id="btnZoomIn" aria-label="Perbesar peta" title="Perbesar peta">
              <i class="fa-solid fa-plus" aria-hidden="true"></i>
            </button>
            <button type="button" class="svg-zoom-btn" id="btnZoomOut" aria-label="Perkecil peta" title="Perkecil peta">
              <i class="fa-solid fa-minus" aria-hidden="true"></i>
            </button>
          </div>

          {{-- Tooltip melayang saat hover --}}
          <div id="svgMapTooltip" class="svg-map-tooltip d-none" role="tooltip" aria-hidden="true"></div>

          {{-- Legenda --}}
          <div class="map-legend" aria-label="Keterangan warna peta">
            <span class="map-legend-item">
              <span class="map-legend-dot is-filled" aria-hidden="true"></span>Ada resep
            </span>
            <span class="map-legend-item">
              <span class="map-legend-dot is-empty" aria-hidden="true"></span>Belum ada resep
            </span>
            <span class="map-legend-item">
              <span class="map-legend-dot is-other" aria-hidden="true"></span>Wilayah lainnya
            </span>
          </div>
        </div>
      </div>

      <aside class="col-lg-4 map-detail-col" id="mapDetailPanel" aria-live="polite" aria-label="Detail daerah terpilih">
        @if ($initialRegion)
          <div class="map-detail-inner d-flex flex-column h-100">
            <div class="map-detail-eyebrow">{{ $initialRegion['wilayah'] }}</div>
            <h2 class="h4 mb-1" id="detailNama">{{ $initialRegion['nama'] }}</h2>
            <p class="small text-muted-np mb-3" id="detailStat">
              {{ $initialRegion['resep'] }} resep terdokumentasi · {{ $initialRegion['foto'] }} foto galeri
            </p>

            <div class="region-bar mb-3" role="img" id="detailBarWrap" aria-label="{{ $initialRegion['resep'] }} resep">
              <span id="detailBar" style="width: {{ $initialRegion['persen'] }}%"></span>
            </div>

            <div class="map-detail-list-wrap mb-3" id="detailResepWrap">
              @if (!empty($initialRegion['contoh']))
                <div class="small fw-semibold mb-2 text-muted-np">Resep populer dari daerah ini</div>
                <ul class="map-detail-recipes list-unstyled mb-0">
                  @foreach ($initialRegion['contoh'] as $item)
                    <li>
                      <a href="{{ $item['url'] }}" class="map-recipe-link">
                        <span>{{ $item['judul'] }}</span>
                        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                      </a>
                    </li>
                  @endforeach
                </ul>
              @else
                <div class="map-empty-box">
                  <p class="small text-muted-np mb-2">Belum ada resep yang terdokumentasi dari daerah ini.</p>
                  <a class="btn btn-sm btn-accent btn-tap" href="{{ $writeUrl }}">Tulis resep pertama</a>
                </div>
              @endif
            </div>

            <div class="d-flex flex-column gap-2 mt-auto pt-2">
              <a class="btn btn-accent btn-tap w-100" id="detailBtnResep" href="{{ $initialRegion['url_resep'] }}">
                Lihat resep {{ $initialRegion['nama'] }}
              </a>
              <a class="btn btn-outline-np btn-tap w-100" id="detailBtnGaleri" href="{{ $initialRegion['url_galeri'] }}">
                Lihat foto galeri ({{ $initialRegion['foto'] }})
              </a>
            </div>
          </div>
        @endif
      </aside>
    </div>
  </section>

  {{-- Daftar Kartu Semua Daerah --}}
  <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
    <div>
      <h2 class="h4 mb-1">Daftar daerah Nusantara</h2>
      <p class="small text-muted-np mb-0">Pilih tombol <strong>Tandai di peta</strong> untuk langsung menyorot dan memperbesar daerah pada peta Indonesia.</p>
    </div>
  </div>

  <div class="row g-3 g-lg-4">
    @foreach ($regionData as $r)
      <div class="col-12 col-md-6 col-lg-4">
        <section
          class="region-card d-flex flex-column{{ $initialRegion && $initialRegion['slug'] === $r['slug'] ? ' is-selected' : '' }}"
          data-region-card="{{ $r['slug'] }}"
        >
          <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
            <div>
              <h3 class="h5 mb-0">{{ $r['nama'] }}</h3>
              <small class="text-muted-np">{{ $r['wilayah'] }}</small>
            </div>
            <small class="text-muted-np text-end text-nowrap">{{ $r['resep'] }} resep · {{ $r['foto'] }} foto</small>
          </div>
          <div class="region-bar mb-3" role="img" aria-label="{{ $r['resep'] }} resep">
            <span style="width: {{ $r['persen'] }}%"></span>
          </div>
          @if (!empty($r['contoh']))
            <ul class="small ps-3 mb-3 region-recipe-list">
              @foreach ($r['contoh'] as $item)
                <li><a href="{{ $item['url'] }}">{{ $item['judul'] }}</a></li>
              @endforeach
            </ul>
          @else
            <p class="small text-muted-np mb-3">Belum ada resep dari daerah ini.</p>
          @endif
          <div class="d-flex flex-wrap gap-2 mt-auto">
            @if ($r['coord'])
              <button type="button" class="btn btn-sm btn-map-focus btn-tap js-focus-region" data-slug="{{ $r['slug'] }}">
                <i class="fa-solid fa-location-dot me-1" aria-hidden="true"></i>Tandai di peta
              </button>
            @else
              <button type="button" class="btn btn-sm btn-map-focus btn-tap js-select-region" data-slug="{{ $r['slug'] }}">
                <i class="fa-solid fa-circle-info me-1" aria-hidden="true"></i>Lihat detail
              </button>
            @endif
            <a class="btn btn-sm btn-outline-np btn-tap flex-fill" href="{{ $r['url_resep'] }}">Lihat resep</a>
            <a class="btn btn-sm btn-outline-np btn-tap flex-fill" href="{{ $r['url_galeri'] }}">Lihat foto</a>
          </div>
        </section>
      </div>
    @endforeach
  </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
  var regions = @json($regionData);
  var svgPins = @json($svgPins);
  var writeUrl = @json($writeUrl);
  var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  var bySlug = {};
  regions.forEach(function (r) { bySlug[r.slug] = r; });

  function esc(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  var svg = document.getElementById('petaIndonesiaSvg');
  var wrap = document.getElementById('svgMapWrap');
  var tooltip = document.getElementById('svgMapTooltip');
  var panelEyebrow = document.querySelector('.map-detail-eyebrow');
  var panelNama = document.getElementById('detailNama');
  var panelStat = document.getElementById('detailStat');
  var panelBar = document.getElementById('detailBar');
  var panelBarWrap = document.getElementById('detailBarWrap');
  var panelResepWrap = document.getElementById('detailResepWrap');
  var panelBtnResep = document.getElementById('detailBtnResep');
  var panelBtnGaleri = document.getElementById('detailBtnGaleri');

  // State viewBox SVG (default penuh: 0 0 1000 410)
  var fullBox = { x: 0, y: 0, w: 1000, h: 410 };
  var curBox = { x: 0, y: 0, w: 1000, h: 410 };
  var animFrame = null;

  function applyBox(b) {
    curBox = {
      x: Math.max(0, Math.min(1000 - b.w, b.x)),
      y: Math.max(0, Math.min(410 - b.h, b.y)),
      w: Math.max(260, Math.min(1000, b.w)),
      h: Math.max(106.6, Math.min(410, b.h))
    };
    if (svg) {
      svg.setAttribute('viewBox', curBox.x.toFixed(1) + ' ' + curBox.y.toFixed(1) + ' ' + curBox.w.toFixed(1) + ' ' + curBox.h.toFixed(1));
    }
  }

  function animateToBox(target) {
    if (animFrame) cancelAnimationFrame(animFrame);
    target = {
      w: Math.max(260, Math.min(1000, target.w)),
      h: Math.max(106.6, Math.min(410, target.h)),
      x: target.x,
      y: target.y
    };
    target.x = Math.max(0, Math.min(1000 - target.w, target.x));
    target.y = Math.max(0, Math.min(410 - target.h, target.y));

    if (prefersReduced) {
      applyBox(target);
      return;
    }

    var start = { x: curBox.x, y: curBox.y, w: curBox.w, h: curBox.h };
    var duration = 420;
    var t0 = performance.now();

    function step(now) {
      var p = Math.min(1, (now - t0) / duration);
      var ease = 1 - Math.pow(1 - p, 3);
      applyBox({
        x: start.x + (target.x - start.x) * ease,
        y: start.y + (target.y - start.y) * ease,
        w: start.w + (target.w - start.w) * ease,
        h: start.h + (target.h - start.h) * ease
      });
      if (p < 1) {
        animFrame = requestAnimationFrame(step);
      }
    }
    animFrame = requestAnimationFrame(step);
  }

  function zoomBy(factor) {
    var newW = Math.max(260, Math.min(1000, curBox.w * factor));
    var newH = newW * (410 / 1000);
    var cx = curBox.x + curBox.w / 2;
    var cy = curBox.y + curBox.h / 2;
    animateToBox({ x: cx - newW / 2, y: cy - newH / 2, w: newW, h: newH });
  }

  function focusRegionOnSvg(slug) {
    var pt = svgPins[slug];
    if (!pt) {
      animateToBox(fullBox);
      return;
    }
    var targetW = slug === 'maluku-dan-papua' ? 520 : 380;
    var targetH = targetW * (410 / 1000);
    animateToBox({
      x: pt.x - targetW / 2,
      y: pt.y - targetH / 2,
      w: targetW,
      h: targetH
    });
  }

  function updatePanel(region) {
    if (!region || !panelNama) return;
    if (panelEyebrow) panelEyebrow.textContent = region.wilayah;
    panelNama.textContent = region.nama;
    panelStat.textContent = region.resep + ' resep terdokumentasi · ' + region.foto + ' foto galeri';
    panelBar.style.width = region.persen + '%';
    if (panelBarWrap) panelBarWrap.setAttribute('aria-label', region.resep + ' resep');

    if (region.contoh && region.contoh.length > 0) {
      var listHtml = '<div class="small fw-semibold mb-2 text-muted-np">Resep populer dari daerah ini</div>'
        + '<ul class="map-detail-recipes list-unstyled mb-0">';
      region.contoh.forEach(function (item) {
        listHtml += '<li><a href="' + esc(item.url) + '" class="map-recipe-link">'
          + '<span>' + esc(item.judul) + '</span>'
          + '<i class="fa-solid fa-chevron-right" aria-hidden="true"></i>'
          + '</a></li>';
      });
      listHtml += '</ul>';
      panelResepWrap.innerHTML = listHtml;
    } else {
      panelResepWrap.innerHTML = '<div class="map-empty-box">'
        + '<p class="small text-muted-np mb-2">Belum ada resep yang terdokumentasi dari daerah ini.</p>'
        + '<a class="btn btn-sm btn-accent btn-tap" href="' + esc(writeUrl) + '">Tulis resep pertama</a>'
        + '</div>';
    }

    panelBtnResep.href = region.url_resep;
    panelBtnResep.textContent = 'Lihat resep ' + region.nama;
    panelBtnGaleri.href = region.url_galeri;
    panelBtnGaleri.textContent = 'Lihat foto galeri (' + region.foto + ')';

    document.querySelectorAll('[data-region-card]').forEach(function (card) {
      card.classList.toggle('is-selected', card.getAttribute('data-region-card') === region.slug);
    });
  }

  function selectRegion(slug, shouldZoom) {
    var region = bySlug[slug];
    if (!region) return;

    updatePanel(region);

    document.querySelectorAll('.svg-prov').forEach(function (el) {
      el.classList.toggle('is-selected', el.getAttribute('data-slug') === slug && el.getAttribute('data-mapped') === '1');
    });
    document.querySelectorAll('.svg-pin').forEach(function (el) {
      el.classList.toggle('is-selected', el.getAttribute('data-pin-slug') === slug);
    });

    if (shouldZoom) {
      focusRegionOnSvg(slug);
    }
  }

  function showTooltip(e, title, sub) {
    if (!tooltip || !wrap) return;
    var rect = wrap.getBoundingClientRect();
    var left = e.clientX - rect.left + 14;
    var top = e.clientY - rect.top - 12;
    tooltip.innerHTML = '<strong>' + esc(title) + '</strong><span>' + esc(sub) + '</span>';
    tooltip.classList.remove('d-none');

    var tipW = tooltip.offsetWidth || 160;
    var tipH = tooltip.offsetHeight || 44;
    if (left + tipW > rect.width - 10) left = e.clientX - rect.left - tipW - 14;
    if (top < 8) top = e.clientY - rect.top + 16;
    if (top + tipH > rect.height - 8) top = rect.height - tipH - 8;

    tooltip.style.left = Math.max(8, left) + 'px';
    tooltip.style.top = Math.max(8, top) + 'px';
  }

  function hideTooltip() {
    if (tooltip) tooltip.classList.add('d-none');
  }

  document.querySelectorAll('.svg-prov').forEach(function (el) {
    var slug = el.getAttribute('data-slug');
    var provName = el.getAttribute('data-prov');
    var isMapped = el.getAttribute('data-mapped') === '1';

    el.addEventListener('mousemove', function (e) {
      var info = bySlug[slug];
      var sub = isMapped && info
        ? (info.resep + ' resep · ' + info.foto + ' foto')
        : 'Kategori Lainnya (' + (info ? info.resep : 0) + ' resep)';
      showTooltip(e, isMapped && info ? info.nama : provName, sub);
    });
    el.addEventListener('mouseleave', hideTooltip);
    el.addEventListener('click', function () {
      selectRegion(slug, false);
    });
    el.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        selectRegion(slug, false);
      }
    });
  });

  document.querySelectorAll('.svg-pin').forEach(function (pin) {
    var slug = pin.getAttribute('data-pin-slug');
    pin.addEventListener('mousemove', function (e) {
      var info = bySlug[slug];
      if (info) showTooltip(e, info.nama, info.resep + ' resep · ' + info.foto + ' foto');
    });
    pin.addEventListener('mouseleave', hideTooltip);
    pin.addEventListener('click', function () {
      selectRegion(slug, false);
    });
    pin.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        selectRegion(slug, false);
      }
    });
  });

  // Drag untuk menggeser peta saat sedang diperbesar
  var dragging = false;
  var dragStart = null;
  if (svg) {
    svg.addEventListener('pointerdown', function (e) {
      if (curBox.w >= 995) return;
      if (e.target.closest('.svg-pin')) return;
      dragging = true;
      dragStart = { x: e.clientX, y: e.clientY, boxX: curBox.x, boxY: curBox.y };
      svg.classList.add('is-dragging');
    });
    window.addEventListener('pointermove', function (e) {
      if (!dragging || !dragStart) return;
      var rect = svg.getBoundingClientRect();
      var dx = (e.clientX - dragStart.x) * (curBox.w / rect.width);
      var dy = (e.clientY - dragStart.y) * (curBox.h / rect.height);
      applyBox({ x: dragStart.boxX - dx, y: dragStart.boxY - dy, w: curBox.w, h: curBox.h });
    });
    window.addEventListener('pointerup', function () {
      if (!dragging) return;
      dragging = false;
      dragStart = null;
      svg.classList.remove('is-dragging');
    });
  }

  var btnReset = document.getElementById('btnResetPeta');
  if (btnReset) {
    btnReset.addEventListener('click', function () {
      animateToBox(fullBox);
    });
  }

  var btnZoomIn = document.getElementById('btnZoomIn');
  if (btnZoomIn) {
    btnZoomIn.addEventListener('click', function () { zoomBy(0.72); });
  }

  var btnZoomOut = document.getElementById('btnZoomOut');
  if (btnZoomOut) {
    btnZoomOut.addEventListener('click', function () { zoomBy(1.38); });
  }

  document.querySelectorAll('.js-focus-region').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var slug = btn.getAttribute('data-slug');
      selectRegion(slug, true);
      var stage = document.getElementById('petaStage');
      if (stage) {
        stage.scrollIntoView({ behavior: prefersReduced ? 'auto' : 'smooth', block: 'start' });
      }
    });
  });

  document.querySelectorAll('.js-select-region').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var slug = btn.getAttribute('data-slug');
      selectRegion(slug, false);
      animateToBox(fullBox);
      var panel = document.getElementById('mapDetailPanel');
      if (panel) {
        panel.scrollIntoView({ behavior: prefersReduced ? 'auto' : 'smooth', block: 'nearest' });
      }
    });
  });
})();
</script>
@endpush
