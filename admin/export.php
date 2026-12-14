<?php
/**
 * FR-36: Export data user / artikel.
 *   format=excel -> file .xls (tabel HTML yang dibuka langsung oleh Microsoft Excel)
 *   format=pdf   -> halaman cetak rapi yang otomatis membuka dialog "Simpan sebagai PDF"
 */
require __DIR__ . '/../includes/init.php';
require_admin();

$data = ($_GET['data'] ?? '') === 'articles' ? 'articles' : 'users';
$format = ($_GET['format'] ?? '') === 'pdf' ? 'pdf' : 'excel';

if ($data === 'users') {
    $judul = 'Data User';
    $head = ['No', 'Nama', 'Username', 'Email', 'Telepon', 'Domisili', 'Role', 'Status', 'Tanggal Daftar'];
    $rows = array_map(fn($r) => [$r['nama'], $r['username'], $r['email'], $r['telp'], $r['alamat'], $r['role'], $r['status'], tanggal($r['created_at'])],
        $db->query('SELECT * FROM users ORDER BY created_at')->fetchAll());
} else {
    $judul = 'Data Artikel Resep';
    $head = ['No', 'Judul', 'Penulis', 'Daerah', 'Jenis', 'Porsi', 'Waktu (menit)', 'Kesulitan', 'Narasumber', 'Status', 'Dibaca', 'Tanggal'];
    $rows = array_map(fn($r) => [$r['judul'], $r['penulis'], $r['daerah'], $r['kategori'], $r['porsi'], $r['waktu_masak'], $r['kesulitan'], $r['narasumber'], $r['status'], $r['views'], tanggal($r['created_at'])],
        $db->query('SELECT a.*, u.nama penulis FROM articles a JOIN users u ON u.id = a.user_id ORDER BY a.created_at')->fetchAll());
}

$table = '<table border="1" cellpadding="4" cellspacing="0"><thead><tr>';
foreach ($head as $h) $table .= '<th>' . e($h) . '</th>';
$table .= '</tr></thead><tbody>';
foreach ($rows as $i => $r) {
    $table .= '<tr><td>' . ($i + 1) . '</td>';
    foreach ($r as $c) $table .= '<td>' . e($c) . '</td>';
    $table .= '</tr>';
}
$table .= '</tbody></table>';

if ($format === 'excel') {
    $file = 'nusantara-plate-' . $data . '-' . date('Ymd-His') . '.xls';
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $file . '"');
    echo "\xEF\xBB\xBF<html><head><meta charset=\"utf-8\"></head><body><h3>" . e($judul) . ' - Nusantara Plate</h3>'
       . '<p>Diekspor ' . e(tanggal(date('Y-m-d H:i:s'), true)) . '</p>' . $table . '</body></html>';
    exit;
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul) ?> · Nusantara Plate</title>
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
    <h1><?= e($judul) ?>, Nusantara Plate</h1>
    <p>Diekspor <?= e(tanggal(date('Y-m-d H:i:s'), true)) ?> WIB · <?= count($rows) ?> baris</p>
    <?= $table ?>
  </main>
  <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>
