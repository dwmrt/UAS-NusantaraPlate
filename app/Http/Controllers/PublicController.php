<?php

namespace App\Http\Controllers;

use App\Services\CaptchaService;
use App\Services\NusantaraValidator;
use App\Support\Nusantara;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PublicController extends Controller
{
    public function home()
    {
        $cardSelect = Nusantara::ARTICLE_CARD_SELECT;

        $pilihan = DB::select(
            "SELECT $cardSelect, a.narasumber FROM articles a JOIN users u ON u.id = a.user_id
             WHERE a.status = 'publish' ORDER BY a.views DESC LIMIT 3"
        );
        $terbaru = DB::select(
            "SELECT $cardSelect FROM articles a JOIN users u ON u.id = a.user_id
             WHERE a.status = 'publish' ORDER BY a.created_at DESC LIMIT 6"
        );
        $galeri = DB::select(
            "SELECT g.*, u.nama AS pengunggah FROM gallery g JOIN users u ON u.id = g.user_id
             ORDER BY g.created_at DESC LIMIT 8"
        );
        $daerah = DB::select(
            "SELECT daerah, COUNT(*) n FROM articles WHERE status = 'publish' GROUP BY daerah ORDER BY n DESC"
        );
        $kategori = DB::select(
            "SELECT kategori, COUNT(*) n FROM articles WHERE status = 'publish' GROUP BY kategori ORDER BY n DESC"
        );
        $ulasan = DB::select(
            "SELECT c.isi, c.rating, c.created_at, u.nama, u.foto, u.alamat, a.id AS article_id, a.judul, a.daerah
             FROM comments c
             JOIN users u ON u.id = c.user_id
             JOIN articles a ON a.id = c.article_id
             WHERE a.status = 'publish'
             ORDER BY c.created_at DESC LIMIT 3"
        );
        $ulasanStat = DB::selectOne(
            "SELECT COUNT(*) total, ROUND(AVG(c.rating), 1) rata
             FROM comments c JOIN articles a ON a.id = c.article_id
             WHERE a.status = 'publish'"
        );
        $jumlah = DB::selectOne(
            "SELECT
                (SELECT COUNT(*) FROM articles WHERE status = 'publish') resep,
                (SELECT COUNT(DISTINCT daerah) FROM articles WHERE status = 'publish') daerah,
                (SELECT COUNT(*) FROM users WHERE role = 'user' AND status = 'aktif') kontributor"
        );

        return view('public.home', [
            'pageTitle'  => 'Beranda',
            'activeNav'  => 'beranda',
            'pilihan'    => $pilihan,
            'terbaru'    => $terbaru,
            'galeri'     => $galeri,
            'daerah'     => $daerah,
            'kategori'   => $kategori,
            'ulasan'     => $ulasan,
            'ulasanStat' => $ulasanStat,
            'jumlah'     => $jumlah,
            'utama'      => $pilihan[0] ?? null,
        ]);
    }

    public function articles(Request $request)
    {
        $daerahList = config('nusantara.daerah');
        $kategoriList = config('nusantara.kategori');

        $q        = trim((string) $request->query('q', ''));
        $daerah   = in_array($request->query('daerah', ''), $daerahList, true) ? (string) $request->query('daerah') : '';
        $kategori = in_array($request->query('kategori', ''), $kategoriList, true) ? (string) $request->query('kategori') : '';
        $urut     = $request->query('urut') === 'populer' ? 'populer' : 'terbaru';

        $where = ["a.status = 'publish'"];
        $params = [];
        if ($q !== '') {
            $where[] = '(a.judul LIKE ? OR a.ringkasan LIKE ? OR a.asal_usul LIKE ? OR a.bahan LIKE ? OR a.daerah LIKE ?)';
            array_push($params, ...array_fill(0, 5, "%$q%"));
        }
        if ($daerah !== '') {
            $where[] = 'a.daerah = ?';
            $params[] = $daerah;
        }
        if ($kategori !== '') {
            $where[] = 'a.kategori = ?';
            $params[] = $kategori;
        }
        $whereSql = implode(' AND ', $where);

        $total = (int) (DB::selectOne("SELECT COUNT(*) c FROM articles a WHERE $whereSql", $params)->c ?? 0);
        $pages = max(1, (int) ceil($total / 9));
        $page = min($pages, max(1, (int) $request->query('page', 1)));
        $offset = ($page - 1) * 9;

        $order = $urut === 'populer' ? 'a.views DESC' : 'a.created_at DESC';
        $cardSelect = Nusantara::ARTICLE_CARD_SELECT;
        $rows = DB::select(
            "SELECT $cardSelect FROM articles a JOIN users u ON u.id = a.user_id
             WHERE $whereSql ORDER BY $order, a.id DESC LIMIT 9 OFFSET $offset",
            $params
        );

        return view('public.articles', [
            'pageTitle' => $urut === 'populer' ? 'Resep Terpopuler' : 'Resep Nusantara',
            'activeNav' => 'artikel',
            'q'         => $q,
            'daerah'    => $daerah,
            'kategori'  => $kategori,
            'urut'      => $urut,
            'total'     => $total,
            'rows'      => $rows,
            'page'      => $page,
            'pages'     => $pages,
            'query'     => $request->query(),
        ]);
    }

    public function articleDetail(Request $request, int $id)
    {
        $a = DB::selectOne(
            'SELECT a.*, u.nama AS penulis, u.username AS penulis_username, u.foto AS penulis_foto
             FROM articles a JOIN users u ON u.id = a.user_id WHERE a.id = ?',
            [$id]
        );

        $me = Auth::user();
        if (!$a || ($a->status !== 'publish' && !($me && ($me->isAdmin() || $me->id == $a->user_id)))) {
            return response()->view('public.article_not_found', [
                'pageTitle' => 'Resep tidak ditemukan',
                'activeNav' => 'artikel',
            ], 404);
        }

        // Hitung views 1x per sesi
        $viewed = $request->session()->get('viewed', []);
        if ($a->status === 'publish' && empty($viewed[$id])) {
            DB::update('UPDATE articles SET views = views + 1 WHERE id = ?', [$id]);
            $viewed[$id] = true;
            $request->session()->put('viewed', $viewed);
            $a->views++;
        }

        $comments = DB::select(
            'SELECT c.*, u.nama, u.username, u.foto FROM comments c JOIN users u ON u.id = c.user_id
             WHERE c.article_id = ? ORDER BY c.created_at DESC',
            [$id]
        );
        $avg = $comments ? round(array_sum(array_map(fn ($c) => (int) $c->rating, $comments)) / count($comments), 1) : null;

        $likeCount = (int) (DB::selectOne('SELECT COUNT(*) c FROM likes WHERE article_id = ?', [$id])->c ?? 0);

        $isFav = false;
        $isLiked = false;
        if ($me) {
            $isFav = (bool) DB::selectOne('SELECT 1 x FROM favorites WHERE user_id = ? AND article_id = ?', [$me->id, $id]);
            $isLiked = (bool) DB::selectOne('SELECT 1 x FROM likes WHERE user_id = ? AND article_id = ?', [$me->id, $id]);
        }

        $cardSelect = Nusantara::ARTICLE_CARD_SELECT;
        $related = DB::select(
            "SELECT $cardSelect FROM articles a JOIN users u ON u.id = a.user_id
             WHERE a.status = 'publish' AND a.id <> ? AND (a.daerah = ? OR a.kategori = ?)
             ORDER BY (a.daerah = ?) DESC, a.views DESC LIMIT 3",
            [$id, $a->daerah, $a->kategori, $a->daerah]
        );

        $bahan = Nusantara::lines($a->bahan);
        $langkah = Nusantara::lines($a->langkah);
        $canEdit = $me && ($me->isAdmin() || $me->id == $a->user_id);

        return view('public.article_detail', [
            'pageTitle' => $a->judul,
            'pageDesc'  => $a->ringkasan ?: Nusantara::excerpt($a->asal_usul, 150),
            'activeNav' => 'artikel',
            'a'         => $a,
            'comments'  => $comments,
            'avg'       => $avg,
            'likeCount' => $likeCount,
            'isFav'     => $isFav,
            'isLiked'   => $isLiked,
            'related'   => $related,
            'bahan'     => $bahan,
            'langkah'   => $langkah,
            'canEdit'   => $canEdit,
        ]);
    }

    public function articleAction(Request $request, int $id)
    {
        $me = Auth::user();
        if (!$me) {
            Nusantara::flash('warning', 'Silakan login untuk memberi komentar, rating, atau menyimpan favorit.');
            return redirect()->route('login');
        }

        $action = (string) $request->input('action', '');
        $self = route('articles.show', $id);

        if ($action === 'komentar') {
            $isi = trim((string) $request->input('isi', ''));
            $rating = (int) $request->input('rating', 0);
            if ($isi === '' || mb_strlen($isi) > 1000) {
                Nusantara::flash('danger', 'Komentar wajib diisi dan maksimal 1000 karakter.');
            } elseif ($rating < 1 || $rating > 5) {
                Nusantara::flash('danger', 'Pilih rating 1 sampai 5 bintang.');
            } else {
                DB::insert('INSERT INTO comments (article_id, user_id, isi, rating) VALUES (?,?,?,?)', [$id, $me->id, $isi, $rating]);
                Nusantara::flash('success', 'Terima kasih, komentar dan rating Anda sudah tersimpan.');
            }
            return redirect($self . '#komentar');
        }

        if ($action === 'hapus_komentar') {
            $cid = (int) $request->input('comment_id', 0);
            if ($me->isAdmin()) {
                DB::delete('DELETE FROM comments WHERE id = ? AND article_id = ?', [$cid, $id]);
            } else {
                DB::delete('DELETE FROM comments WHERE id = ? AND article_id = ? AND user_id = ?', [$cid, $id, $me->id]);
            }
            Nusantara::flash('success', 'Komentar dihapus.');
            return redirect($self . '#komentar');
        }

        if ($action === 'favorit' || $action === 'like') {
            $table = $action === 'favorit' ? 'favorites' : 'likes';
            $exists = DB::selectOne("SELECT id FROM $table WHERE user_id = ? AND article_id = ?", [$me->id, $id]);
            if ($exists) {
                DB::delete("DELETE FROM $table WHERE user_id = ? AND article_id = ?", [$me->id, $id]);
                Nusantara::flash('info', $action === 'favorit' ? 'Resep dihapus dari favorit.' : 'Suka dibatalkan.');
            } else {
                DB::insert("INSERT INTO $table (user_id, article_id) VALUES (?, ?)", [$me->id, $id]);
                Nusantara::flash('success', $action === 'favorit' ? 'Resep disimpan ke daftar favorit Anda.' : 'Anda menyukai resep ini.');
            }
            return redirect($self);
        }

        return redirect($self);
    }

    public function regions()
    {
        $artRows = DB::select(
            "SELECT id, daerah, judul, views
             FROM articles WHERE status = 'publish'
             ORDER BY views DESC, id DESC"
        );
        $art = [];
        foreach ($artRows as $r) {
            if (!isset($art[$r->daerah])) {
                $art[$r->daerah] = ['n' => 0, 'items' => []];
            }
            $art[$r->daerah]['n']++;
            if (count($art[$r->daerah]['items']) < 3) {
                $art[$r->daerah]['items'][] = [
                    'id'    => (int) $r->id,
                    'judul' => $r->judul,
                    'url'   => route('articles.show', ['id' => (int) $r->id]),
                ];
            }
        }

        $galRows = DB::select('SELECT daerah, COUNT(*) n FROM gallery GROUP BY daerah');
        $gal = [];
        foreach ($galRows as $r) {
            $gal[$r->daerah] = (int) $r->n;
        }

        $max = max([1, ...array_map(fn ($r) => $r['n'], $art)]);
        $coords = config('nusantara.daerah_coords', []);
        $daerahList = config('nusantara.daerah', []);

        $regionData = [];
        $totalResep = 0;
        $totalFoto = 0;
        $daerahAktif = 0;

        foreach ($daerahList as $d) {
            $n = (int) ($art[$d]['n'] ?? 0);
            $g = (int) ($gal[$d] ?? 0);
            $totalResep += $n;
            $totalFoto += $g;
            if ($n > 0 || $g > 0) {
                $daerahAktif++;
            }

            $regionData[] = [
                'nama'       => $d,
                'slug'       => \Illuminate\Support\Str::slug($d),
                'resep'      => $n,
                'foto'       => $g,
                'persen'     => (int) round(($n / $max) * 100),
                'contoh'     => $art[$d]['items'] ?? [],
                'coord'      => $coords[$d] ?? null,
                'wilayah'    => $coords[$d]['wilayah'] ?? 'Nusantara',
                'url_resep'  => route('articles.index', ['daerah' => $d]),
                'url_galeri' => route('gallery', ['daerah' => $d]),
            ];
        }

        return view('public.regions', [
            'pageTitle'   => 'Peta Rasa Daerah',
            'activeNav'   => 'daerah',
            'svgMap'      => config('nusantara_map_svg', []),
            'regionData'  => $regionData,
            'totalResep'  => $totalResep,
            'totalFoto'   => $totalFoto,
            'daerahAktif' => $daerahAktif,
            'totalDaerah' => count($daerahList),
        ]);
    }

    public function gallery(Request $request)
    {
        $daerahList = config('nusantara.daerah');
        $kategoriList = config('nusantara.kategori');

        $q        = trim((string) $request->query('q', ''));
        $daerah   = in_array($request->query('daerah', ''), $daerahList, true) ? (string) $request->query('daerah') : '';
        $kategori = in_array($request->query('kategori', ''), $kategoriList, true) ? (string) $request->query('kategori') : '';

        $where = ['1=1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(g.nama_makanan LIKE ? OR g.deskripsi LIKE ?)';
            $params[] = "%$q%";
            $params[] = "%$q%";
        }
        if ($daerah !== '') {
            $where[] = 'g.daerah = ?';
            $params[] = $daerah;
        }
        if ($kategori !== '') {
            $where[] = 'g.kategori = ?';
            $params[] = $kategori;
        }
        $whereSql = implode(' AND ', $where);

        $total = (int) (DB::selectOne("SELECT COUNT(*) c FROM gallery g WHERE $whereSql", $params)->c ?? 0);
        $pages = max(1, (int) ceil($total / 9));
        $page = min($pages, max(1, (int) $request->query('page', 1)));
        $offset = ($page - 1) * 9;

        $rows = DB::select(
            "SELECT g.*, u.nama AS pengunggah, u.username AS pengunggah_username FROM gallery g JOIN users u ON u.id = g.user_id
             WHERE $whereSql ORDER BY g.created_at DESC, g.id DESC LIMIT 9 OFFSET $offset",
            $params
        );

        return view('public.gallery', [
            'pageTitle' => 'Galeri Makanan',
            'activeNav' => 'galeri',
            'q'         => $q,
            'daerah'    => $daerah,
            'kategori'  => $kategori,
            'total'     => $total,
            'rows'      => $rows,
            'page'      => $page,
            'pages'     => $pages,
            'query'     => $request->query(),
        ]);
    }

    public function contributor(string $username)
    {
        $person = DB::selectOne(
            "SELECT id, nama, username, alamat, foto, role, created_at
             FROM users WHERE username = ? AND status = 'aktif'",
            [$username]
        );

        if (!$person) {
            return response()->view('public.contributor_not_found', [
                'pageTitle' => 'Kontributor tidak ditemukan',
                'activeNav' => 'artikel',
            ], 404);
        }

        $cardSelect = Nusantara::ARTICLE_CARD_SELECT;
        $articles = DB::select(
            "SELECT $cardSelect FROM articles a JOIN users u ON u.id = a.user_id
             WHERE a.user_id = ? AND a.status = 'publish'
             ORDER BY a.created_at DESC, a.id DESC",
            [$person->id]
        );

        $galleries = DB::select(
            'SELECT g.*, u.nama AS pengunggah, u.username AS pengunggah_username
             FROM gallery g JOIN users u ON u.id = g.user_id
             WHERE g.user_id = ?
             ORDER BY g.created_at DESC, g.id DESC',
            [$person->id]
        );

        $totalViews = array_sum(array_map(fn ($r) => (int) $r->views, $articles));
        $regions = array_values(array_unique(array_merge(
            array_map(fn ($r) => $r->daerah, $articles),
            array_map(fn ($g) => $g->daerah, $galleries)
        )));

        return view('public.contributor', [
            'pageTitle'  => $person->nama . ' (@' . $person->username . ')',
            'pageDesc'   => 'Koleksi resep dan foto kuliner Nusantara dari ' . $person->nama . '.',
            'activeNav'  => 'artikel',
            'person'     => $person,
            'articles'   => $articles,
            'galleries'  => $galleries,
            'totalViews' => $totalViews,
            'regions'    => $regions,
        ]);
    }

    public function about()
    {
        return view('public.about', [
            'pageTitle' => 'Tentang Kami',
            'activeNav' => 'tentang',
        ]);
    }

    public function contact()
    {
        $me = Auth::user();
        CaptchaService::generate();

        return view('public.contact', [
            'pageTitle' => 'Contact Us',
            'activeNav' => 'kontak',
            'd'         => [
                'nama'  => $me ? $me->nama : '',
                'email' => $me ? $me->email : '',
                'pesan' => '',
            ],
            'errorsMap' => [],
        ]);
    }

    public function sendContact(Request $request)
    {
        $d = [
            'nama'  => trim((string) $request->input('nama', '')),
            'email' => trim((string) $request->input('email', '')),
            'pesan' => trim((string) $request->input('pesan', '')),
        ];
        $errors = [];

        if ($m = NusantaraValidator::nama($d['nama'])) $errors['nama'] = $m;
        if ($m = NusantaraValidator::email($d['email'])) $errors['email'] = $m;
        if ($d['pesan'] === '') $errors['pesan'] = 'Pesan wajib diisi.';
        elseif (mb_strlen($d['pesan']) < 10) $errors['pesan'] = 'Pesan minimal 10 karakter.';
        elseif (mb_strlen($d['pesan']) > 2000) $errors['pesan'] = 'Pesan maksimal 2000 karakter.';
        if (!CaptchaService::validate($request->input('captcha'))) {
            $errors['captcha'] = 'Kode keamanan salah. Ketik kode baru yang tampil di atas.';
        }

        if (!$errors) {
            DB::insert('INSERT INTO messages (nama, email, pesan) VALUES (?,?,?)', [$d['nama'], $d['email'], $d['pesan']]);
            Nusantara::flash('success', 'Pesan Anda sudah terkirim. Terima kasih, admin akan membacanya segera.');
            return redirect()->route('contact');
        }

        CaptchaService::generate();
        return view('public.contact', [
            'pageTitle' => 'Contact Us',
            'activeNav' => 'kontak',
            'd'         => $d,
            'errorsMap' => $errors,
        ]);
    }
}
