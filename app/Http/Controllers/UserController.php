<?php

namespace App\Http\Controllers;

use App\Services\NusantaraValidator;
use App\Services\UploadService;
use App\Support\Nusantara;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function dashboard()
    {
        $me = Auth::user();
        $uid = $me->id;

        $c = DB::selectOne(
            "SELECT
                (SELECT COUNT(*) FROM articles WHERE user_id = ?) artikel,
                (SELECT COUNT(*) FROM articles WHERE user_id = ? AND status = 'publish') publish,
                (SELECT COUNT(*) FROM articles WHERE user_id = ? AND status = 'pending') pending,
                (SELECT COALESCE(SUM(views), 0) FROM articles WHERE user_id = ?) views,
                (SELECT COUNT(*) FROM gallery WHERE user_id = ?) foto,
                (SELECT COUNT(*) FROM favorites WHERE user_id = ?) favorit,
                (SELECT COUNT(*) FROM likes l JOIN articles a ON a.id = l.article_id WHERE a.user_id = ?) disukai,
                (SELECT COUNT(*) FROM comments cm JOIN articles a ON a.id = cm.article_id WHERE a.user_id = ?) komentar,
                (SELECT ROUND(AVG(cm.rating), 1) FROM comments cm JOIN articles a ON a.id = cm.article_id WHERE a.user_id = ?) avg_rating",
            array_fill(0, 9, $uid)
        );

        $recipes = DB::select(
            "SELECT a.id, a.judul, a.daerah, a.kategori, a.gambar, a.waktu_masak, a.status, a.views, a.created_at,
                (SELECT ROUND(AVG(cm.rating), 1) FROM comments cm WHERE cm.article_id = a.id) rating,
                (SELECT COUNT(*) FROM likes l WHERE l.article_id = a.id) likes
             FROM articles a WHERE a.user_id = ? ORDER BY a.created_at DESC LIMIT 5",
            [$uid]
        );

        $recentGallery = DB::select(
            'SELECT id, nama_makanan, daerah, file_foto FROM gallery WHERE user_id = ? ORDER BY created_at DESC LIMIT 4',
            [$uid]
        );

        $recentComments = DB::select(
            "SELECT cm.isi, cm.rating, cm.created_at, u.nama, u.foto, a.id AS article_id, a.judul
             FROM comments cm JOIN articles a ON a.id = cm.article_id JOIN users u ON u.id = cm.user_id
             WHERE a.user_id = ? ORDER BY cm.created_at DESC LIMIT 3",
            [$uid]
        );

        $recentFavs = DB::select(
            "SELECT a.id, a.judul, a.daerah, a.gambar, a.waktu_masak
             FROM favorites f JOIN articles a ON a.id = f.article_id
             WHERE f.user_id = ? AND a.status = 'publish' ORDER BY f.created_at DESC LIMIT 4",
            [$uid]
        );

        return view('user.dashboard', [
            'pageTitle'      => 'Dashboard Saya',
            'activeMenu'     => 'dashboard',
            'me'             => $me,
            'c'              => $c,
            'recipes'        => $recipes,
            'recentGallery'  => $recentGallery,
            'recentComments' => $recentComments,
            'recentFavs'     => $recentFavs,
        ]);
    }

    public function articles()
    {
        $me = Auth::user();
        $rows = DB::select(
            'SELECT a.*, (SELECT COUNT(*) FROM comments c WHERE c.article_id = a.id) komentar
             FROM articles a WHERE a.user_id = ? ORDER BY a.created_at DESC',
            [$me->id]
        );

        return view('user.articles', [
            'pageTitle'     => 'Resep Saya',
            'activeMenu'    => 'artikel',
            'useDataTables' => true,
            'rows'          => $rows,
        ]);
    }

    public function deleteArticle(Request $request)
    {
        $me = Auth::user();
        $id = (int) $request->input('id', 0);
        $row = DB::selectOne('SELECT gambar, judul FROM articles WHERE id = ? AND user_id = ?', [$id, $me->id]);

        if ($row) {
            DB::delete('DELETE FROM articles WHERE id = ? AND user_id = ?', [$id, $me->id]);
            UploadService::delete($row->gambar, 'artikel');
            Nusantara::flash('success', 'Artikel "' . $row->judul . '" berhasil dihapus.');
        } else {
            Nusantara::flash('danger', 'Artikel tidak ditemukan atau bukan milik Anda.');
        }

        return redirect()->route('user.articles');
    }

    public function articleForm(?int $id = null)
    {
        $me = Auth::user();
        $a = null;
        if ($id) {
            $a = DB::selectOne(
                'SELECT a.*, u.nama AS penulis FROM articles a JOIN users u ON u.id = a.user_id WHERE a.id = ? AND a.user_id = ?',
                [$id, $me->id]
            );
            if (!$a) {
                Nusantara::flash('danger', 'Artikel tidak ditemukan atau bukan milik Anda. Perubahan ditolak.');
                return redirect()->route('user.articles');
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
            'activeMenu' => 'artikel',
            'adminScope' => false,
            'listUrl'    => route('user.articles'),
            'formAction' => $a ? route('user.articles.update', $a->id) : route('user.articles.store'),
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
            $a = DB::selectOne(
                'SELECT a.*, u.nama AS penulis FROM articles a JOIN users u ON u.id = a.user_id WHERE a.id = ? AND a.user_id = ?',
                [$id, $me->id]
            );
            if (!$a) {
                Nusantara::flash('danger', 'Artikel tidak ditemukan atau bukan milik Anda. Perubahan ditolak.');
                return redirect()->route('user.articles');
            }
        }

        $fields = ['judul', 'daerah', 'kategori', 'ringkasan', 'asal_usul', 'bahan', 'langkah', 'porsi', 'waktu_masak', 'kesulitan', 'narasumber'];
        $d = [];
        foreach ($fields as $f) {
            $d[$f] = trim((string) $request->input($f, ''));
        }
        $d['status'] = $a ? $a->status : (config('nusantara.moderasi_artikel') ? 'pending' : 'publish');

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
                DB::update("UPDATE articles SET $set WHERE id = ? AND user_id = ?", [...$vals, $a->id, $me->id]);
                Nusantara::flash('success', 'Artikel "' . $d['judul'] . '" berhasil diperbarui.');
            } else {
                DB::insert("INSERT INTO articles SET user_id = ?, $set", [$me->id, ...$vals]);
                Nusantara::flash('success', $d['status'] === 'pending'
                    ? 'Artikel tersimpan dan menunggu persetujuan admin sebelum tampil di publik.'
                    : 'Artikel "' . $d['judul'] . '" berhasil diterbitkan.');
            }
            return redirect()->route('user.articles');
        }

        return view('panel.article_form', [
            'pageTitle'  => $a ? 'Edit Resep' : 'Tulis Resep Baru',
            'activeMenu' => 'artikel',
            'adminScope' => false,
            'listUrl'    => route('user.articles'),
            'formAction' => $a ? route('user.articles.update', $a->id) : route('user.articles.store'),
            'a'          => $a,
            'd'          => $d,
            'errorsMap'  => $errors,
        ]);
    }

    public function galleries()
    {
        $me = Auth::user();
        $rows = DB::select('SELECT * FROM gallery WHERE user_id = ? ORDER BY created_at DESC', [$me->id]);

        return view('user.galleries', [
            'pageTitle'  => 'Galeri Saya',
            'activeMenu' => 'galeri',
            'rows'       => $rows,
        ]);
    }

    public function deleteGallery(Request $request)
    {
        $me = Auth::user();
        $id = (int) $request->input('id', 0);
        $row = DB::selectOne('SELECT file_foto, nama_makanan FROM gallery WHERE id = ? AND user_id = ?', [$id, $me->id]);
        if ($row) {
            DB::delete('DELETE FROM gallery WHERE id = ? AND user_id = ?', [$id, $me->id]);
            UploadService::delete($row->file_foto, 'galeri');
            Nusantara::flash('success', 'Foto "' . $row->nama_makanan . '" berhasil dihapus.');
        } else {
            Nusantara::flash('danger', 'Foto tidak ditemukan atau bukan milik Anda.');
        }

        return redirect()->route('user.galleries');
    }

    public function galleryForm(?int $id = null)
    {
        $me = Auth::user();
        $g = null;
        if ($id) {
            $g = DB::selectOne(
                'SELECT g.*, u.nama AS pengunggah FROM gallery g JOIN users u ON u.id = g.user_id WHERE g.id = ? AND g.user_id = ?',
                [$id, $me->id]
            );
            if (!$g) {
                Nusantara::flash('danger', 'Foto tidak ditemukan atau bukan milik Anda. Perubahan ditolak.');
                return redirect()->route('user.galleries');
            }
        }

        $fields = ['nama_makanan', 'daerah', 'kategori', 'deskripsi'];
        $d = [];
        foreach ($fields as $f) {
            $d[$f] = $g ? (string) ($g->$f ?? '') : '';
        }

        return view('panel.gallery_form', [
            'pageTitle'  => $g ? 'Edit Foto Galeri' : 'Tambah Foto Galeri',
            'activeMenu' => 'galeri',
            'adminScope' => false,
            'listUrl'    => route('user.galleries'),
            'formAction' => $g ? route('user.galleries.update', $g->id) : route('user.galleries.store'),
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
            $g = DB::selectOne(
                'SELECT g.*, u.nama AS pengunggah FROM gallery g JOIN users u ON u.id = g.user_id WHERE g.id = ? AND g.user_id = ?',
                [$id, $me->id]
            );
            if (!$g) {
                Nusantara::flash('danger', 'Foto tidak ditemukan atau bukan milik Anda. Perubahan ditolak.');
                return redirect()->route('user.galleries');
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
                DB::update('UPDATE gallery SET nama_makanan=?, daerah=?, kategori=?, deskripsi=?, file_foto=? WHERE id = ? AND user_id = ?', [...$vals, $g->id, $me->id]);
                Nusantara::flash('success', 'Foto "' . $d['nama_makanan'] . '" berhasil diperbarui.');
            } else {
                DB::insert('INSERT INTO gallery (nama_makanan, daerah, kategori, deskripsi, file_foto, user_id) VALUES (?,?,?,?,?,?)', [...$vals, $me->id]);
                Nusantara::flash('success', 'Foto "' . $d['nama_makanan'] . '" berhasil ditambahkan ke galeri.');
            }
            return redirect()->route('user.galleries');
        }

        return view('panel.gallery_form', [
            'pageTitle'  => $g ? 'Edit Foto Galeri' : 'Tambah Foto Galeri',
            'activeMenu' => 'galeri',
            'adminScope' => false,
            'listUrl'    => route('user.galleries'),
            'formAction' => $g ? route('user.galleries.update', $g->id) : route('user.galleries.store'),
            'g'          => $g,
            'd'          => $d,
            'errorsMap'  => $errors,
        ]);
    }

    public function favorites()
    {
        $me = Auth::user();
        $cardSelect = Nusantara::ARTICLE_CARD_SELECT;
        $rows = DB::select(
            "SELECT $cardSelect FROM favorites f JOIN articles a ON a.id = f.article_id JOIN users u ON u.id = a.user_id
             WHERE f.user_id = ? AND a.status = 'publish' ORDER BY f.created_at DESC",
            [$me->id]
        );

        return view('user.favorites', [
            'pageTitle'  => 'Resep Favorit',
            'activeMenu' => 'favorit',
            'rows'       => $rows,
        ]);
    }

    public function removeFavorite(Request $request)
    {
        $me = Auth::user();
        DB::delete('DELETE FROM favorites WHERE article_id = ? AND user_id = ?', [(int) $request->input('id', 0), $me->id]);
        Nusantara::flash('info', 'Resep dihapus dari daftar favorit.');
        return redirect()->route('user.favorites');
    }

    public function profile()
    {
        $me = Auth::user();
        return view('user.profile', [
            'pageTitle'  => 'Edit Profil',
            'activeMenu' => 'profil',
            'me'         => $me,
            'd'          => ['nama' => $me->nama, 'alamat' => $me->alamat, 'telp' => $me->telp],
            'errorsMap'  => [],
        ]);
    }

    public function updateProfile(Request $request)
    {
        $me = Auth::user();
        $d = [
            'nama'   => trim((string) $request->input('nama', '')),
            'alamat' => trim((string) $request->input('alamat', '')),
            'telp'   => trim((string) $request->input('telp', '')),
        ];
        $errors = [];

        if ($m = NusantaraValidator::nama($d['nama'])) $errors['nama'] = $m;
        if ($d['alamat'] === '') $errors['alamat'] = 'Domisili wajib diisi.';
        if ($m = NusantaraValidator::telp($d['telp'])) $errors['telp'] = $m;
        $up = UploadService::check($request, 'foto');
        if ($up['error']) $errors['foto'] = $up['error'];

        if (!$errors) {
            $foto = $me->foto;
            if ($up['present'] && ($baru = UploadService::store($request, 'foto', 'profil', $up['ext']))) {
                UploadService::delete($foto, 'profil');
                $foto = $baru;
            }
            if ($request->input('hapus_foto') && !$up['present']) {
                UploadService::delete($foto, 'profil');
                $foto = null;
            }
            DB::update('UPDATE users SET nama = ?, alamat = ?, telp = ?, foto = ? WHERE id = ?', [$d['nama'], $d['alamat'], $d['telp'], $foto, $me->id]);
            Nusantara::flash('success', 'Profil berhasil diperbarui.');
            return redirect()->route('user.profile');
        }

        return view('user.profile', [
            'pageTitle'  => 'Edit Profil',
            'activeMenu' => 'profil',
            'me'         => $me,
            'd'          => $d,
            'errorsMap'  => $errors,
        ]);
    }

    public function password()
    {
        return view('user.password', [
            'pageTitle'  => 'Ganti Password',
            'activeMenu' => 'password',
            'errorsMap'  => [],
        ]);
    }

    public function updatePassword(Request $request)
    {
        $me = Auth::user();
        $lama = (string) $request->input('password_lama', '');
        $p1 = (string) $request->input('password', '');
        $p2 = (string) $request->input('password2', '');
        $errors = [];

        if ($lama === '') $errors['password_lama'] = 'Password lama wajib diisi.';
        elseif (!Hash::check($lama, $me->password)) $errors['password_lama'] = 'Password lama tidak sesuai.';
        $errors += NusantaraValidator::password($p1, $p2);
        if (!$errors && Hash::check($p1, $me->password)) {
            $errors['password'] = 'Password baru tidak boleh sama dengan password lama.';
        }

        if (!$errors) {
            DB::update('UPDATE users SET password = ? WHERE id = ?', [Hash::make($p1), $me->id]);
            $request->session()->regenerate();
            Nusantara::flash('success', 'Password berhasil diganti.');
            return redirect()->route('user.dashboard');
        }

        return view('user.password', [
            'pageTitle'  => 'Ganti Password',
            'activeMenu' => 'password',
            'errorsMap'  => $errors,
        ]);
    }
}
