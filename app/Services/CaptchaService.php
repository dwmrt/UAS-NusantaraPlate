<?php

namespace App\Services;

use Illuminate\Support\Facades\Session;

class CaptchaService
{
    public const LENGTH = 6;

    private const CHARS = 'ABCDEFGHJKMNPQRTUVWXYabdefghkmnpqrtuy346789';

    public static function generate(): string
    {
        $code = '';
        $max = strlen(self::CHARS) - 1;
        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::CHARS[random_int(0, $max)];
        }
        Session::put('captcha_display', $code);
        Session::put('captcha', strtoupper($code));
        return $code;
    }

    public static function validate(mixed $answer): bool
    {
        $answer = strtoupper(trim((string) $answer));
        $expected = Session::get('captcha');
        $ok = is_string($expected) && $answer !== '' && hash_equals($expected, $answer);
        Session::forget(['captcha', 'captcha_display']);
        return $ok;
    }

    public static function renderPng(bool $forceNew = false): ?string
    {
        if ($forceNew || !Session::has('captcha_display')) {
            self::generate();
        }
        $code = (string) Session::get('captcha_display');

        if (
            !empty($_ENV['VERCEL'])
            || !empty($_SERVER['VERCEL'])
            || getenv('VERCEL') !== false
            || !function_exists('imagettftext')
        ) {
            return null;
        }

        $outW = 520;
        $outH = 150;
        $pad = 24;
        $w = 1050;
        $h = 420;
        $font = resource_path('fonts/DejaVuSerif-Bold.ttf');
        if (!is_file($font)) {
            return null;
        }

        try {
        $src = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($src, 255, 255, 255);
        $ink = imagecolorallocate($src, 46, 31, 26); // Kopi Tubruk
        imagefilledrectangle($src, 0, 0, $w, $h, $white);

        $x = 120;
        $start = $x;
        foreach (str_split($code) as $ch) {
            $sz = 108 + random_int(-8, 8);
            $y = (int) ($h / 2 + 40 + random_int(-10, 10));
            imagettftext($src, $sz, random_int(-14, 14), $x, $y, $ink, $font, $ch);
            $bb = imagettfbbox($sz, 0, $font, $ch);
            $x += (int) (($bb[2] - $bb[0]) * 0.98) + random_int(-4, 2);
        }
        $span = max(1, $x - $start);

        $dst = imagecreatetruecolor($w, $h);
        imagefilledrectangle($dst, 0, 0, $w, $h, imagecolorallocate($dst, 255, 255, 255));
        $ax = random_int(5, 8);
        $px = random_int(200, 280);
        $fx = mt_rand() / mt_getrandmax() * M_PI * 2;
        $ay = random_int(10, 16);
        $py = random_int(380, 520);
        $fy = mt_rand() / mt_getrandmax() * M_PI * 2;
        $arc = (random_int(0, 1) ? 1 : -1) * random_int(30, 50);

        $minX = $w;
        $minY = $h;
        $maxX = 0;
        $maxY = 0;
        for ($dy = 0; $dy < $h; $dy++) {
            for ($dx = 0; $dx < $w; $dx++) {
                $t = min(1, max(0, ($dx - $start) / $span));
                $sx = (int) ($dx + $ax * sin(2 * M_PI * $dy / $px + $fx));
                $sy = (int) ($dy + $ay * sin(2 * M_PI * $dx / $py + $fy) - $arc * sin(M_PI * $t));
                if ($sx < 0 || $sx >= $w || $sy < 0 || $sy >= $h) {
                    continue;
                }
                $c = imagecolorat($src, $sx, $sy);
                if ($c === $white) {
                    continue;
                }
                imagesetpixel($dst, $dx, $dy, $c);
                if ($dx < $minX) $minX = $dx;
                if ($dx > $maxX) $maxX = $dx;
                if ($dy < $minY) $minY = $dy;
                if ($dy > $maxY) $maxY = $dy;
            }
        }

        $out = imagecreatetruecolor($outW, $outH);
        imagefilledrectangle($out, 0, 0, $outW, $outH, imagecolorallocate($out, 255, 255, 255));
        $bw = max(1, $maxX - $minX + 1);
        $bh = max(1, $maxY - $minY + 1);
        $scale = min(($outW - 2 * $pad) / $bw, ($outH - 2 * $pad) / $bh);
        $tw = (int) ($bw * $scale);
        $th = (int) ($bh * $scale);
        imagecopyresampled($out, $dst, (int) (($outW - $tw) / 2), (int) (($outH - $th) / 2), $minX, $minY, $tw, $th, $bw, $bh);

        ob_start();
        imagepng($out);
        $png = ob_get_clean();

        imagedestroy($src);
        imagedestroy($dst);
        imagedestroy($out);

        return $png ?: null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function renderSvg(bool $forceNew = false): string
    {
        if ($forceNew || !Session::has('captcha_display')) {
            self::generate();
        }
        $code = (string) Session::get('captcha_display');
        $esc = fn (string $s) => htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');

        $noise = '';
        for ($i = 0; $i < 4; $i++) {
            $y1 = random_int(20, 130);
            $y2 = random_int(20, 130);
            $cy = random_int(10, 140);
            $noise .= '<path d="M 10 ' . $y1 . ' Q 260 ' . $cy . ' 510 ' . $y2 . '" fill="none" stroke="#C7B6A6" stroke-width="2" opacity="0.7"/>';
        }
        for ($i = 0; $i < 18; $i++) {
            $noise .= '<circle cx="' . random_int(15, 505) . '" cy="' . random_int(15, 135) . '" r="' . random_int(1, 3) . '" fill="#A64B2A" opacity="0.28"/>';
        }

        $letters = '';
        $chars = str_split($code);
        $step = 68;
        $startX = 72;
        foreach ($chars as $idx => $ch) {
            $x = $startX + $idx * $step + random_int(-6, 6);
            $y = 98 + random_int(-14, 14);
            $rot = random_int(-18, 18);
            $sz = random_int(56, 66);
            $fill = ($idx % 3 === 1) ? '#8C3D21' : '#2E1F1A';
            $letters .= '<text x="' . $x . '" y="' . $y . '" transform="rotate(' . $rot . ' ' . $x . ' ' . $y . ')"'
                . ' font-family="Georgia,Times New Roman,serif" font-size="' . $sz . '" font-weight="700" fill="' . $fill . '">'
                . $esc($ch) . '</text>';
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 520 150" width="520" height="150">'
            . '<rect width="520" height="150" fill="#FFFFFF"/>'
            . $noise
            . $letters
            . '</svg>';
    }
}
