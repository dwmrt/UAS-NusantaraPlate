@extends('layouts.panel')

@section('content')
@php $daerahList = config('nusantara.daerah'); @endphp

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <a class="kpi-tile kpi-tile-sogan" href="{{ route('admin.articles') }}">
      <span class="kpi-tile-label">Total Pembaca</span>
      <span class="kpi-tile-value">{{ number_format((int) $stat->total_views, 0, ',', '.') }}</span>
      <span class="kpi-tile-sub">{{ $stat->komentar > 0 ? 'Rating ' . $stat->avg_rating . '/5 · ' . (int) $stat->komentar . ' ulasan' : 'Pembaca artikel tayang' }}</span>
    </a>
  </div>
  <div class="col-6 col-xl-3">
    <a class="kpi-tile kpi-tile-daun" href="{{ route('admin.articles') }}">
      <span class="kpi-tile-label">Artikel Resep</span>
      <span class="kpi-tile-value">{{ (int) $stat->artikel }}</span>
      <span class="kpi-tile-sub">{{ (int) $stat->publish }} tayang{{ $stat->pending ? ' · ' . (int) $stat->pending . ' menunggu' : '' }}</span>
    </a>
  </div>
  <div class="col-6 col-xl-3">
    <a class="kpi-tile kpi-tile-nila" href="{{ route('admin.users') }}">
      <span class="kpi-tile-label">User Terdaftar</span>
      <span class="kpi-tile-value">{{ (int) $stat->users }}</span>
      <span class="kpi-tile-sub">{{ (int) $stat->aktif_users }} aktif{{ $stat->nonaktif ? ' · ' . (int) $stat->nonaktif . ' nonaktif' : '' }}</span>
    </a>
  </div>
  <div class="col-6 col-xl-3">
    <a class="kpi-tile kpi-tile-manggis" href="{{ route('admin.galleries') }}">
      <span class="kpi-tile-label">Galeri &amp; Pesan</span>
      <span class="kpi-tile-value">{{ (int) $stat->foto }}</span>
      <span class="kpi-tile-sub">Foto galeri · {{ (int) $stat->pesan }} pesan masuk</span>
    </a>
  </div>
</div>

