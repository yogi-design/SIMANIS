<!-- TOPBAR COMPONENT: Industrial Modern Header -->
<header class="print:hidden h-16 bg-[#0B1325]/90 backdrop-blur-md border-b border-slate-800/80 sticky top-0 z-30 flex items-center justify-between px-4 sm:px-6">
    
    <!-- Left Section: Mobile Toggle & Breadcrumb / Control Center Title -->
    <div class="flex items-center space-x-3">
        <!-- Mobile Hamburger Button -->
        <button 
            @click="mobileSidebarOpen = !mobileSidebarOpen" 
            class="lg:hidden p-2 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800/80 focus:outline-none focus:ring-2 focus:ring-teal-500/50"
            aria-label="Toggle Mobile Menu"
        >
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <!-- Desktop Quick Collapse Toggle -->
        <button 
            @click="toggleSidebar()" 
            class="hidden lg:flex p-2 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800/60 focus:outline-none focus:ring-2 focus:ring-teal-500/50 transition-colors"
            title="Toggle Sidebar Collapse"
        >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h8m-8 6h16" />
            </svg>
        </button>

        <!-- Context / Title Badge -->
        <div class="flex items-center space-x-2">
            <span class="hidden sm:inline-block w-1.5 h-1.5 rounded-full bg-teal-400"></span>
            <span class="text-xs sm:text-sm font-bold tracking-wide text-white uppercase font-mono">
                {{ $headerTitle ?? 'PUSAT KENDALI PRODUKSI MAKLON' }}
            </span>
        </div>
    </div>

    <!-- Right Section: System Indicator, Notifications & User Info -->
    <div class="flex items-center space-x-2 sm:space-x-4">

        <!-- System Heartbeat Indicator (Industrial badge) -->
        <div class="hidden md:flex items-center space-x-2 px-3 py-1 rounded-lg bg-slate-900/80 border border-slate-800 text-[11px] font-mono text-slate-400">
            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
            <span class="text-slate-300">SYSTEM NORMAL</span>
        </div>

        <!-- Theme Mode Selector (Dark / Light / Kansei / System) -->
        <div class="relative" x-data="themeSelector">
            <button 
                @click="open = !open" 
                @click.away="open = false"
                type="button"
                class="flex items-center space-x-2 px-2.5 py-1.5 rounded-xl bg-slate-900/80 hover:bg-slate-800 border border-slate-800 hover:border-slate-700 text-slate-300 hover:text-white text-xs font-medium transition-all focus:outline-none focus:ring-2 focus:ring-teal-500/50 shadow-sm"
                title="Pilihan Tampilan (Mode Gelap, Terang, Kansei, Mengikuti Sistem)"
                aria-label="Pilihan Tema Tampilan"
            >
                <!-- Icon: Dark -->
                <span x-show="currentTheme === 'dark'" class="flex items-center text-violet-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                    </svg>
                </span>
                <!-- Icon: Light -->
                <span x-show="currentTheme === 'light'" class="flex items-center text-amber-400" style="display: none;">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </span>
                <!-- Icon: Kansei -->
                <span x-show="currentTheme === 'kansei'" class="flex items-center text-emerald-400" style="display: none;">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                </span>
                <!-- Icon: System -->
                <span x-show="currentTheme === 'system'" class="flex items-center text-teal-400" style="display: none;">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </span>

                <span class="hidden sm:inline font-mono text-[11px] font-semibold text-slate-300" x-text="currentTheme === 'dark' ? 'Gelap' : (currentTheme === 'light' ? 'Terang' : (currentTheme === 'kansei' ? 'Kansei' : 'Sistem'))"></span>

                <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
            </button>

            <!-- Dropdown Menu -->
            <div 
                x-show="open" 
                x-transition:enter="transition ease-out duration-100"
                x-transition:enter-start="transform opacity-0 scale-95"
                x-transition:enter-end="transform opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-75"
                x-transition:leave-start="transform opacity-100 scale-100"
                x-transition:leave-end="transform opacity-0 scale-95"
                class="theme-dropdown-menu absolute right-0 mt-2 w-64 bg-[#0F172A] border border-slate-700/80 rounded-2xl shadow-2xl p-2 z-50 text-xs"
                style="display: none;"
            >
                <div class="px-3 py-1.5 text-[10px] font-mono font-bold text-slate-400 uppercase tracking-wider border-b border-slate-800 mb-1.5 flex items-center justify-between">
                    <span>PILIHAN TAMPILAN</span>
                    <span class="text-teal-400 font-mono text-[9px]" x-text="currentTheme === 'kansei' ? 'KANSEI 40+' : (resolvedDark ? 'DARK' : 'LIGHT')"></span>
                </div>

                <!-- 1. Mode Kansei (Ergonomis 40-50 th) -->
                <button 
                    type="button"
                    @click="setTheme('kansei')"
                    class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-left transition-all mb-1 group"
                    :class="currentTheme === 'kansei' ? 'bg-emerald-600/25 text-emerald-300 font-bold border border-emerald-500/40 shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white border border-transparent'"
                >
                    <div class="flex items-center space-x-2.5">
                        <div class="w-7 h-7 rounded-lg bg-emerald-500/20 text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-500/30">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                        </div>
                        <div>
                            <div class="flex items-center space-x-1.5">
                                <span class="font-bold text-xs">Mode Kansei</span>
                                <span class="text-[9px] px-1.5 py-0.2 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 font-bold uppercase tracking-wider">40-50 Th</span>
                            </div>
                            <p class="text-[10px] text-slate-400 group-hover:text-slate-300 font-normal">Teks besar, kontras teduh & tombol lega</p>
                        </div>
                    </div>
                    <span x-show="currentTheme === 'kansei'" class="text-emerald-400 font-bold ml-1">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </span>
                </button>

                <!-- Divider -->
                <div class="h-px bg-slate-800/80 my-1"></div>

                <!-- 2. Mode Terang -->
                <button 
                    type="button"
                    @click="setTheme('light')"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-left transition-all mb-0.5 group"
                    :class="currentTheme === 'light' ? 'bg-amber-500/20 text-amber-300 font-bold border border-amber-500/30 shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white border border-transparent'"
                >
                    <div class="flex items-center space-x-2.5">
                        <svg class="w-4 h-4 text-amber-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                        <div>
                            <span class="block">Mode Terang</span>
                            <span class="text-[10px] text-slate-400 block -mt-0.5">Tampilan putih bersih</span>
                        </div>
                    </div>
                    <span x-show="currentTheme === 'light'" class="text-amber-400 font-bold" style="display: none;">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </span>
                </button>

                <!-- 3. Mode Gelap -->
                <button 
                    type="button"
                    @click="setTheme('dark')"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-left transition-all mb-0.5 group"
                    :class="currentTheme === 'dark' ? 'bg-violet-600/20 text-violet-300 font-bold border border-violet-500/30 shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white border border-transparent'"
                >
                    <div class="flex items-center space-x-2.5">
                        <svg class="w-4 h-4 text-violet-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                        </svg>
                        <div>
                            <span class="block">Mode Gelap</span>
                            <span class="text-[10px] text-slate-400 block -mt-0.5">Industrial control center</span>
                        </div>
                    </div>
                    <span x-show="currentTheme === 'dark'" class="text-violet-400 font-bold">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </span>
                </button>

                <!-- 4. Mengikuti Sistem -->
                <button 
                    type="button"
                    @click="setTheme('system')"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-left transition-all group"
                    :class="currentTheme === 'system' ? 'bg-teal-500/20 text-teal-300 font-bold border border-teal-500/30 shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white border border-transparent'"
                >
                    <div class="flex items-center space-x-2.5">
                        <svg class="w-4 h-4 text-teal-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        <div>
                            <span class="block">Mengikuti Sistem</span>
                            <span class="text-[10px] text-slate-400 block -mt-0.5">Otomatis preferensi OS</span>
                        </div>
                    </div>
                    <span x-show="currentTheme === 'system'" class="text-teal-400 font-bold" style="display: none;">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </span>
                </button>
            </div>
        </div>

        <!-- Notification Dynamic Bell -->
        @php $alertsCount = isset($systemAlerts) ? count($systemAlerts) : 0; @endphp
        <div class="relative" x-data="{ notifyOpen: false }">
            <button 
                @click="notifyOpen = !notifyOpen" 
                @click.away="notifyOpen = false"
                class="relative p-2 rounded-xl text-slate-400 hover:text-teal-300 hover:bg-slate-800/60 focus:outline-none transition-colors"
                title="Notifikasi Sistem"
            >
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
                @if($alertsCount > 0)
                    <span class="absolute top-1.5 right-1.5 flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-rose-500"></span>
                    </span>
                @endif
            </button>

            <div 
                x-show="notifyOpen" 
                x-transition:enter="transition ease-out duration-100"
                x-transition:enter-start="transform opacity-0 scale-95"
                x-transition:enter-end="transform opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-75"
                x-transition:leave-start="transform opacity-100 scale-100"
                x-transition:leave-end="transform opacity-0 scale-95"
                class="theme-dropdown-menu absolute right-0 mt-2 w-80 bg-[#0F172A] border border-slate-700/80 rounded-2xl shadow-2xl py-3 z-50 text-xs"
                style="display: none;"
            >
                <div class="px-4 py-2 border-b border-slate-800 flex items-center justify-between">
                    <span class="font-bold text-white font-mono uppercase text-[11px]">NOTIFIKASI PRODUKSI</span>
                    <span class="text-[10px] {{ $alertsCount > 0 ? 'text-rose-400 font-bold' : 'text-teal-400' }} font-mono">{{ $alertsCount }} BARU</span>
                </div>
                @if($alertsCount > 0)
                    <div class="divide-y divide-slate-800/80 max-h-72 overflow-y-auto">
                        @foreach($systemAlerts as $alert)
                            <a href="{{ $alert['url'] }}" class="block px-4 py-3 hover:bg-slate-800/60 transition-colors">
                                <div class="font-bold {{ $alert['type'] === 'danger' ? 'text-rose-400' : ($alert['type'] === 'warning' ? 'text-amber-400' : 'text-teal-300') }}">
                                    {{ $alert['title'] }}
                                </div>
                                <div class="text-[11px] text-slate-400 mt-0.5">{{ $alert['desc'] }}</div>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="p-6 text-center text-slate-400">
                        <svg class="w-8 h-8 mx-auto text-slate-400 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                        </svg>
                        <p class="text-xs">Tidak ada peringatan mesin atau antrean pending saat ini.</p>
                    </div>
                @endif
            </div>
        </div>

        <div class="h-6 w-[1px] bg-slate-800"></div>

        <!-- User Information & Logout -->
        <div class="flex items-center space-x-3">
            <!-- User Avatar & Details -->
            <div class="flex items-center space-x-2.5">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-teal-500/20 to-slate-800 border border-teal-500/40 flex items-center justify-center text-teal-300 font-bold font-mono text-xs shadow-inner">
                    {{ strtoupper(substr(auth()->user()->username ?? 'U', 0, 2)) }}
                </div>
                <div class="hidden sm:block text-left">
                    <div class="text-xs font-bold text-white leading-tight">
                        {{ auth()->user()->username ?? 'Pengguna' }}
                    </div>
                    <div class="text-[10px] font-mono text-teal-400 flex items-center space-x-1">
                        <span class="inline-block w-1.5 h-1.5 rounded-full bg-teal-400"></span>
                        <span>{{ auth()->user()->role->role_name ?? auth()->user()->role->role_code ?? 'STAFF' }}</span>
                    </div>
                </div>
            </div>

            <!-- Logout Button -->
            <form method="POST" action="{{ route('logout') }}" class="ml-1 sm:ml-2">
                @csrf
                <button 
                    type="submit" 
                    class="p-2 sm:px-3 sm:py-1.5 rounded-xl bg-rose-950/40 hover:bg-rose-900/50 text-rose-300 hover:text-rose-200 border border-rose-500/30 hover:border-rose-500/50 text-xs font-semibold flex items-center space-x-1.5 transition-all shadow-sm focus:outline-none"
                    title="Keluar dari Sistem (Logout)"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    <span class="hidden md:inline">Logout</span>
                </button>
            </form>
        </div>

    </div>
</header>
