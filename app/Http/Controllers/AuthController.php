<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CaptchaService;
use App\Services\NusantaraValidator;
use App\Services\UploadService;
use App\Support\Nusantara;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    private function loginLockStatus(string $email, string $ip): array
    {
        $minutes = (int) config('nusantara.login_lock_minutes', 15);
        $r = DB::selectOne(
            "SELECT COUNT(*) n,
                    TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(MAX(attempted_at), INTERVAL $minutes MINUTE)) AS sisa
             FROM login_attempts
             WHERE (email = ? OR ip = ?) AND attempted_at > (NOW() - INTERVAL $minutes MINUTE)",
            [$email, $ip]
        );
        $sisa = ($r && $r->sisa !== null) ? (int) $r->sisa : 0;
        return [(int) ($r->n ?? 0), max(0, $sisa)];
    }

    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->isAdmin() ? 'admin.dashboard' : 'user.dashboard');
        }

        return view('auth.login', [
            'pageTitle' => 'Masuk',
            'error'     => '',
            'email'     => '',
        ]);
    }

    public function login(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->isAdmin() ? 'admin.dashboard' : 'user.dashboard');
        }

        $maxAttempts = (int) config('nusantara.login_max_attempts', 5);
        $lockMinutes = (int) config('nusantara.login_lock_minutes', 15);
        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');
        $ip = $request->ip() ?? '0.0.0.0';
        $error = '';

        [$gagal, $sisa] = $this->loginLockStatus($email, $ip);

        if ($gagal >= $maxAttempts) {
            $error = 'Login diblokir sementara karena salah ' . $maxAttempts . ' kali. Coba lagi dalam ' . max(1, (int) ceil($sisa / 60)) . ' menit.';
        } elseif ($email === '' || $password === '') {
            $error = 'Email dan password wajib diisi.';
        } else {
            $user = User::where('email', $email)->first();

            if ($user && Hash::check($password, $user->password)) {
                if (!$user->isActive()) {
                    $error = 'Akun Anda telah dinonaktifkan oleh admin. Hubungi admin melalui halaman Contact Us.';
                } else {
                    DB::delete('DELETE FROM login_attempts WHERE email = ? OR ip = ?', [$email, $ip]);
                    Auth::login($user);
                    $request->session()->regenerate();
                    $request->session()->put('last_activity', time());
                    Nusantara::flash('success', 'Selamat datang kembali, ' . $user->nama . '.');

                    $next = $request->session()->pull('after_login');
                    if ($next && str_starts_with($next, url('/'))) {
                        return redirect()->to($next);
                    }
                    return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'user.dashboard');
                }
            } else {
                DB::insert('INSERT INTO login_attempts (email, ip) VALUES (?, ?)', [$email, $ip]);
                $sisaCoba = $maxAttempts - ($gagal + 1);
                $error = $sisaCoba > 0
                    ? "Email atau password salah. Sisa percobaan: $sisaCoba kali."
                    : 'Email atau password salah. Login diblokir sementara selama ' . $lockMinutes . ' menit.';
            }
        }

        return view('auth.login', [
            'pageTitle' => 'Masuk',
            'error'     => $error,
            'email'     => $email,
        ]);
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route('user.dashboard');
        }

        CaptchaService::generate();
        return view('auth.register', [
            'pageTitle' => 'Daftar Akun',
            'd'         => array_fill_keys(['nama', 'username', 'alamat', 'telp', 'email'], ''),
            'errorsMap' => [],
            'setuju'    => false,
        ]);
    }

    public function register(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('user.dashboard');
        }

        $d = [];
        foreach (['nama', 'username', 'alamat', 'telp', 'email'] as $k) {
            $d[$k] = trim((string) $request->input($k, ''));
        }
        $d['password'] = (string) $request->input('password', '');
        $d['password2'] = (string) $request->input('password2', '');

        $errors = NusantaraValidator::validateUser($d, true);
        if (!CaptchaService::validate($request->input('captcha'))) {
            $errors['captcha'] = 'Kode keamanan salah. Ketik kode baru yang tampil di atas.';
        }
        $up = UploadService::check($request, 'foto');
        if ($up['error']) {
            $errors['foto'] = $up['error'];
        }
        $setuju = (bool) $request->input('setuju');
        if (!$setuju) {
            $errors['setuju'] = 'Anda harus menyetujui aturan keaslian konten.';
        }

        if (!$errors) {
            $foto = $up['present'] ? UploadService::store($request, 'foto', 'profil', $up['ext']) : null;
            User::create([
                'nama'     => $d['nama'],
                'username' => $d['username'],
                'alamat'   => $d['alamat'],
                'telp'     => $d['telp'],
                'email'    => $d['email'],
                'password' => Hash::make($d['password']),
                'foto'     => $foto,
                'role'     => 'user',
                'status'   => 'aktif',
            ]);
            Nusantara::flash('success', 'Pendaftaran berhasil. Silakan login dengan email dan password Anda.');
            return redirect()->route('login');
        }

        CaptchaService::generate();
        return view('auth.register', [
            'pageTitle' => 'Daftar Akun',
            'd'         => $d,
            'errorsMap' => $errors,
            'setuju'    => $setuju,
        ]);
    }

    public function logout(Request $request)
    {
        $token = (string) ($request->query('token') ?? $request->input('_token') ?? '');
        if ($request->isMethod('get') && !hash_equals((string) $request->session()->token(), $token)) {
            Nusantara::flash('danger', 'Permintaan logout tidak valid.');
            return redirect()->route('home');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Nusantara::flash('info', 'Anda telah keluar dari akun.');
        return redirect()->route('home');
    }
}