<div class="row g-3 g-lg-4 mb-4">
  <div class="col-xl-6">
    <section class="dash-card">
      <div class="dash-head">
        <h2>Tren Bulanan</h2>
        <div class="dash-legend" aria-hidden="true">
          <span><i class="dash-dot" style="background:#2E1F1A"></i>User</span>
          <span><i class="dash-dot" style="background:#A64B2A"></i>Artikel</span>
          <span><i class="dash-dot" style="background:#7A4E2D"></i>Galeri</span>
        </div>
        <div class="dropdown">
          <button class="btn btn-pill-dark dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Export</button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="{{ route('admin.export', ['data' => 'users', 'format' => 'excel']) }}"><i class="fa-solid fa-file-excel fa-fw me-2 text-success" aria-hidden="true"></i>User ke Excel</a></li>
            <li><a class="dropdown-item" href="{{ route('admin.export', ['data' => 'articles', 'format' => 'excel']) }}"><i class="fa-solid fa-file-excel fa-fw me-2 text-success" aria-hidden="true"></i>Artikel ke Excel</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="{{ route('admin.export', ['data' => 'users', 'format' => 'pdf']) }}" target="_blank" rel="noopener"><i class="fa-solid fa-file-pdf fa-fw me-2 text-danger" aria-hidden="true"></i>User ke PDF</a></li>
            <li><a class="dropdown-item" href="{{ route('admin.export', ['data' => 'articles', 'format' => 'pdf']) }}" target="_blank" rel="noopener"><i class="fa-solid fa-file-pdf fa-fw me-2 text-danger" aria-hidden="true"></i>Artikel ke PDF</a></li>
          </ul>
        </div>
      </div>
      <div class="chart-box flex-fill">
        <canvas id="chartTren" role="img" aria-label="Grafik batang berkelompok jumlah user, artikel, dan galeri dalam 7 bulan terakhir"></canvas>
      </div>
    </section>
  </div>

  <div class="col-md-6 col-xl-3">
    <section class="dash-card">
      <div class="dash-head">
        <h2>Jenis Hidangan</h2>
        <a class="btn btn-pill-dark" href="{{ route('admin.articles') }}">Detail</a>
      </div>
      @if ($perJenis)
        <div class="doughnut-wrap">
          <div class="chart-box-sm"><canvas id="chartJenis" role="img" aria-label="Diagram donat sebaran artikel menurut jenis hidangan"></canvas></div>
          <div class="doughnut-center">
            <strong>{{ $totalJenis }}</strong>
            <span>total resep</span>
          </div>
        </div>
        <ul class="legend-grid mt-auto">
          @foreach ($perJenis as $i => $j)
            @php $col = $jenisColors[$i % count($jenisColors)]; @endphp
            <li title="{{ $j->label }}: {{ (int) $j->n }}">
              <span class="dash-dot" style="background:{{ $col }}" aria-hidden="true"></span>
              <span class="text-truncate">{{ $j->label }}</span>
            </li>
          @endforeach
        </ul>
      @else
        <p class="text-muted-np small my-auto">Belum ada artikel.</p>
      @endif
    </section>
  </div>

  <div class="col-md-6 col-xl-3">
    <section class="dash-card">
      <div class="dash-head">
        <h2>Resep Terpopuler</h2>
      </div>
      @if ($topArticles)
        <ul class="tx-list">
          @foreach ($topArticles as $a)
            <li class="tx-row">
              <a class="tx-title text-truncate" href="{{ route('articles.show', $a->id) }}">{{ $a->judul }}</a>
              <span class="tx-pill">{{ $a->daerah }}</span>
              <span class="tx-val">{{ number_format((int) $a->views, 0, ',', '.') }}</span>
            </li>
          @endforeach
        </ul>
      @else
        <p class="text-muted-np small my-auto">Belum ada resep tayang.</p>
      @endif
      <a class="btn btn-accent w-100 mt-auto" href="{{ route('admin.articles') }}">Lihat semua resep</a>
    </section>
  </div>
</div>

