@php use App\Support\Nusantara; @endphp
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $judul }} · Nusantara Plate</title>
  <style>
    body { font-family: Arial, sans-serif; color: #2E1F1A; margin: 24px; font-size: 12px; }
    h1 { font-family: Georgia, serif; font-size: 20px; margin: 0 0 4px; }
    p { color: #63554E; margin: 0 0 16px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #E6DDD3 !important; padding: 6px 8px; text-align: left; vertical-align: top; }
    th { background: #2E1F1A; color: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    tr:nth-child(even) td { background: #FBF7F2; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .bar { margin-bottom: 16px; }
    .bar button { background: #A64B2A; color: #fff; border: 0; padding: 10px 16px; border-radius: 8px; cursor: pointer; font-size: 14px; }
    @media print { .bar { display: none; } body { margin: 0; } @page { size: landscape; margin: 12mm; } }
  </style>
</head>
<body>
  <main>
    <div class="bar"><button type="button" onclick="window.print()">Simpan sebagai PDF / Cetak</button></div>
    <h1>{{ $judul }}, Nusantara Plate</h1>
    <p>Diekspor {{ Nusantara::tanggal(date('Y-m-d H:i:s'), true) }} WIB · {{ $rowCount }} baris</p>
    {!! $table !!}
  </main>
  <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>
