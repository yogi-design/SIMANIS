<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Memastikan hanya pengguna dengan status ACTIVE yang dapat menggunakan aplikasi.
     * Jika akun dinonaktifkan di tengah sesi, sesi akan langsung dimatikan secara paksa.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();

            if (! $user->isActive()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'login_failed' => 'Akun Anda telah dinonaktifkan. Sesi Anda telah diakhiri oleh sistem.',
                ]);
            }
        }

        return $next($request);
    }
}
