<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Alias Middleware
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'active' => \App\Http\Middleware\EnsureUserIsActive::class,
        ]);

        // Security Hardening: Tamu selalu diarahkan ke login
        $middleware->redirectGuestsTo('/login');

        // Security Hardening: Pengguna yang sudah login dicegah masuk /login
        $middleware->redirectUsersTo(function () {
            return Auth::user()?->getDashboardRedirectUrl() ?? '/dashboard';
        });

        // Security Hardening: Pastikan status user selalu diverifikasi aktif pada setiap request web
        $middleware->appendToGroup('web', \App\Http\Middleware\EnsureUserIsActive::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
