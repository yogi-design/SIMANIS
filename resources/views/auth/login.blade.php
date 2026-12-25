<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Login - SIMANIS (Pusat Kendali Produksi Maklon)</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .font-mono-num {
            font-family: 'JetBrains Mono', monospace;
        }
        .bg-grid-industrial {
            background-size: 36px 36px;
            background-image: 
                linear-gradient(to right, rgba(20, 184, 166, 0.05) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(20, 184, 166, 0.05) 1px, transparent 1px);
        }
        .radial-glow {
            background: radial-gradient(circle at 50% 20%, rgba(13, 148, 136, 0.18) 0%, rgba(11, 19, 37, 0) 65%);
        }
    </style>
</head>
<body class="min-h-screen bg-[#070D1A] text-slate-100 flex flex-col justify-between relative selection:bg-teal-500 selection:text-white">

    <!-- Industrial Modern Background Grid & Glows -->
    <div class="fixed inset-0 bg-grid-industrial pointer-events-none z-0"></div>
    <div class="fixed inset-0 radial-glow pointer-events-none z-0"></div>

    <!-- Subtle Tech Accents / Industrial Top Border -->
    <div class="relative z-10 w-full h-1 bg-gradient-to-r from-transparent via-teal-500 to-transparent opacity-80"></div>

    <!-- Top Status Bar (Industrial Indicator) -->
    <header class="relative z-10 w-full px-4 sm:px-8 py-4 flex items-center justify-between text-xs text-slate-400">
        <div class="flex items-center space-x-2">
            <span class="inline-block w-2 h-2 rounded-full bg-teal-400 animate-pulse"></span>
            <span class="font-mono-num tracking-wider text-slate-300 uppercase">SIMANIS CORE v1.0</span>
            <span class="hidden sm:inline text-slate-600">|</span>
            <span class="hidden sm:inline text-slate-400">INTEGRATED KNITTING MANAGEMENT</span>
        </div>
        <div class="flex items-center space-x-2 font-mono-num text-slate-400">
            <span class="hidden md:inline">SECURITY:</span>
            <span class="px-2 py-0.5 rounded bg-slate-800/80 border border-slate-700/60 text-teal-400 text-[11px]">HASHED AUTH</span>
        </div>
    </header>

    <!-- Main Content: Login Panel -->
    <main class="relative z-10 flex-1 flex items-center justify-center px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
        <div class="w-full max-w-md">
            
            <!-- Branding Header -->
            <div class="text-center mb-6 sm:mb-8">
                <!-- Industrial Logo Icon -->
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-br from-teal-500/20 via-slate-800 to-slate-900 border border-teal-500/40 shadow-xl shadow-teal-950/50 mb-4 group transition-transform hover:scale-105 duration-300">
                    <svg class="w-8 h-8 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <!-- Knitting / Spool / Factory Engine Symbol -->
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                    </svg>
                </div>
                
                <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-white mb-1.5 flex items-center justify-center gap-2">
                    <span>SIMANIS</span>
                    <span class="text-teal-400 text-sm font-semibold px-2 py-0.5 rounded bg-teal-500/10 border border-teal-500/30 font-mono-num align-middle">PROD</span>
                </h1>
                
                <p class="text-xs uppercase tracking-widest text-teal-400 font-semibold mb-1">
                    Sistem Manajemen Maklon Integrasi
                </p>
                <p class="text-sm text-slate-400 font-medium">
                    Pusat Kendali Produksi Maklon
                </p>
            </div>

            <!-- Login Card -->
            <div class="bg-[#0E172A]/90 backdrop-blur-xl border border-slate-700/70 rounded-2xl shadow-2xl shadow-black/80 overflow-hidden">
                
                <!-- Card Header Stripe -->
                <div class="px-6 py-4 bg-slate-800/40 border-b border-slate-700/60 flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-slate-600"></span>
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-300">Autentikasi Akses Sistem</span>
                    </div>
                    <span class="text-[11px] text-slate-400 font-mono-num">PORTAL OPERASIONAL</span>
                </div>

                <div class="p-6 sm:p-8">
                    <!-- Global Safe Feedback / Error Notification -->
                    @if ($errors->has('login_failed'))
                        <div class="mb-5 p-3.5 rounded-xl bg-rose-950/50 border border-rose-500/50 text-rose-200 text-xs sm:text-sm flex items-start space-x-3 animate-shake">
                            <svg class="w-5 h-5 text-rose-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <div>
                                <span class="font-semibold block text-rose-300">Akses Ditolak</span>
                                <span class="text-rose-200/90">{{ $errors->first('login_failed') }}</span>
                            </div>
                        </div>
                    @endif

                    @if (session('info'))
                        <div class="mb-5 p-3.5 rounded-xl bg-teal-950/50 border border-teal-500/40 text-teal-200 text-xs sm:text-sm flex items-center space-x-3">
                            <svg class="w-5 h-5 text-teal-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>{{ session('info') }}</span>
                        </div>
                    @endif

                    <!-- FORM -->
                    <form id="loginForm" method="POST" action="{{ route('login.post') }}" novalidate>
                        @csrf

                        <!-- Username Field -->
                        <div class="mb-5">
                            <label for="username" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">
                                Username
                            </label>
                            <div class="relative rounded-xl shadow-sm">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                </div>
                                <input 
                                    type="text" 
                                    id="username" 
                                    name="username" 
                                    value="{{ old('username') }}" 
                                    required 
                                    autofocus 
                                    autocomplete="username"
                                    placeholder="Masukkan username Anda" 
                                    class="w-full pl-11 pr-4 py-2.5 sm:py-3 bg-slate-900/90 text-white placeholder-slate-500 rounded-xl border text-sm transition-all focus:outline-none focus:ring-2 focus:ring-teal-500/50 focus:border-teal-500 @error('username') border-rose-500 ring-1 ring-rose-500/50 @else border-slate-700 hover:border-slate-600 @enderror"
                                >
                            </div>
                            @error('username')
                                <p class="mt-1.5 text-xs text-rose-400 flex items-center space-x-1">
                                    <span>•</span>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <!-- Password Field -->
                        <div class="mb-5">
                            <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">
                                Password
                            </label>
                            <div class="relative rounded-xl shadow-sm">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                    </svg>
                                </div>
                                <input 
                                    type="password" 
                                    id="password" 
                                    name="password" 
                                    required 
                                    autocomplete="current-password"
                                    placeholder="••••••••" 
                                    class="w-full pl-11 pr-11 py-2.5 sm:py-3 bg-slate-900/90 text-white placeholder-slate-500 rounded-xl border text-sm transition-all focus:outline-none focus:ring-2 focus:ring-teal-500/50 focus:border-teal-500 @error('password') border-rose-500 ring-1 ring-rose-500/50 @else border-slate-700 hover:border-slate-600 @enderror"
                                >
                                <!-- Show/Hide Password Button -->
                                <button 
                                    type="button" 
                                    id="togglePasswordBtn" 
                                    tabindex="-1"
                                    aria-label="Tampilkan atau sembunyikan kata sandi"
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-teal-400 transition-colors focus:outline-none"
                                >
                                    <!-- Eye icon (default: password hidden) -->
                                    <svg id="eyeIcon" class="w-5 h-5 block" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <!-- Eye-slash icon (when password visible) -->
                                    <svg id="eyeSlashIcon" class="w-5 h-5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                    </svg>
                                </button>
                            </div>
                            @error('password')
                                <p class="mt-1.5 text-xs text-rose-400 flex items-center space-x-1">
                                    <span>•</span>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <!-- Remember Me -->
                        <div class="flex items-center justify-between mb-6">
                            <label class="flex items-center cursor-pointer select-none text-xs sm:text-sm text-slate-300">
                                <input 
                                    type="checkbox" 
                                    name="remember" 
                                    id="remember" 
                                    {{ old('remember') ? 'checked' : '' }}
                                    class="w-4 h-4 rounded bg-slate-900 border-slate-700 text-teal-600 focus:ring-teal-500 focus:ring-offset-slate-900 transition"
                                >
                                <span class="ml-2.5 text-slate-300">Ingat Sesi Saya</span>
                            </label>
                            
                            <span class="text-[11px] text-slate-400 font-mono-num">SSL ENCRYPTED</span>
                        </div>

                        <!-- Submit Button with Loading State -->
                        <button 
                            type="submit" 
                            id="submitBtn" 
                            class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-teal-500 to-teal-600 hover:from-teal-400 hover:to-teal-500 text-white font-bold text-sm tracking-wide shadow-lg shadow-teal-900/50 hover:shadow-teal-700/60 active:scale-[0.99] transition-all duration-200 flex items-center justify-center space-x-2 focus:outline-none focus:ring-2 focus:ring-teal-400 focus:ring-offset-2 focus:ring-offset-slate-900 cursor-pointer disabled:opacity-75 disabled:cursor-not-allowed"
                        >
                            <!-- Default Text State -->
                            <span id="btnText" class="flex items-center justify-center space-x-2">
                                <span>MASUK</span>
                                <svg class="w-4 h-4 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                </svg>
                            </span>

                            <!-- Loading State (hidden by default) -->
                            <span id="btnLoading" class="hidden items-center justify-center space-x-2">
                                <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                <span>Memverifikasi Akun...</span>
                            </span>
                        </button>
                    </form>
                </div>

                <!-- Footer Card Info -->
                <div class="px-6 py-3.5 bg-slate-950/60 border-t border-slate-800/80 text-center">
                    <p class="text-[11px] text-slate-400">
                        Akses hanya untuk staf berwenang. Semua aktivitas tercatat dalam audit log.
                    </p>
                </div>
            </div>

            <!-- Security Footnote -->
            <div class="text-center mt-6 text-xs text-slate-400">
                &copy; {{ date('Y') }} SIMANIS. Hak Cipta Dilindungi.
            </div>

        </div>
    </main>

    <!-- Bottom Industrial Footer Bar -->
    <footer class="relative z-10 w-full px-4 sm:px-8 py-3 border-t border-slate-800/60 bg-slate-950/40 backdrop-blur text-[11px] text-slate-400 flex flex-col sm:flex-row items-center justify-between gap-2">
        <div class="flex items-center space-x-3">
            <span class="font-mono-num text-teal-400">KNITTING MAKLOON OPERATIONAL SYSTEM</span>
            <span class="text-slate-700 hidden sm:inline">•</span>
            <span class="hidden sm:inline">PENGENDALIAN MESIN & MUTASI BENANG</span>
        </div>
        <div class="font-mono-num text-slate-400">
            HOST: 127.0.0.1:8000
        </div>
    </footer>

    <!-- Client-side script: Show/Hide Password & Loading State -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Show / Hide Password Toggle
            const togglePasswordBtn = document.getElementById('togglePasswordBtn');
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            const eyeSlashIcon = document.getElementById('eyeSlashIcon');

            if (togglePasswordBtn && passwordInput) {
                togglePasswordBtn.addEventListener('click', function () {
                    const isPassword = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                    
                    if (isPassword) {
                        eyeIcon.classList.add('hidden');
                        eyeIcon.classList.remove('block');
                        eyeSlashIcon.classList.remove('hidden');
                        eyeSlashIcon.classList.add('block');
                    } else {
                        eyeIcon.classList.remove('hidden');
                        eyeIcon.classList.add('block');
                        eyeSlashIcon.classList.add('hidden');
                        eyeSlashIcon.classList.remove('block');
                    }
                });
            }

            // 2. Submit Loading State
            const loginForm = document.getElementById('loginForm');
            const submitBtn = document.getElementById('submitBtn');
            const btnText = document.getElementById('btnText');
            const btnLoading = document.getElementById('btnLoading');

            if (loginForm && submitBtn) {
                loginForm.addEventListener('submit', function (e) {
                    const username = document.getElementById('username').value.trim();
                    const password = passwordInput.value;

                    // Only show loading if inputs are not empty (prevent immediate freeze if browser validation applies)
                    if (username !== '' && password !== '') {
                        submitBtn.disabled = true;
                        btnText.classList.add('hidden');
                        btnLoading.classList.remove('hidden');
                        btnLoading.classList.add('flex');
                    }
                });
            }
        });
    </script>
</body>
</html>
