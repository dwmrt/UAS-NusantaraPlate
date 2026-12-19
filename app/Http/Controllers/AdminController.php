<?php

namespace App\Http\Controllers;

use App\Services\NusantaraValidator;
use App\Services\UploadService;
use App\Support\Nusantara;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function dashboard()
    {
        $stat = DB::selectOne(
            "SELECT
                (SELECT COUNT(*) FROM users) users,
                (SELECT COUNT(*) FROM users WHERE status = 'aktif') aktif_users,
                (SELECT COUNT(*) FROM users WHERE status = 'nonaktif') nonaktif,
                (SELECT COUNT(*) FROM articles) artikel,
                (SELECT COUNT(*) FROM articles WHERE status = 'publish') publish,
                (SELECT COUNT(*) FROM articles WHERE status = 'pending') pending,
                (SELECT COALESCE(SUM(views), 0) FROM articles WHERE status = 'publish') total_views,
                (SELECT COUNT(DISTINCT daerah) FROM articles WHERE status = 'publish') daerah_aktif,
                (SELECT COUNT(*) FROM gallery) foto,
                (SELECT COUNT(*) FROM messages) pesan,
                (SELECT COUNT(*) FROM comments) komentar,
                (SELECT ROUND(AVG(rating), 1) FROM comments) avg_rating"
        );

        $rawUsers = [];
        foreach (DB::select("SELECT DATE_FORMAT(created_at, '%Y-%m') ym, COUNT(*) n FROM users WHERE created_at >= DATE_FORMAT(NOW() - INTERVAL 6 MONTH, '%Y-%m-01') GROUP BY ym") as $r) {
            $rawUsers[$r->ym] = (int) $r->n;
        }
        $rawArt = [];
        foreach (DB::select("SELECT DATE_FORMAT(created_at, '%Y-%m') ym, COUNT(*) n FROM articles WHERE created_at >= DATE_FORMAT(NOW() - INTERVAL 6 MONTH, '%Y-%m-01') GROUP BY ym") as $r) {
            $rawArt[$r->ym] = (int) $r->n;
        }
        $rawGal = [];
        foreach (DB::select("SELECT DATE_FORMAT(created_at, '%Y-%m') ym, COUNT(*) n FROM gallery WHERE created_at >= DATE_FORMAT(NOW() - INTERVAL 6 MONTH, '%Y-%m-01') GROUP BY ym") as $r) {
            $rawGal[$r->ym] = (int) $r->n;
        }

        $namaBulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $trendLabels = $trendUsers = $trendArt = $trendGal = [];
        for ($i = 6; $i >= 0; $i--) {
            $t = strtotime(date('Y-m-01') . " -$i month");
            $ym = date('Y-m', $t);
            $trendLabels[] = $namaBulan[(int) date('n', $t)];
            $trendUsers[]  = $rawUsers[$ym] ?? 0;
            $trendArt[]    = $rawArt[$ym] ?? 0;
            $trendGal[]    = $rawGal[$ym] ?? 0;
        }

        $perJenis = DB::select('SELECT kategori label, COUNT(*) n FROM articles GROUP BY kategori ORDER BY n DESC, kategori');
        $totalJenis = array_sum(array_map(fn ($r) => (int) $r->n, $perJenis));
        $perDaerah = DB::select('SELECT daerah label, COUNT(*) n FROM articles GROUP BY daerah ORDER BY n DESC, daerah');

        $topArticles = DB::select("SELECT id, judul, daerah, views FROM articles WHERE status = 'publish' ORDER BY views DESC, id DESC LIMIT 6");

        $recentArt = DB::select(
            "SELECT a.id, a.judul, a.daerah, a.status, a.created_at, u.nama penulis, u.foto
             FROM articles a JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC LIMIT 6"
        );
        $recentMsg = DB::select('SELECT id, nama, email, pesan, created_at FROM messages ORDER BY created_at DESC LIMIT 4');

        $feedItems = [];
        foreach ($recentArt as $a) {
            $feedItems[] = [
                'group'  => $a->status,
                'avatar' => Nusantara::avatarSrc($a->foto, $a->penulis),
                'who'    => $a->penulis,
                'title'  => $a->judul,
                'meta'   => $a->daerah,
                'badge'  => Nusantara::statusBadge($a->status),
                'href'   => route('admin.articles.edit', $a->id),
                'date'   => $a->created_at,
            ];
        }
        foreach ($recentMsg as $m) {
            $feedItems[] = [
                'group'  => 'pesan',
                'avatar' => Nusantara::avatarSrc(null, $m->nama),
                'who'    => $m->email,
                'title'  => Nusantara::excerpt($m->pesan, 48),
                'meta'   => $m->nama,
                'badge'  => '<span class="badge badge-role">Pesan</span>',
                'href'   => route('admin.messages'),
                'date'   => $m->created_at,
            ];
        }
        usort($feedItems, fn ($x, $y) => strcmp($y['date'], $x['date']));

        $jenisColors = ['#2E1F1A', '#A64B2A', '#D99B52', '#3E6251', '#7A4E2D'];
        $chartData = [
            'tren'   => ['labels' => $trendLabels, 'users' => $trendUsers, 'art' => $trendArt, 'gal' => $trendGal],
            'jenis'  => ['labels' => array_map(fn ($r) => $r->label, $perJenis), 'data' => array_map(fn ($r) => (int) $r->n, $perJenis), 'colors' => $jenisColors],
            'daerah' => ['labels' => array_map(fn ($r) => $r->label, $perDaerah), 'data' => array_map(fn ($r) => (int) $r->n, $perDaerah)],
        ];

        return view('admin.dashboard', [
            'pageTitle'   => 'Dashboard Laporan',
            'activeMenu'  => 'a-dashboard',
            'useChart'    => true,
            'stat'        => $stat,
            'perJenis'    => $perJenis,
            'totalJenis'  => $totalJenis,
            'perDaerah'   => $perDaerah,
            'topArticles' => $topArticles,
            'feedItems'   => array_slice($feedItems, 0, 6),
            'jenisColors' => $jenisColors,
            'chartData'   => $chartData,
        ]);
    }

    public function users()
    {
        $rows = DB::select(
            'SELECT u.*, (SELECT COUNT(*) FROM articles a WHERE a.user_id = u.id) artikel,
                    (SELECT COUNT(*) FROM gallery g WHERE g.user_id = u.id) foto
             FROM users u ORDER BY u.created_at DESC'
        );

        return view('admin.users', [
            'pageTitle'     => 'Kelola User',
            'activeMenu'    => 'a-users',
            'useDataTables' => true,
            'rows'          => $rows,
            'me'            => Auth::user(),
        ]);
    }

    public function userAction(Request $request)
    {
        $me = Auth::user();
        $id = (int) $request->input('id', 0);
        $action = (string) $request->input('action', '');

        if ($id === (int) $me->id) {
            Nusantara::flash('danger', 'Anda tidak bisa menghapus atau menonaktifkan akun Anda sendiri.');
            return redirect()->route('admin.users');
        }

        $u = DB::selectOne('SELECT * FROM users WHERE id = ?', [$id]);
        if (!$u) {
            Nusantara::flash('danger', 'User tidak ditemukan.');
        } elseif ($action === 'status') {
            $baru = $u->status === 'aktif' ? 'nonaktif' : 'aktif';
            DB::update('UPDATE users SET status = ? WHERE id = ?', [$baru, $id]);
            Nusantara::flash('success', 'Akun ' . $u->nama . ($baru === 'aktif' ? ' diaktifkan kembali.' : ' dinonaktifkan. User ini tidak bisa login.'));
        } elseif ($action === 'hapus') {
            $fa = DB::select('SELECT gambar FROM articles WHERE user_id = ?', [$id]);
            $fg = DB::select('SELECT file_foto FROM gallery WHERE user_id = ?', [$id]);
            DB::delete('DELETE FROM users WHERE id = ?', [$id]);
            foreach ($fa as $f) UploadService::delete($f->gambar, 'artikel');
            foreach ($fg as $f) UploadService::delete($f->file_foto, 'galeri');
            UploadService::delete($u->foto, 'profil');
            Nusantara::flash('success', 'User ' . $u->nama . ' beserta artikel dan fotonya telah dihapus.');
        }

        return redirect()->route('admin.users');
    }

    public function userForm(?int $id = null)
    {
        $u = null;
        if ($id) {
            $u = DB::selectOne('SELECT * FROM users WHERE id = ?', [$id]);
            if (!$u) {
                Nusantara::flash('danger', 'User tidak ditemukan.');
                return redirect()->route('admin.users');
            }
        }

        $keys = ['nama', 'username', 'alamat', 'telp', 'email', 'role', 'status'];
        $d = [];
        foreach ($keys as $k) {
            $d[$k] = $u ? (string) ($u->$k ?? '') : '';
        }
        if (!$u) {
            $d['role'] = 'user';
            $d['status'] = 'aktif';
        }

        return view('admin.user_form', [
            'pageTitle'  => $u ? 'Edit User' : 'Tambah User',
            'activeMenu' => 'a-users',
            'u'          => $u,
            'id'         => (int) ($id ?? 0),
            'd'          => $d,
            'errorsMap'  => [],
        ]);
    }

    public function saveUser(Request $request, ?int $id = null)
    {
        $me = Auth::user();
        $u = null;
        if ($id) {
            $u = DB::selectOne('SELECT * FROM users WHERE id = ?', [$id]);
            if (!$u) {
                Nusantara::flash('danger', 'User tidak ditemukan.');
                return redirect()->route('admin.users');
            }
        }
        $self = $u && $u->id == $me->id;

        $keys = ['nama', 'username', 'alamat', 'telp', 'email', 'role', 'status'];
        $d = [];
        foreach ($keys as $k) {
            $d[$k] = trim((string) $request->input($k, ''));
        }
        $d['password'] = (string) $request->input('password', '');
        $d['password2'] = (string) $request->input('password2', '');

        $errors = NusantaraValidator::validateUser($d, !$u || $d['password'] !== '' || $d['password2'] !== '', (int) ($id ?? 0));
        if (!in_array($d['role'], ['user', 'admin'], true)) $errors['role'] = 'Role tidak valid.';
        if (!in_array($d['status'], ['aktif', 'nonaktif'], true)) $errors['status'] = 'Status tidak valid.';
        if ($self && ($d['role'] !== 'admin' || $d['status'] !== 'aktif')) {
            $errors['role'] = 'Anda tidak bisa menurunkan role atau menonaktifkan akun sendiri.';
        }
        $up = UploadService::check($request, 'foto');
        if ($up['error']) $errors['foto'] = $up['error'];

        if (!$errors) {
            $foto = $u ? $u->foto : null;
            if ($up['present'] && ($baru = UploadService::store($request, 'foto', 'profil', $up['ext']))) {
                UploadService::delete($foto, 'profil');
                $foto = $baru;
            }
            if ($request->input('hapus_foto') && !$up['present']) {
                UploadService::delete($foto, 'profil');
                $foto = null;
            }
            $vals = [$d['nama'], $d['username'], $d['alamat'], $d['telp'], $d['email'], $d['role'], $d['status'], $foto];
            if ($u) {
                DB::update('UPDATE users SET nama=?, username=?, alamat=?, telp=?, email=?, role=?, status=?, foto=? WHERE id=?', [...$vals, $u->id]);
                if ($d['password'] !== '') {
                    DB::update('UPDATE users SET password = ? WHERE id = ?', [Hash::make($d['password']), $u->id]);
                }
                Nusantara::flash('success', 'Data user ' . $d['nama'] . ' berhasil diperbarui.');
            } else {
                DB::insert('INSERT INTO users (nama, username, alamat, telp, email, role, status, foto, password) VALUES (?,?,?,?,?,?,?,?,?)', [...$vals, Hash::make($d['password'])]);
                Nusantara::flash('success', 'User ' . $d['nama'] . ' berhasil ditambahkan.');
            }
            return redirect()->route('admin.users');
        }

        return view('admin.user_form', [
            'pageTitle'  => $u ? 'Edit User' : 'Tambah User',
            'activeMenu' => 'a-users',
            'u'          => $u,
            'id'         => (int) ($id ?? 0),
            'd'          => $d,
            'errorsMap'  => $errors,
        ]);
    }

    public function articles(Request $request)
    {
        $filter = in_array($request->query('status', ''), ['publish', 'pending'], true) ? (string) $request->query('status') : '';
        $sql = 'SELECT a.*, u.nama penulis FROM articles a JOIN users u ON u.id = a.user_id'
             . ($filter ? ' WHERE a.status = ?' : '')
             . ' ORDER BY a.created_at DESC';
        $rows = DB::select($sql, $filter ? [$filter] : []);
        $pending = (int) (DB::selectOne("SELECT COUNT(*) c FROM articles WHERE status = 'pending'")->c ?? 0);

        return view('admin.articles', [
            'pageTitle'     => 'Kelola Artikel',
            'activeMenu'    => 'a-artikel',
            'useDataTables' => true,
            'rows'          => $rows,
            'filter'        => $filter,
            'pending'       => $pending,
        ]);
    }

    public function articleAction(Request $request)
    {
        $id = (int) $request->input('id', 0);
        $action = (string) $request->input('action', '');
        $row = DB::selectOne('SELECT judul, gambar, status FROM articles WHERE id = ?', [$id]);

        if (!$row) {
            Nusantara::flash('danger', 'Artikel tidak ditemukan.');
        } elseif ($action === 'hapus') {
            DB::delete('DELETE FROM articles WHERE id = ?', [$id]);
            UploadService::delete($row->gambar, 'artikel');
            Nusantara::flash('success', 'Artikel "' . $row->judul . '" dihapus.');
        } elseif ($action === 'status') {
            $baru = $row->status === 'publish' ? 'pending' : 'publish';
            DB::update('UPDATE articles SET status = ? WHERE id = ?', [$baru, $id]);
            Nusantara::flash('success', 'Artikel "' . $row->judul . '" ' . ($baru === 'publish' ? 'disetujui dan kini tayang.' : 'ditarik ke status menunggu.'));
        }

        $status = $request->query('status');
        return redirect()->route('admin.articles', $status ? ['status' => $status] : []);
    }

    public function articleForm(?int $id = null)
    {
        $a = null;
        if ($id) {
            $a = DB::selectOne('SELECT a.*, u.nama AS penulis FROM articles a JOIN users u ON u.id = a.user_id WHERE a.id = ?', [$id]);
            if (!$a) {
                Nusantara::flash('danger', 'Artikel tidak ditemukan.');
                return redirect()->route('admin.articles');
            }
        }

        $fields = ['judul', 'daerah', 'kategori', 'ringkasan', 'asal_usul', 'bahan', 'langkah', 'porsi', 'waktu_masak', 'kesulitan', 'narasumber'];
        $d = [];
        foreach ($fields as $f) {
            $d[$f] = $a ? (string) ($a->$f ?? '') : '';
        }
        $d['status'] = $a ? $a->status : 'publish';

        return view('panel.article_form', [
            'pageTitle'  => $a ? 'Edit Resep' : 'Tulis Resep Baru',
            'activeMenu' => 'a-artikel',
            'adminScope' => true,
            'listUrl'    => route('admin.articles'),
            'formAction' => $a ? route('admin.articles.update', $a->id) : route('admin.articles.store'),
            'a'          => $a,
            'd'          => $d,
            'errorsMap'  => [],
        ]);
    }

    public function saveArticle(Request $request, ?int $id = null)
    {
        $me = Auth::user();
        $a = null;
        if ($id) {
            $a = DB::selectOne('SELECT a.*, u.nama AS penulis FROM articles a JOIN users u ON u.id = a.user_id WHERE a.id = ?', [$id]);
            if (!$a) {
                Nusantara::flash('danger', 'Artikel tidak ditemukan.');
                return redirect()->route('admin.articles');
            }
        }

        $fields = ['judul', 'daerah', 'kategori', 'ringkasan', 'asal_usul', 'bahan', 'langkah', 'porsi', 'waktu_masak', 'kesulitan', 'narasumber'];
        $d = [];
        foreach ($fields as $f) {
            $d[$f] = trim((string) $request->input($f, ''));
        }
        $d['status'] = in_array($request->input('status', ''), ['publish', 'pending'], true) ? (string) $request->input('status') : 'publish';

        $errors = NusantaraValidator::validateArticle($d);
        $up = UploadService::check($request, 'gambar');
        if ($up['error']) {
            $errors['gambar'] = $up['error'];
        }

        if (!$errors) {
            $gambar = $a ? $a->gambar : null;
            if ($up['present'] && ($baru = UploadService::store($request, 'gambar', 'artikel', $up['ext']))) {
                UploadService::delete($gambar, 'artikel');
                $gambar = $baru;
            }
            $vals = [
                $d['judul'], $d['daerah'], $d['kategori'], $d['ringkasan'], $d['asal_usul'], $d['bahan'], $d['langkah'],
                (int) $d['porsi'], (int) $d['waktu_masak'], $d['kesulitan'], $d['narasumber'], $gambar, $d['status'],
            ];
            $set = 'judul=?, daerah=?, kategori=?, ringkasan=?, asal_usul=?, bahan=?, langkah=?, porsi=?, waktu_masak=?, kesulitan=?, narasumber=?, gambar=?, status=?';
            if ($a) {
                DB::update("UPDATE articles SET $set WHERE id = ?", [...$vals, $a->id]);
                Nusantara::flash('success', 'Artikel "' . $d['judul'] . '" berhasil diperbarui.');
            } else {
                DB::insert("INSERT INTO articles SET user_id = ?, $set", [$me->id, ...$vals]);
                Nusantara::flash('success', 'Artikel "' . $d['judul'] . '" berhasil diterbitkan.');
            }
            return redirect()->route('admin.articles');
        }

        return view('panel.article_form', [
            'pageTitle'  => $a ? 'Edit Resep' : 'Tulis Resep Baru',
            'activeMenu' => 'a-artikel',
            'adminScope' => true,
            'listUrl'    => route('admin.articles'),
            'formAction' => $a ? route('admin.articles.update', $a->id) : route('admin.articles.store'),
            'a'          => $a,
            'd'          => $d,
            'errorsMap'  => $errors,
        ]);
    }

    public function galleries()
    {
        $rows = DB::select('SELECT g.*, u.nama pengunggah FROM gallery g JOIN users u ON u.id = g.user_id ORDER BY g.created_at DESC');

        return view('admin.galleries', [
            'pageTitle'     => 'Kelola Galeri',
            'activeMenu'    => 'a-galeri',
            'useDataTables' => true,
            'rows'          => $rows,
        ]);
    }

    public function deleteGallery(Request $request)
    {
        $id = (int) $request->input('id', 0);
        $row = DB::selectOne('SELECT nama_makanan, file_foto FROM gallery WHERE id = ?', [$id]);
        if ($row) {
            DB::delete('DELETE FROM gallery WHERE id = ?', [$id]);
            UploadService::delete($row->file_foto, 'galeri');
            Nusantara::flash('success', 'Foto "' . $row->nama_makanan . '" dihapus.');
        } else {
            Nusantara::flash('danger', 'Foto tidak ditemukan.');
        }

        return redirect()->route('admin.galleries');
    }

    public function galleryForm(?int $id = null)
    {
        $g = null;
        if ($id) {
            $g = DB::selectOne('SELECT g.*, u.nama AS pengunggah FROM gallery g JOIN users u ON u.id = g.user_id WHERE g.id = ?', [$id]);
            if (!$g) {
                Nusantara::flash('danger', 'Foto tidak ditemukan.');
                return redirect()->route('admin.galleries');
            }
        }

        $fields = ['nama_makanan', 'daerah', 'kategori', 'deskripsi'];
        $d = [];
        foreach ($fields as $f) {
            $d[$f] = $g ? (string) ($g->$f ?? '') : '';
        }

        return view('panel.gallery_form', [
            'pageTitle'  => $g ? 'Edit Foto Galeri' : 'Tambah Foto Galeri',
            'activeMenu' => 'a-galeri',
            'adminScope' => true,
            'listUrl'    => route('admin.galleries'),
            'formAction' => $g ? route('admin.galleries.update', $g->id) : route('admin.galleries.store'),
            'g'          => $g,
            'd'          => $d,
            'errorsMap'  => [],
        ]);
    }

    public function saveGallery(Request $request, ?int $id = null)
    {
        $me = Auth::user();
        $g = null;
        if ($id) {
            $g = DB::selectOne('SELECT g.*, u.nama AS pengunggah FROM gallery g JOIN users u ON u.id = g.user_id WHERE g.id = ?', [$id]);
            if (!$g) {
                Nusantara::flash('danger', 'Foto tidak ditemukan.');
                return redirect()->route('admin.galleries');
            }
        }

        $fields = ['nama_makanan', 'daerah', 'kategori', 'deskripsi'];
        $d = [];
        foreach ($fields as $f) {
            $d[$f] = trim((string) $request->input($f, ''));
        }

        $errors = NusantaraValidator::validateGallery($d);
        $up = UploadService::check($request, 'file_foto', !$g);
        if ($up['error']) {
            $errors['file_foto'] = $up['error'];
        }

        if (!$errors) {
            $file = $g ? $g->file_foto : null;
            if ($up['present'] && ($baru = UploadService::store($request, 'file_foto', 'galeri', $up['ext']))) {
                UploadService::delete($file, 'galeri');
                $file = $baru;
            }
            $vals = [$d['nama_makanan'], $d['daerah'], $d['kategori'], $d['deskripsi'], $file];
            if ($g) {
                DB::update('UPDATE gallery SET nama_makanan=?, daerah=?, kategori=?, deskripsi=?, file_foto=? WHERE id = ?', [...$vals, $g->id]);
                Nusantara::flash('success', 'Foto "' . $d['nama_makanan'] . '" berhasil diperbarui.');
            } else {
                DB::insert('INSERT INTO gallery (nama_makanan, daerah, kategori, deskripsi, file_foto, user_id) VALUES (?,?,?,?,?,?)', [...$vals, $me->id]);
                Nusantara::flash('success', 'Foto "' . $d['nama_makanan'] . '" berhasil ditambahkan ke galeri.');
            }
            return redirect()->route('admin.galleries');
        }

        return view('panel.gallery_form', [
            'pageTitle'  => $g ? 'Edit Foto Galeri' : 'Tambah Foto Galeri',
            'activeMenu' => 'a-galeri',
            'adminScope' => true,
            'listUrl'    => route('admin.galleries'),
            'formAction' => $g ? route('admin.galleries.update', $g->id) : route('admin.galleries.store'),
            'g'          => $g,
            'd'          => $d,
            'errorsMap'  => $errors,
        ]);
    }

    public function messages()
    {
        $rows = DB::select('SELECT * FROM messages ORDER BY created_at DESC');

        return view('admin.messages', [
            'pageTitle'     => 'Pesan Masuk',
            'activeMenu'    => 'a-pesan',
            'useDataTables' => true,
            'rows'          => $rows,
        ]);
    }

    public function deleteMessage(Request $request)
    {
        DB::delete('DELETE FROM messages WHERE id = ?', [(int) $request->input('id', 0)]);
        Nusantara::flash('success', 'Pesan dihapus.');
        return redirect()->route('admin.messages');
    }

    public function export(Request $request)
    {
        $data = $request->query('data') === 'articles' ? 'articles' : 'users';
        $format = $request->query('format') === 'pdf' ? 'pdf' : 'excel';

        if ($data === 'users') {
            $judul = 'Data User';
            $head = ['No', 'Nama', 'Username', 'Email', 'Telepon', 'Domisili', 'Role', 'Status', 'Tanggal Daftar'];
            $rows = array_map(
                fn ($r) => [$r->nama, $r->username, $r->email, $r->telp, $r->alamat, $r->role, $r->status, Nusantara::tanggal($r->created_at)],
                DB::select('SELECT * FROM users ORDER BY created_at')
            );
        } else {
            $judul = 'Data Artikel Resep';
            $head = ['No', 'Judul', 'Penulis', 'Daerah', 'Jenis', 'Porsi', 'Waktu (menit)', 'Kesulitan', 'Narasumber', 'Status', 'Dibaca', 'Tanggal'];
            $rows = array_map(
                fn ($r) => [$r->judul, $r->penulis, $r->daerah, $r->kategori, $r->porsi, $r->waktu_masak, $r->kesulitan, $r->narasumber, $r->status, $r->views, Nusantara::tanggal($r->created_at)],
                DB::select('SELECT a.*, u.nama penulis FROM articles a JOIN users u ON u.id = a.user_id ORDER BY a.created_at')
            );
        }

        $table = '<table border="1" cellpadding="4" cellspacing="0"><thead><tr>';
        foreach ($head as $h) {
            $table .= '<th>' . e($h) . '</th>';
        }
        $table .= '</tr></thead><tbody>';
        foreach ($rows as $i => $r) {
            $table .= '<tr><td>' . ($i + 1) . '</td>';
            foreach ($r as $c) {
                $table .= '<td>' . e((string) $c) . '</td>';
            }
            $table .= '</tr>';
        }
        $table .= '</tbody></table>';

        if ($format === 'excel') {
            $file = 'nusantara-plate-' . $data . '-' . date('Ymd-His') . '.xls';
            $body = "\xEF\xBB\xBF<html><head><meta charset=\"utf-8\"></head><body><h3>" . e($judul) . ' - Nusantara Plate</h3>'
                  . '<p>Diekspor ' . e(Nusantara::tanggal(date('Y-m-d H:i:s'), true)) . '</p>' . $table . '</body></html>';

            return response($body, 200)
                ->header('Content-Type', 'application/vnd.ms-excel; charset=utf-8')
                ->header('Content-Disposition', 'attachment; filename="' . $file . '"');
        }

        return view('admin.export_pdf', [
            'judul'    => $judul,
            'rowCount' => count($rows),
            'table'    => $table,
        ]);
    }
}
