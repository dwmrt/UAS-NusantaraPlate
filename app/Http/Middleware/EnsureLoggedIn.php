<?php

namespace App\Http\Middleware;

use App\Support\Nusantara;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureLoggedIn
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            $request->session()->put('after_login', $request->fullUrl());
            Nusantara::flash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
            return redirect()->route('login');
        }

        return $next($request);
    }
}
