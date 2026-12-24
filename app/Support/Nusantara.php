<?php

namespace App\Support;

use Illuminate\Support\Facades\Session;

class Nusantara
{
    public const ARTICLE_CARD_SELECT = 'a.id, a.judul, a.daerah, a.kategori, a.ringkasan, a.asal_usul, a.gambar, a.waktu_masak,
        a.kesulitan, a.views, a.created_at, u.nama AS penulis, u.username AS penulis_username,
        (SELECT ROUND(AVG(c.rating),1) FROM comments c WHERE c.article_id = a.id) AS rating';

    public static function tanggal(?string $datetime, bool $withTime = false): string
    {
        if (!$datetime) {
            return '-';
        }
        $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $t = strtotime($datetime);
        $s = date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
        return $withTime ? $s . ', ' . date('H:i', $t) : $s;
    }

    public static function excerpt(string $text, int $len = 120): string
    {
        $text = trim((string) preg_replace('/\s+/', ' ', $text));
        return mb_strlen($text) > $len ? mb_substr($text, 0, $len) . '…' : $text;
    }

    public static function lines(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $text)), 'strlen'));
    }

    private const BUNDLED_UPLOADS = [
        'artikel' => [
            'coto-makassar.jpg', 'es-dawet-ayu.jpg', 'getuk-pisang.jpg', 'gudeg.jpg',
            'karedok-sunda.jpg', 'papeda-kuah-kuning.jpg', 'pempek.jpg', 'rawon.jpg',
            'rendang.jpg', 'sambal-matah.jpg', 'soto-lamongan.jpg', 'tahu-takwa.jpg',
        ],
        'galeri' => [
            'es-dawet-ayu.jpg', 'getuk-pisang.jpg', 'gudeg-kendil.jpg', 'karedok-sunda.jpg',
            'papeda-kuah-kuning.jpg', 'pempek-lenjer.jpg', 'rawon-setan.jpg', 'rendang-lebaran.jpg',
            'sambal-matah.jpg', 'soto-lamongan.jpg', 'tahu-takwa-goreng.jpg',
        ],
        'profil' => [
            'avatar-elise.jpg',
        ],
    ];

    private static function isBundledUpload(string $folder, string $file): bool
    {
        return in_array($file, self::BUNDLED_UPLOADS[$folder] ?? [], true);
    }

    private static function isDynamicUploadName(string $file): bool
    {
        return (bool) preg_match('/^\d{14}_[a-f0-9]{16}\.(jpg|png)$/i', $file);
    }

    public static function imgSrc(?string $file, string $folder, string $label = ''): string
    {
        if ($file && (is_file(public_path("uploads/$folder/$file")) || self::isBundledUpload($folder, $file))) {
            return asset("uploads/$folder/" . rawurlencode($file));
        }
        if ($file && \App\Services\UploadService::usesDatabaseStorage() && self::isDynamicUploadName($file)) {
            return route('media.show', ['folder' => $folder, 'file' => $file, 't' => $label ?: 'Nusantara Plate']);
        }
        return route('placeholder', ['t' => $label ?: 'Nusantara Plate']);
    }

    public static function avatarSrc(?string $file, string $nama): string
    {
        if ($file && (is_file(public_path("uploads/profil/$file")) || self::isBundledUpload('profil', $file))) {
            return asset('uploads/profil/' . rawurlencode($file));
        }
        if ($file && \App\Services\UploadService::usesDatabaseStorage() && self::isDynamicUploadName($file)) {
            return route('media.show', ['folder' => 'profil', 'file' => $file, 't' => $nama ?: 'N P']);
        }
        return route('placeholder', ['avatar' => 1, 't' => $nama ?: 'N P']);
    }

    public static function hasPhoto(?string $file): bool
    {
        if (!$file) {
            return false;
        }
        if (is_file(public_path('uploads/profil/' . $file)) || self::isBundledUpload('profil', $file)) {
            return true;
        }
        return \App\Services\UploadService::usesDatabaseStorage() && self::isDynamicUploadName($file);
    }

    public static function statusBadge(string $status): string
    {
        $label = [
            'publish'  => 'Tayang',
            'pending'  => 'Menunggu',
            'aktif'    => 'Aktif',
            'nonaktif' => 'Nonaktif',
        ][$status] ?? $status;

        return '<span class="badge badge-status-' . e($status) . '">' . e($label) . '</span>';
    }

    public static function flash(string $type, string $message): void
    {
        $flashes = Session::get('np_flashes', []);
        $flashes[] = ['type' => $type, 'message' => $message];
        Session::put('np_flashes', $flashes);
    }

    public static function getFlashes(): array
    {
        return Session::pull('np_flashes', []);
    }

    public static function options(array $list, ?string $selected, string $placeholder = 'Pilih salah satu', bool $assoc = false): string
    {
        $html = '<option value="">' . e($placeholder) . '</option>';
        foreach ($list as $k => $v) {
            $val = $assoc ? $k : $v;
            $html .= '<option value="' . e($val) . '"' . ((string) $selected === (string) $val ? ' selected' : '') . '>' . e($v) . '</option>';
        }
        return $html;
    }

    public static function paginationLinks(int $page, int $pages, array $query = []): string
    {
        if ($pages <= 1) {
            return '';
        }
        $html = '<nav aria-label="Navigasi halaman"><ul class="pagination np-pagination justify-content-center flex-wrap">';
        $link = function (int $p, string $label, bool $disabled = false, bool $active = false) use ($query): string {
            $q = $query;
            $q['page'] = $p;
            $cls = 'page-item' . ($disabled ? ' disabled' : '') . ($active ? ' active' : '');
            return '<li class="' . $cls . '"><a class="page-link" href="?' . e(http_build_query($q)) . '">' . $label . '</a></li>';
        };
        $html .= $link($page - 1, '&laquo;', $page <= 1);
        for ($i = 1; $i <= $pages; $i++) {
            $html .= $link($i, (string) $i, false, $i === $page);
        }
        $html .= $link($page + 1, '&raquo;', $page >= $pages);
        return $html . '</ul></nav>';
    }
}
