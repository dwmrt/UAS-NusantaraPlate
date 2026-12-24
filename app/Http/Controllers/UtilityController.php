<?php

namespace App\Http\Controllers;

use App\Services\CaptchaService;
use App\Services\NusantaraValidator;
use App\Services\UploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UtilityController extends Controller
{
    public function checkUnique(Request $request)
    {
        $field = (string) $request->query('field', '');
        $value = trim((string) $request->query('value', ''));
        if (!in_array($field, ['username', 'email'], true) || $value === '') {
            return response()->json(['error' => 'Parameter tidak valid'], 400);
        }
        $exceptId = Auth::check() && Auth::user()->isAdmin() ? (int) $request->query('except', 0) : 0;
        return response()->json([
            'taken' => NusantaraValidator::existsInUsers($field, $value, $exceptId),
        ]);
    }

    public function captchaImage(Request $request)
    {
        $forceNew = !empty($request->query('baru'));
        $png = CaptchaService::renderPng($forceNew);

        if ($png === null) {
            $svg = CaptchaService::renderSvg($forceNew);
            return response($svg, 200)
                ->header('Content-Type', 'image/svg+xml; charset=utf-8')
                ->header('Cache-Control', 'no-store, max-age=0');
        }

        return response($png, 200)
            ->header('Content-Type', 'image/png')
            ->header('Cache-Control', 'no-store, max-age=0');
    }

    public function serveMedia(Request $request, string $folder, string $file)
    {
        $row = UploadService::fetch($folder, $file);
        if (!$row) {
            return redirect()->route('placeholder', [
                'avatar' => $folder === 'profil' ? 1 : 0,
                't'      => (string) $request->query('t', 'Nusantara Plate'),
            ]);
        }

        return response($row->content, 200)
            ->header('Content-Type', $row->mime)
            ->header('Cache-Control', 'public, max-age=86400');
    }

    public function placeholder(Request $request)
    {
        $t = mb_substr(trim((string) $request->query('t', 'Nusantara Plate')), 0, 40);
        $esc = fn (string $s) => htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $palettes = [
            ['#A64B2A', '#F6E6DB'], ['#2E1F1A', '#EAE1DC'], ['#7A4E2D', '#F3E8DE'],
            ['#3E6251', '#E3ECE7'], ['#8C3D21', '#F5E1D6'], ['#5C463C', '#ECE5E0'],
        ];
        [$fg, $bg] = $palettes[abs(crc32($t)) % count($palettes)];
        $fs = (int) max(22, min(40, 1080 / max(1, mb_strlen($t))));

        if (!empty($request->query('avatar'))) {
            $words = preg_split('/\s+/', $t);
            $ini = mb_strtoupper(mb_substr($words[0] ?? 'N', 0, 1) . mb_substr($words[1] ?? '', 0, 1));
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect width="100" height="100" fill="' . $fg . '"/>'
                 . '<text x="50" y="50" dy=".35em" text-anchor="middle" font-family="Georgia,serif" font-size="40" fill="#FBF7F2">' . $esc($ini) . '</text></svg>';

            return response($svg, 200)
                ->header('Content-Type', 'image/svg+xml; charset=utf-8')
                ->header('Cache-Control', 'public, max-age=3600');
        }

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 600" role="img" aria-label="' . $esc($t) . '">'
             . '<defs><pattern id="k" width="60" height="60" patternUnits="userSpaceOnUse"><g fill="none" stroke="' . $fg . '" stroke-width="1.4" opacity=".14">'
             . '<ellipse cx="30" cy="15" rx="7" ry="13"/><ellipse cx="30" cy="45" rx="7" ry="13"/>'
             . '<ellipse cx="15" cy="30" rx="13" ry="7"/><ellipse cx="45" cy="30" rx="13" ry="7"/>'
             . '<circle cx="30" cy="30" r="2.5"/></g></pattern></defs>'
             . '<rect width="800" height="600" fill="' . $bg . '"/>'
             . '<rect width="800" height="600" fill="url(#k)"/>'
             . '<g transform="translate(400 245)" fill="none" stroke="' . $fg . '" stroke-width="5" stroke-linecap="round" stroke-linejoin="round">'
             . '<path d="M-85 0H85C80 58 45 88 0 88S-80 58-85 0Z" fill="' . $fg . '" fill-opacity=".14"/>'
             . '<path d="M-98 0H98"/><path d="M-36 96H36"/>'
             . '<path d="M-28-22c0-18 14-18 14-36"/><path d="M0-26c0-18 14-18 14-36"/><path d="M28-22c0-18 14-18 14-36"/>'
             . '</g>'
             . '<text x="400" y="405" text-anchor="middle" font-family="Georgia,serif" font-size="' . $fs . '" font-weight="700" fill="' . $fg . '">' . $esc($t) . '</text>'
             . '<text x="400" y="445" text-anchor="middle" font-family="system-ui,sans-serif" font-size="16" fill="' . $fg . '" opacity=".75">Nusantara Plate · Foto belum diunggah</text>'
             . '</svg>';

        return response($svg, 200)
            ->header('Content-Type', 'image/svg+xml; charset=utf-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }
}
