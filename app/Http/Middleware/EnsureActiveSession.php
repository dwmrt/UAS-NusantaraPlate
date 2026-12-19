<?php

namespace App\Http\Middleware;

use App\Support\Nusantara;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $timeout = (int) config('nusantara.session_timeout', 1800);
            $last = $request->session()->get('last_activity');

            if ($last && (time() - (int) $last) > $timeout) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                Nusantara::flash('warning', 'Sesi Anda berakhir karena tidak ada aktivitas selama 30 menit. Silakan login kembali.');
            } else {
                $request->session()->put('last_activity', time());
                $user = Auth::user()->fresh();
                if (!$user || $user->status !== 'aktif') {
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                    Nusantara::flash('danger', 'Akun Anda telah dinonaktifkan oleh admin.');
                } else {
                    Auth::setUser($user);
                }
            }
        }

        return $next($request);
    }
}
