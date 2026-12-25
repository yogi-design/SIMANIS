<!-- SIDEBAR COMPONENT: Industrial Modern Production Control Center -->
<aside 
    :class="{
        'w-68': !sidebarCollapsed,
        'w-20': sidebarCollapsed,
        'translate-x-0': mobileSidebarOpen,
        '-translate-x-full lg:translate-x-0': !mobileSidebarOpen
    }"
    class="print:hidden fixed inset-y-0 left-0 z-40 bg-[#0B1325] border-r border-slate-800/80 flex flex-col transition-all duration-300 ease-in-out shadow-2xl lg:shadow-none"
>
    <!-- Brand / Control Center Header -->
    <div class="h-16 flex items-center justify-between px-4 border-b border-slate-800/80 bg-[#070D1A]/60">
        <a href="{{ route('home') }}" class="flex items-center space-x-3 overflow-hidden group">
            <!-- Industrial Hex/Spool Logo Icon -->
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-teal-500/20 to-slate-800 border border-teal-500/40 flex items-center justify-center shrink-0 shadow-md shadow-teal-950/40 group-hover:border-teal-400 transition-colors">
                <svg class="w-5 h-5 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                </svg>
            </div>
            <!-- Brand Text (Hidden when collapsed) -->
            <div x-show="!sidebarCollapsed" x-transition.opacity.duration.200ms class="whitespace-nowrap overflow-hidden">
                <div class="flex items-center space-x-1.5">
                    <span class="text-base font-extrabold tracking-wider text-white">SIMANIS</span>
                    <span class="text-[10px] px-1.5 py-0.2 rounded bg-teal-500/20 border border-teal-500/40 text-teal-300 font-mono font-semibold">OPS</span>
                </div>
                <p class="text-[10px] uppercase tracking-wider text-slate-400 font-medium">Control Center</p>
            </div>
        </a>

        <!-- Mobile Close Button (Visible on mobile only) -->
        <button 
            @click="mobileSidebarOpen = false" 
            class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 focus:outline-none"
            aria-label="Tutup Menu"
        >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- System Status Bar Indicator (Subtle control center indicator) -->
    <div x-show="!sidebarCollapsed" class="px-4 py-2 bg-slate-900/40 border-b border-slate-800/40 flex items-center justify-between text-[11px] font-mono text-slate-400">
        <span class="flex items-center space-x-1.5">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
            <span class="text-slate-300">NODE AKTIF</span>
        </span>
        <span class="text-teal-400/90 text-[10px]">REALTIME</span>
    </div>

    <!-- Navigation Menu Items (Scrollable) -->
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6 scrollbar-thin scrollbar-thumb-slate-800 scrollbar-track-transparent">

        <!-- 1. CONTROL CENTER -->
        <div>
            <div x-show="!sidebarCollapsed" class="px-3 mb-2 text-[10px] font-bold font-mono tracking-wider text-slate-400 uppercase">
                CONTROL CENTER
            </div>
            <div x-show="sidebarCollapsed" class="h-4 border-b border-slate-800/60 mb-2"></div>
            <div class="space-y-1">
                <!-- Dashboard -->
                <a 
                    href="{{ auth()->user()->isOperator() ? route('operator.dashboard') : route('dashboard') }}" 
                    class="group flex items-center px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('dashboard', 'operator.dashboard', 'home') ? 'bg-gradient-to-r from-teal-500/20 to-teal-500/5 text-teal-300 border border-teal-500/30 shadow-sm shadow-teal-950/40' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }}"
                    title="Dashboard"
                >
                    <svg class="w-5 h-5 shrink-0 transition-colors {{ request()->routeIs('dashboard', 'operator.dashboard', 'home') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Dashboard</span>
                </a>

                @if(!auth()->user()->isOperator())
                <!-- Production Monitor -->
                <a 
                    href="{{ route('monitor.production') }}" 
                    class="group flex items-center px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('monitor.production') ? 'bg-gradient-to-r from-teal-500/20 to-teal-500/5 text-teal-300 border border-teal-500/30 shadow-sm shadow-teal-950/40' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }}"
                    title="Production Monitor"
                >
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('monitor.production') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Production Monitor</span>
                    <span x-show="!sidebarCollapsed" class="ml-auto text-[9px] px-1.5 py-0.5 rounded bg-slate-800 text-slate-400 font-mono">LIVE</span>
                </a>

                <!-- Machine Monitor -->
                <a 
                    href="{{ route('monitor.machines') }}" 
                    class="group flex items-center px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('monitor.machines') ? 'bg-gradient-to-r from-teal-500/20 to-teal-500/5 text-teal-300 border border-teal-500/30 shadow-sm shadow-teal-950/40' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }}"
                    title="Machine Monitor"
                >
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('monitor.machines') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Machine Monitor</span>
                </a>
                @endif
            </div>
        </div>

        <!-- 2. OPERATIONS -->
        <div>
            <div x-show="!sidebarCollapsed" class="px-3 mb-2 text-[10px] font-bold font-mono tracking-wider text-slate-400 uppercase">
                OPERATIONS
            </div>
            <div x-show="sidebarCollapsed" class="h-4 border-b border-slate-800/60 mb-2"></div>
            <div class="space-y-1">
                @if(!auth()->user()->isOperator())
                <!-- Orders -->
                <a 
                    href="{{ route('orders.index') }}" 
                    class="group flex items-center px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('orders.*') ? 'bg-gradient-to-r from-teal-500/20 to-teal-500/5 text-teal-300 border border-teal-500/30 shadow-sm shadow-teal-950/40' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }}" 
                    title="Orders"
                >
                    <svg class="w-5 h-5 shrink-0 transition-colors {{ request()->routeIs('orders.*') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Orders</span>
                </a>

                <!-- Production Planning -->
                <a 
                    href="{{ route('production-plans.index') }}" 
                    class="group flex items-center px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('production-plans.*') ? 'bg-gradient-to-r from-teal-500/20 to-teal-500/5 text-teal-300 border border-teal-500/30 shadow-sm shadow-teal-950/40' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }}" 
                    title="Production Planning"
                >
                    <svg class="w-5 h-5 shrink-0 transition-colors {{ request()->routeIs('production-plans.*') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Production Planning</span>
                </a>
                @endif

                <!-- Production / Roll -->
                <a 
                    href="{{ route('production-rolls.index') }}" 
                    class="group flex items-center px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('production-rolls.index', 'production-rolls.show') ? 'bg-gradient-to-r from-teal-500/20 to-teal-500/5 text-teal-300 border border-teal-500/30 shadow-sm shadow-teal-950/40' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }}" 
                    title="Production / Roll"
                >
                    <svg class="w-5 h-5 shrink-0 transition-colors {{ request()->routeIs('production-rolls.index', 'production-rolls.show') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Production / Roll</span>
                </a>

                @if(auth()->user()->isOperator())
                <a 
                    href="{{ route('production-rolls.create') }}" 
                    class="group flex items-center px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('production-rolls.create', 'operator.roll-input') ? 'bg-gradient-to-r from-teal-500/20 to-teal-500/5 text-teal-300 border border-teal-500/30 shadow-sm shadow-teal-950/40' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }}" 
                    title="Input Roll Timbangan"
                >
                    <svg class="w-5 h-5 shrink-0 transition-colors {{ request()->routeIs('production-rolls.create', 'operator.roll-input') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Input Roll (Timbangan)</span>
                </a>
                @endif

                @if(!auth()->user()->isOperator())
                <!-- Quality Control -->
                <a 
                    href="{{ route('quality-controls.index') }}" 
                    class="group flex items-center px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('quality-controls.*') ? 'bg-gradient-to-r from-teal-500/20 to-teal-500/5 text-teal-300 border border-teal-500/30 shadow-sm shadow-teal-950/40' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }}" 
                    title="Quality Control"
                >
                    <svg class="w-5 h-5 shrink-0 transition-colors {{ request()->routeIs('quality-controls.*') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Quality Control</span>
                </a>

                <!-- Delivery / Surat Jalan -->
                <a 
                    href="{{ route('deliveries.index') }}" 
                    class="group flex items-center px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('deliveries.*') ? 'bg-gradient-to-r from-teal-500/20 to-teal-500/5 text-teal-300 border border-teal-500/30 shadow-sm shadow-teal-950/40' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }}" 
                    title="Delivery / Surat Jalan"
                >
                    <svg class="w-5 h-5 shrink-0 transition-colors {{ request()->routeIs('deliveries.*') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 4H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-2m-4-1v8m0 0l3-3m-3 3L9 8m-5 5h2.586a1 1 0 01.707.293l2.414 2.414a1 1 0 00.707.293h3.172a1 1 0 00.707-.293l2.414-2.414a1 1 0 01.707-.293H20" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Delivery / Surat Jalan</span>
                </a>

                <!-- Kontrabon -->
                <a 
                    href="{{ route('contract-bons.index') }}" 
                    class="group flex items-center px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('contract-bons.*') ? 'bg-gradient-to-r from-teal-500/20 to-teal-500/5 text-teal-300 border border-teal-500/30 shadow-sm shadow-teal-950/40' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }}" 
                    title="Kontrabon (Contract Bon)"
                >
                    <svg class="w-5 h-5 shrink-0 transition-colors {{ request()->routeIs('contract-bons.*') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Kontrabon</span>
                </a>
                @endif
            </div>
        </div>

        @if(!auth()->user()->isOperator())
        <!-- 3. MATERIAL -->
        <div>
            <div x-show="!sidebarCollapsed" class="px-3 mb-2 text-[10px] font-bold font-mono tracking-wider text-slate-400 uppercase">
                MATERIAL
            </div>
            <div x-show="sidebarCollapsed" class="h-4 border-b border-slate-800/60 mb-2"></div>
            <div class="space-y-1">
                <!-- Yarn / Material (Material Balance) -->
                <a 
                    href="{{ route('material.balance') }}" 
                    class="group flex items-center px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('material.balance', 'master.yarns.*') ? 'bg-gradient-to-r from-teal-500/20 to-teal-500/5 text-teal-300 border border-teal-500/30 shadow-sm shadow-teal-950/40' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }}" 
                    title="Yarn / Material Balance"
                >
                    <svg class="w-5 h-5 shrink-0 transition-colors {{ request()->routeIs('material.balance', 'master.yarns.*') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Saldo & Master Benang</span>
                </a>

                <!-- Yarn Receipt -->
                <a 
                    href="{{ route('material.batches.index') }}" 
                    class="group flex items-center px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('material.batches.*') ? 'bg-gradient-to-r from-teal-500/20 to-teal-500/5 text-teal-300 border border-teal-500/30 shadow-sm shadow-teal-950/40' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }}" 
                    title="Yarn Receipt & Batches"
                >
                    <svg class="w-5 h-5 shrink-0 transition-colors {{ request()->routeIs('material.batches.*') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Penerimaan Benang (Receipt)</span>
                </a>

                <!-- Material Movement -->
                <a 
                    href="{{ route('material.movements.index') }}" 
                    class="group flex items-center px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ request()->routeIs('material.movements.*') ? 'bg-gradient-to-r from-teal-500/20 to-teal-500/5 text-teal-300 border border-teal-500/30 shadow-sm shadow-teal-950/40' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }}" 
                    title="Material Movement"
                >
                    <svg class="w-5 h-5 shrink-0 transition-colors {{ request()->routeIs('material.movements.*') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Mutasi Material (Movement)</span>
                </a>
            </div>
        </div>

        <!-- 4. MAINTENANCE -->
        <div>
            <div x-show="!sidebarCollapsed" class="px-3 mb-2 text-[10px] font-bold font-mono tracking-wider text-slate-400 uppercase">
                MAINTENANCE
            </div>
            <div x-show="sidebarCollapsed" class="h-4 border-b border-slate-800/60 mb-2"></div>
            <div class="space-y-1">
                <!-- Machine Maintenance -->
                <a href="{{ route('maintenance.index', ['tab' => 'schedule']) }}" class="group flex items-center px-3 py-2 rounded-xl text-xs font-semibold {{ request()->routeIs('maintenance.*') && request('tab', 'schedule') === 'schedule' ? 'bg-gradient-to-r from-teal-500/20 to-teal-500/5 text-teal-300 border border-teal-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }} transition-all" title="Machine Maintenance">
                    <svg class="w-5 h-5 shrink-0 text-slate-400 group-hover:text-teal-400 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Machine Maintenance</span>
                </a>

                <!-- Downtime -->
                <a href="{{ route('maintenance.index', ['tab' => 'downtime']) }}" class="group flex items-center px-3 py-2 rounded-xl text-xs font-semibold {{ request()->routeIs('maintenance.*') && request('tab') === 'downtime' ? 'bg-gradient-to-r from-amber-500/20 to-amber-500/5 text-amber-300 border border-amber-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }} transition-all" title="Downtime">
                    <svg class="w-5 h-5 shrink-0 text-slate-400 group-hover:text-amber-400 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Downtime</span>
                </a>

                <!-- Production Issues -->
                <a href="{{ route('maintenance.index', ['tab' => 'issues']) }}" class="group flex items-center px-3 py-2 rounded-xl text-xs font-semibold {{ request()->routeIs('maintenance.*') && request('tab') === 'issues' ? 'bg-gradient-to-r from-rose-500/20 to-rose-500/5 text-rose-300 border border-rose-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }} transition-all" title="Production Issues">
                    <svg class="w-5 h-5 shrink-0 text-slate-400 group-hover:text-rose-400 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Production Issues</span>
                </a>
            </div>
        </div>

        <!-- 5. MASTER DATA -->
        <div>
            <div x-show="!sidebarCollapsed" class="px-3 mb-2 text-[10px] font-bold font-mono tracking-wider text-slate-400 uppercase">
                MASTER DATA
            </div>
            <div x-show="sidebarCollapsed" class="h-4 border-b border-slate-800/60 mb-2"></div>
            <div class="space-y-1">
                <!-- Customer -->
                <a href="{{ route('master.customers.index') }}" class="group flex items-center px-3 py-1.5 rounded-xl text-xs font-semibold {{ request()->routeIs('master.customers.*') ? 'bg-teal-500/15 text-teal-300 border-l-2 border-teal-400 font-bold' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }} transition-all" title="Customer">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('master.customers.*') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Customer</span>
                </a>

                <!-- Employee -->
                <a href="{{ route('master.employees.index') }}" class="group flex items-center px-3 py-1.5 rounded-xl text-xs font-semibold {{ request()->routeIs('master.employees.*') ? 'bg-teal-500/15 text-teal-300 border-l-2 border-teal-400 font-bold' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }} transition-all" title="Employee">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('master.employees.*') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Employee</span>
                </a>

                <!-- Machine -->
                <a href="{{ route('master.machines.index') }}" class="group flex items-center px-3 py-1.5 rounded-xl text-xs font-semibold {{ request()->routeIs('master.machines.*') ? 'bg-teal-500/15 text-teal-300 border-l-2 border-teal-400 font-bold' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }} transition-all" title="Machine">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('master.machines.*') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Machine</span>
                </a>

                <!-- Shift -->
                <a href="{{ route('master.shifts.index') }}" class="group flex items-center px-3 py-1.5 rounded-xl text-xs font-semibold {{ request()->routeIs('master.shifts.*') ? 'bg-teal-500/15 text-teal-300 border-l-2 border-teal-400 font-bold' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }} transition-all" title="Shift">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('master.shifts.*') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Shift</span>
                </a>

                <!-- Grammage -->
                <a href="{{ route('master.grammages.index') }}" class="group flex items-center px-3 py-1.5 rounded-xl text-xs font-semibold {{ request()->routeIs('master.grammages.*') ? 'bg-teal-500/15 text-teal-300 border-l-2 border-teal-400 font-bold' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }} transition-all" title="Grammage">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('master.grammages.*') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Gramasi</span>
                </a>

                <!-- Yarn -->
                <a href="{{ route('master.yarns.index') }}" class="group flex items-center px-3 py-1.5 rounded-xl text-xs font-semibold {{ request()->routeIs('master.yarns.*') ? 'bg-teal-500/15 text-teal-300 border-l-2 border-teal-400 font-bold' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }} transition-all" title="Yarn">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('master.yarns.*') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 100-6 3 3 0 000 6z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Benang</span>
                </a>

                <!-- Tariff -->
                <a href="{{ route('master.tariffs.index') }}" class="group flex items-center px-3 py-1.5 rounded-xl text-xs font-semibold {{ request()->routeIs('master.tariffs.*') ? 'bg-teal-500/15 text-teal-300 border-l-2 border-teal-400 font-bold' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }} transition-all" title="Tariff">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('master.tariffs.*') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Tarif</span>
                </a>
            </div>
        </div>

        <!-- 6. SYSTEM -->
        <div>
            <div x-show="!sidebarCollapsed" class="px-3 mb-2 text-[10px] font-bold font-mono tracking-wider text-slate-400 uppercase">
                SYSTEM
            </div>
            <div x-show="sidebarCollapsed" class="h-4 border-b border-slate-800/60 mb-2"></div>
            <div class="space-y-1">
                @if(auth()->user()->hasRole('OWNER', 'ADMIN', 'SUPERADMIN'))
                <!-- Users -->
                <a href="{{ route('system.users.index') }}" class="group flex items-center px-3 py-1.5 rounded-xl text-xs font-semibold {{ request()->routeIs('system.users.*') ? 'text-teal-400 bg-slate-800 shadow-sm' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }} transition-all" title="Users">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('system.users.*') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Users</span>
                </a>

                <!-- Roles -->
                <a href="{{ route('system.roles.index') }}" class="group flex items-center px-3 py-1.5 rounded-xl text-xs font-semibold {{ request()->routeIs('system.roles.*') ? 'text-teal-400 bg-slate-800 shadow-sm' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }} transition-all" title="Roles">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('system.roles.*') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Roles</span>
                </a>
                @endif

                <!-- Audit Log -->
                <a href="{{ route('audit-logs.index') }}" class="group flex items-center px-3 py-1.5 rounded-xl text-xs font-semibold {{ request()->routeIs('audit-logs.*') ? 'text-teal-400 bg-slate-800 shadow-sm' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }} transition-all" title="Audit Log">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('audit-logs.*') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Audit Log</span>
                </a>

                @if(auth()->user()->hasRole('OWNER', 'ADMIN', 'SUPERADMIN'))
                <!-- Backup -->
                <a href="{{ route('system.backup.index') }}" class="group flex items-center px-3 py-1.5 rounded-xl text-xs font-semibold {{ request()->routeIs('system.backup.*') ? 'text-teal-400 bg-slate-800 shadow-sm' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }} transition-all" title="Backup">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('system.backup.*') ? 'text-teal-400' : 'text-slate-400 group-hover:text-teal-400' }} transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
                    </svg>
                    <span x-show="!sidebarCollapsed" class="ml-3 truncate">Backup</span>
                </a>
                @endif
            </div>
        </div>
        @endif

    </nav>

    <!-- Sidebar Bottom Collapse Toggle Button (Desktop) -->
    <div class="hidden lg:flex p-3 border-t border-slate-800/80 bg-[#070D1A]/40 justify-center">
        <button 
            @click="toggleSidebar()" 
            class="w-full flex items-center justify-center p-2 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800/60 focus:outline-none transition-colors"
            :title="sidebarCollapsed ? 'Expand Sidebar' : 'Collapse Sidebar'"
        >
            <svg 
                class="w-5 h-5 transition-transform duration-300" 
                :class="{ 'rotate-180': sidebarCollapsed }"
                fill="none" 
                viewBox="0 0 24 24" 
                stroke="currentColor" 
                stroke-width="2"
            >
                <path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
            </svg>
            <span x-show="!sidebarCollapsed" class="ml-2 text-xs font-mono text-slate-400">COLLAPSE MENU</span>
        </button>
    </div>
</aside>
