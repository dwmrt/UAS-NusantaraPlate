<?php
/**
 * Gambar captcha: huruf dan angka yang diputar, digeser, lalu seluruh gambar dibengkokkan bergelombang.
 * ?baru=1 membuat kode baru (dipakai tombol "Ganti Kode"). Butuh ekstensi GD dengan FreeType.
 */
require __DIR__ . '/../includes/init.php';

if (!empty($_GET['baru']) || empty($_SESSION['captcha_display'])) {
    captcha_new();
}
$code = $_SESSION['captcha_display'];
session_write_close(); // lepas kunci sesi lebih awal, render gambar butuh waktu

header('Cache-Control: no-store, max-age=0');

if (!function_exists('imagettftext')) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Ekstensi GD belum aktif. Lihat README bagian "Mengaktifkan GD".';
    exit;
}

// Ukuran gambar akhir. Huruf digambar besar di kanvas kerja yang lega, lalu diperkecil (tepi jadi halus).
const OUT_W = 520, OUT_H = 150, PAD = 24;
$w = 1050;
$h = 420;
$font = ROOT_PATH . '/includes/fonts/DejaVuSerif-Bold.ttf';

$src = imagecreatetruecolor($w, $h);
$white = imagecolorallocate($src, 255, 255, 255);
$ink = imagecolorallocate($src, 20, 24, 34);
imagefilledrectangle($src, 0, 0, $w, $h, $white);

// 1. Tiap karakter diberi ukuran, sudut, dan tinggi acak; jaraknya rapat agar saling menempel
$x = 120;
$start = $x;
foreach (str_split($code) as $ch) {
    $sz = 108 + random_int(-8, 8);
    $y = (int)($h / 2 + 40 + random_int(-10, 10));
    imagettftext($src, $sz, random_int(-14, 14), $x, $y, $ink, $font, $ch);
    // Jarak dihitung dari lebar huruf sebelum diputar, agar huruf miring tidak meninggalkan celah lebar
    $bb = imagettfbbox($sz, 0, $font, $ch);
    $x += (int)(($bb[2] - $bb[0]) * 0.98) + random_int(-4, 2);
}
$span = max(1, $x - $start);

// 2. Bengkokkan: gelombang sinus halus ke dua arah, ditambah lengkung besar sepanjang teks seperti pita
$dst = imagecreatetruecolor($w, $h);
imagefilledrectangle($dst, 0, 0, $w, $h, imagecolorallocate($dst, 255, 255, 255));
$ax = random_int(5, 8);   $px = random_int(200, 280); $fx = mt_rand() / mt_getrandmax() * M_PI * 2;
$ay = random_int(10, 16); $py = random_int(380, 520); $fy = mt_rand() / mt_getrandmax() * M_PI * 2;
$arc = (random_int(0, 1) ? 1 : -1) * random_int(30, 50); // positif: bagian tengah turun
$minX = $w; $minY = $h; $maxX = 0; $maxY = 0;
for ($dy = 0; $dy < $h; $dy++) {
    for ($dx = 0; $dx < $w; $dx++) {
        $t = min(1, max(0, ($dx - $start) / $span));
        $sx = (int)($dx + $ax * sin(2 * M_PI * $dy / $px + $fx));
        $sy = (int)($dy + $ay * sin(2 * M_PI * $dx / $py + $fy) - $arc * sin(M_PI * $t));
        if ($sx < 0 || $sx >= $w || $sy < 0 || $sy >= $h) continue;
        $c = imagecolorat($src, $sx, $sy);
        if ($c === $white) continue;
        imagesetpixel($dst, $dx, $dy, $c);
        if ($dx < $minX) $minX = $dx;
        if ($dx > $maxX) $maxX = $dx;
        if ($dy < $minY) $minY = $dy;
        if ($dy > $maxY) $maxY = $dy;
    }
}

// 3. Potong area huruf dan letakkan di tengah gambar akhir dengan skala yang pas (tidak pernah terpotong)
$out = imagecreatetruecolor(OUT_W, OUT_H);
imagefilledrectangle($out, 0, 0, OUT_W, OUT_H, imagecolorallocate($out, 255, 255, 255));
$bw = $maxX - $minX + 1;
$bh = $maxY - $minY + 1;
$scale = min((OUT_W - 2 * PAD) / $bw, (OUT_H - 2 * PAD) / $bh);
$tw = (int)($bw * $scale);
$th = (int)($bh * $scale);
imagecopyresampled($out, $dst, (int)((OUT_W - $tw) / 2), (int)((OUT_H - $th) / 2), $minX, $minY, $tw, $th, $bw, $bh);

header('Content-Type: image/png');
imagepng($out);
imagedestroy($src);
imagedestroy($dst);
imagedestroy($out);
