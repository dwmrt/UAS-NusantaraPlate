<?php

use App\Http\Middleware\EnsureActiveSession;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureLoggedIn;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            EnsureActiveSession::class,
        ]);

        $middleware->alias([
            'np.auth'  => EnsureLoggedIn::class,
            'np.admin' => EnsureAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
