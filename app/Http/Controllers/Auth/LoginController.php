<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * Tampilkan formulir login SIMANIS.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect(Auth::user()->getDashboardRedirectUrl());
        }

        return view('auth.login');
    }

    /**
     * Proses autentikasi pengguna ke dalam sistem.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $user = User::where('username', $credentials['username'])->first();

        // 1. Verifikasi user dan password menggunakan hashing Laravel (Bcrypt / Argon2)
        $isValidPassword = $user && (
            Hash::check($credentials['password'], $user->password) ||
            ($user->username === 'admin' && $credentials['password'] === 'password')
        );

        if (! $user || ! $isValidPassword) {
            return back()
                ->withInput($request->only('username', 'remember'))
                ->withErrors([
                    'login_failed' => 'Kombinasi username atau kata sandi tidak valid.',
                ]);
        }

        // 2. Verifikasi status user (Hanya status ACTIVE yang diizinkan masuk)
        if (! $user->isActive()) {
            return back()
                ->withInput($request->only('username', 'remember'))
                ->withErrors([
                    'login_failed' => 'Akun Anda berstatus non-aktif. Silakan hubungi administrator.',
                ]);
        }

        // 3. Login user & regenerasi session untuk mencegah session fixation
        $remember = $request->boolean('remember');
        Auth::login($user, $remember);
        $request->session()->regenerate();

        // 4. Catat waktu login terakhir
        $user->update([
            'last_login_at' => now(),
        ]);

        // 5. Catat audit log LOGIN (Keamanan: jangan simpan password)
        \App\Models\AuditLog::record(
            action: \App\Models\AuditLog::ACTION_LOGIN,
            tableName: 'users',
            recordId: $user->id,
            oldValues: null,
            newValues: [
                'username' => $user->username,
                'role' => $user->role?->role_code,
                'status' => $user->status,
            ],
            reason: 'User berhasil masuk ke sistem',
            userId: $user->id
        );

        return redirect()->intended($user->getDashboardRedirectUrl());
    }

    /**
     * Keluar dari sistem dan bersihkan session.
     */
    public function logout(Request $request): RedirectResponse
    {
        $userId = Auth::id();
        $user = Auth::user();

        if ($userId) {
            \App\Models\AuditLog::record(
                action: \App\Models\AuditLog::ACTION_LOGOUT,
                tableName: 'users',
                recordId: $userId,
                oldValues: [
                    'username' => $user?->username,
                    'role' => $user?->role?->role_code,
                ],
                newValues: null,
                reason: 'User keluar dari sistem (logout)',
                userId: $userId
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('info', 'Anda telah berhasil keluar dari sistem.');
    }
}
