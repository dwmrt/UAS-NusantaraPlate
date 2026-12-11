<?php
/**
 * Ilustrasi SVG pengganti foto (dipakai bila foto belum diunggah).
 * ?t=Teks  &avatar=1 untuk avatar inisial.
 */
header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');

$t = mb_substr(trim((string)($_GET['t'] ?? 'Nusantara Plate')), 0, 40);
$esc = fn($s) => htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
$palettes = [
    ['#B85D3B', '#F3E3D9'], ['#1C2536', '#E4E0D8'], ['#7A5236', '#F1E7DA'],
    ['#4F6B5A', '#E3EBE2'], ['#8E3B2E', '#F4DFD8'], ['#3D4F6E', '#E2E7EF'],
];
[$fg, $bg] = $palettes[abs(crc32($t)) % count($palettes)];
// Ukuran huruf menyesuaikan panjang nama agar tidak keluar dari bingkai 800px
$fs = (int)max(22, min(40, 1080 / max(1, mb_strlen($t))));

if (!empty($_GET['avatar'])) {
    $words = preg_split('/\s+/', $t);
    $ini = mb_strtoupper(mb_substr($words[0] ?? 'N', 0, 1) . mb_substr($words[1] ?? '', 0, 1));
    echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect width="100" height="100" fill="' . $fg . '"/>'
       . '<text x="50" y="50" dy=".35em" text-anchor="middle" font-family="Georgia,serif" font-size="40" fill="#F9F8F6">' . $esc($ini) . '</text></svg>';
    exit;
}
?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 600" role="img" aria-label="<?= $esc($t) ?>">
  <defs>
    <pattern id="k" width="60" height="60" patternUnits="userSpaceOnUse">
      <g fill="none" stroke="<?= $fg ?>" stroke-width="1.4" opacity=".14">
        <ellipse cx="30" cy="15" rx="7" ry="13"/><ellipse cx="30" cy="45" rx="7" ry="13"/>
        <ellipse cx="15" cy="30" rx="13" ry="7"/><ellipse cx="45" cy="30" rx="13" ry="7"/>
      </g>
    </pattern>
  </defs>
  <rect width="800" height="600" fill="<?= $bg ?>"/>
  <rect width="800" height="600" fill="url(#k)"/>
  <g transform="translate(400 270)">
    <ellipse cx="0" cy="18" rx="170" ry="30" fill="<?= $fg ?>" opacity=".18"/>
    <circle r="130" fill="#FFFFFF" stroke="<?= $fg ?>" stroke-width="4"/>
    <circle r="96" fill="none" stroke="<?= $fg ?>" stroke-width="2" stroke-dasharray="4 8"/>
    <path d="M-60 10 q60 -80 120 0 q-60 50 -120 0z" fill="<?= $fg ?>" opacity=".85"/>
    <circle cx="-20" cy="-10" r="9" fill="#FFFFFF" opacity=".7"/>
    <circle cx="18" cy="-4" r="6" fill="#FFFFFF" opacity=".6"/>
  </g>
  <text x="400" y="500" text-anchor="middle" font-family="Georgia,'Playfair Display',serif" font-size="<?= $fs ?>" font-weight="700" fill="<?= $fg ?>"><?= $esc($t) ?></text>
  <text x="400" y="545" text-anchor="middle" font-family="Arial,sans-serif" font-size="22" fill="#4A515C">Ilustrasi sementara, foto belum diunggah</text>
</svg>
