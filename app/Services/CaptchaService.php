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

        if (!function_exists('imagettftext')) {
            return null;
        }

        $outW = 520;
        $outH = 150;
        $pad = 24;
        $w = 1050;
        $h = 420;
        $font = resource_path('fonts/DejaVuSerif-Bold.ttf');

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
    }
}
