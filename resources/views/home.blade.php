<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIMANIS - Sesi Terautentikasi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#070D1A] text-slate-100 flex flex-col justify-between selection:bg-teal-500 selection:text-white">

    <!-- Top Bar -->
    <header class="w-full px-6 py-4 bg-slate-900/60 border-b border-slate-800 flex items-center justify-between">
        <div class="flex items-center space-x-3">
            <span class="w-2.5 h-2.5 rounded-full bg-teal-400"></span>
            <span class="font-bold tracking-wide text-white">SIMANIS</span>
            <span class="text-xs px-2 py-0.5 rounded bg-teal-900/40 text-teal-300 border border-teal-700/50">PHASE 1B ROLE OK</span>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="px-3.5 py-1.5 text-xs font-semibold rounded-lg bg-rose-600/20 text-rose-300 hover:bg-rose-600/30 border border-rose-500/30 transition">
                Keluar (Logout)
            </button>
        </form>
    </header>

    <!-- Main Content -->
    <main class="flex-1 flex items-center justify-center p-6">
        <div class="max-w-lg w-full bg-slate-900/80 border border-slate-700/80 rounded-2xl p-8 shadow-2xl">
            <div class="inline-flex p-3 rounded-xl bg-teal-500/10 text-teal-400 border border-teal-500/30 mb-4">
                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-white mb-2">{{ $title ?? 'Autentikasi Berhasil' }}</h2>
            <p class="text-sm text-slate-400 mb-6">Anda telah berhasil masuk ke sistem kendali SIMANIS.</p>

            <div class="bg-slate-950/60 rounded-xl p-4 border border-slate-800 font-mono text-xs space-y-2 mb-6">
                <div class="flex justify-between">
                    <span class="text-slate-400">Username:</span>
                    <span class="text-teal-300 font-bold">{{ $user->username }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Role:</span>
                    <span class="text-slate-200">{{ $user->role->role_name ?? 'N/A' }} ({{ $user->role->role_code ?? '-' }})</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Status Akun:</span>
                    <span class="text-emerald-400 font-semibold">{{ $user->status }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Terakhir Login:</span>
                    <span class="text-slate-300">{{ $user->last_login_at ? $user->last_login_at->format('d M Y H:i:s') : 'Baru saja' }}</span>
                </div>
            </div>

            <p class="text-xs text-slate-400 text-center">
                Dashboard & modul operasional akan dibangun pada fase selanjutnya (PHASE 2 & seterusnya).
            </p>
        </div>
    </main>

    <footer class="py-3 px-6 text-center text-xs text-slate-400 border-t border-slate-800/60 bg-slate-950/30">
        SIMANIS - Pusat Kendali Produksi Maklon
    </footer>
</body>
</html>
