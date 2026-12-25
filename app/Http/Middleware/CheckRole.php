<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Memeriksa otorisasi role pengguna.
     *
     * Mendukung penggunaan tunggal maupun multi-role:
     * - middleware('role:OWNER')
     * - middleware('role:ADMIN,SUPERVISOR')
     * - middleware('role:OWNER|SUPERADMIN')
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // 1. Pastikan pengguna sudah login
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // 2. Pastikan akun pengguna berstatus ACTIVE
        if (! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'login_failed' => 'Akun Anda telah dinonaktifkan. Sesi Anda telah diakhiri.',
            ]);
        }

        // 3. Pastikan relasi role user tersedia
        if (! $user->role) {
            abort(403, 'Akses Ditolak: Pengguna tidak memiliki role yang terdaftar.');
        }

        // 3. Normalisasi parameter role (dukung pemisah koma atau pipe)
        $allowedRoles = [];
        foreach ($roles as $roleParam) {
            foreach (preg_split('/[,|]/', $roleParam) as $role) {
                $role = trim($role);
                if ($role !== '') {
                    $allowedRoles[] = strtoupper($role);
                }
            }
        }

        // 4. Verifikasi wewenang role pengguna
        if (! in_array(strtoupper($user->role->role_code), $allowedRoles, true)) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk mengakses halaman ini.');
        }

        return $next($request);
    }
}