<div class="row g-3 g-lg-4">
  <div class="col-xl-6">
    <section class="dash-card">
      <div class="dash-head">
        <h2>Aktivitas &amp; Moderasi</h2>
        <a class="btn btn-pill-dark" href="{{ route('admin.articles.create') }}">+ Resep</a>
      </div>
      <div class="ticket-pills" role="tablist" aria-label="Saring aktivitas">
        <button type="button" class="ticket-pill active" data-feed-filter="all" aria-pressed="true">Semua</button>
        <button type="button" class="ticket-pill" data-feed-filter="publish" aria-pressed="false">Tayang</button>
        <button type="button" class="ticket-pill" data-feed-filter="pending" aria-pressed="false">Menunggu ({{ (int) $stat->pending }})</button>
        <button type="button" class="ticket-pill" data-feed-filter="pesan" aria-pressed="false">Pesan ({{ (int) $stat->pesan }})</button>
      </div>
      <div id="adminFeedList">
        @foreach ($feedItems as $it)
          <div class="ticket-row" data-feed-group="{{ $it['group'] }}">
            <img src="{{ $it['avatar'] }}" class="avatar-sm flex-shrink-0" alt="" width="30" height="30" loading="lazy">
            <div class="min-w-0 flex-fill">
              <a class="fw-medium text-body text-decoration-none d-block text-truncate" href="{{ $it['href'] }}">{{ $it['title'] }}</a>
              <small class="text-muted-np d-block text-truncate">{{ $it['who'] }} · {{ $it['meta'] }}</small>
            </div>
            <div class="flex-shrink-0">{!! $it['badge'] !!}</div>
          </div>
        @endforeach
        <p id="adminFeedEmpty" class="text-muted-np small mb-0 py-3 d-none">Tidak ada data pada filter ini.</p>
      </div>
    </section>
  </div>

  <div class="col-xl-6">
    <section class="dash-card">
      <div class="dash-head">
        <h2>Sebaran Daerah</h2>
        <div class="dash-legend">
          <span><i class="dash-dot" style="background:#2E1F1A"></i>{{ (int) $stat->daerah_aktif }} daerah aktif</span>
          <span><i class="dash-dot" style="background:#E6DDD3"></i>{{ max(0, count($daerahList) - (int) $stat->daerah_aktif) }} belum terisi</span>
        </div>
      </div>
      @if ($perDaerah)
        <div class="chart-box flex-fill">
          <canvas id="chartDaerah" role="img" aria-label="Grafik sebaran resep menurut daerah di Nusantara"></canvas>
        </div>
      @else
        <p class="text-muted-np small my-auto">Belum ada resep yang terdokumentasi.</p>
      @endif
    </section>
  </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
  const D = @json($chartData);
  const INK = '#63554E', GRID = '#EAE2D8';
  Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif";
  Chart.defaults.color = INK;

  const elTren = document.getElementById('chartTren');
  if (elTren) {
    new Chart(elTren, {
      type: 'bar',
      data: {
        labels: D.tren.labels,
        datasets: [
          { label: 'User', data: D.tren.users, backgroundColor: '#2E1F1A', borderRadius: 4, maxBarThickness: 14 },
          { label: 'Artikel', data: D.tren.art, backgroundColor: '#A64B2A', borderRadius: 4, maxBarThickness: 14 },
          { label: 'Galeri', data: D.tren.gal, backgroundColor: '#7A4E2D', borderRadius: 4, maxBarThickness: 14 },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: { backgroundColor: '#2E1F1A', padding: 10 },
        },
        scales: {
          y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: GRID }, border: { display: false } },
          x: { grid: { display: false }, border: { color: GRID } },
        },
      },
    });
  }

  const elJenis = document.getElementById('chartJenis');
  if (elJenis && D.jenis.data.length) {
    new Chart(elJenis, {
      type: 'doughnut',
      data: {
        labels: D.jenis.labels,
        datasets: [{
          data: D.jenis.data,
          backgroundColor: D.jenis.colors,
          borderColor: '#FFFFFF',
          borderWidth: 2,
          hoverOffset: 4,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '64%',
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: '#2E1F1A',
            padding: 10,
            callbacks: { label: c => ' ' + c.label + ': ' + c.parsed + ' resep' },
          },
        },
      },
    });
  }

  const elDaerah = document.getElementById('chartDaerah');
  if (elDaerah && D.daerah.data.length) {
    new Chart(elDaerah, {
      type: 'bar',
      data: {
        labels: D.daerah.labels,
        datasets: [{
          data: D.daerah.data,
          backgroundColor: '#2E1F1A',
          hoverBackgroundColor: '#A64B2A',
          borderRadius: { topRight: 5, bottomRight: 5 },
          borderSkipped: false,
          maxBarThickness: 22,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: 'y',
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: '#2E1F1A',
            padding: 10,
            displayColors: false,
            callbacks: { label: c => c.parsed.x + ' artikel resep' },
          },
        },
        scales: {
          x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: GRID }, border: { display: false } },
          y: { grid: { display: false }, border: { color: GRID } },
        },
      },
    });
  }

  const pills = document.querySelectorAll('[data-feed-filter]');
  const rows = document.querySelectorAll('#adminFeedList [data-feed-group]');
  const empty = document.getElementById('adminFeedEmpty');
  pills.forEach(btn => {
    btn.addEventListener('click', () => {
      const f = btn.dataset.feedFilter;
      pills.forEach(b => {
        const active = b === btn;
        b.classList.toggle('active', active);
        b.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      let shown = 0;
      rows.forEach(r => {
        const ok = f === 'all' || r.dataset.feedGroup === f;
        r.classList.toggle('d-none', !ok);
        if (ok) shown++;
      });
      if (empty) empty.classList.toggle('d-none', shown > 0);
    });
  });
})();
</script>
@endpush
