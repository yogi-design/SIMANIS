@extends('layouts.app')

@section('title', 'SIMANIS - Production Control Center')

@section('content')
<div class="space-y-8" x-data="{ showCustomRange: '{{ $filter }}' === 'custom' }">

    <!-- Top Header & Breadcrumb & Period Filter -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-4 border-b border-slate-800/80">
        <div>
            <div class="flex items-center space-x-2 text-xs font-mono text-teal-400 mb-1">
                <span>SIMANIS</span>
                <span>/</span>
                <span>Dashboard Utama Manajerial</span>
                <span>/</span>
                <span class="text-slate-300">Phase 12: Production Control Center</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight flex items-center gap-3">
                <span>Pusat Kendali Produksi Maklon</span>
                <span class="text-xs px-2.5 py-0.5 rounded-full bg-teal-500/10 border border-teal-500/30 text-teal-400 font-mono font-semibold">
                    REALTIME OPS
                </span>
            </h1>
            <p class="text-sm text-slate-400 mt-1">
                Monitoring terpusat alur maklon rajut: pesanan, realisasi roll, inspeksi QC, utilisasi mesin, pengiriman, dan keuangan makloon.
            </p>
        </div>

        <!-- Period Filter Bar (Orchid Theme) -->
        <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
            <div class="flex items-center p-1 rounded-2xl bg-[#0B1325] border border-slate-800 shadow-md">
                <!-- Today -->
                <a 
                    href="{{ route('dashboard', ['filter' => 'today']) }}" 
                    class="px-3.5 py-1.5 rounded-xl text-xs font-mono font-medium transition-all {{ $filter === 'today' ? 'bg-gradient-to-r from-violet-600 to-indigo-600 text-white shadow-md shadow-violet-900/50 border border-violet-400/40 font-bold' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' }}"
                >
                    Hari Ini
                </a>
                
                <!-- This Week -->
                <a 
                    href="{{ route('dashboard', ['filter' => 'this_week']) }}" 
                    class="px-3.5 py-1.5 rounded-xl text-xs font-mono font-medium transition-all {{ $filter === 'this_week' ? 'bg-gradient-to-r from-violet-600 to-indigo-600 text-white shadow-md shadow-violet-900/50 border border-violet-400/40 font-bold' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' }}"
                >
                    Minggu Ini
                </a>
                
                <!-- This Month -->
                <a 
                    href="{{ route('dashboard', ['filter' => 'this_month']) }}" 
                    class="px-3.5 py-1.5 rounded-xl text-xs font-mono font-medium transition-all {{ $filter === 'this_month' ? 'bg-gradient-to-r from-violet-600 to-indigo-600 text-white shadow-md shadow-violet-900/50 border border-violet-400/40 font-bold' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' }}"
                >
                    Bulan Ini
                </a>

                <!-- Custom Range Toggle -->
                <button 
                    type="button" 
                    @click="showCustomRange = !showCustomRange" 
                    title="Pilih Rentang Tanggal Kalender"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-mono font-medium transition-all flex items-center gap-1.5 {{ $filter === 'custom' ? 'bg-gradient-to-r from-violet-600 to-indigo-600 text-white shadow-md shadow-violet-900/50 border border-violet-400/40 font-bold' : 'text-violet-300 hover:text-white hover:bg-violet-950/40' }}"
                >
                    <span>Rentang Tanggal</span>
                    <svg class="w-3.5 h-3.5 text-violet-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </button>
            </div>

            <div class="px-3.5 py-1.5 rounded-2xl bg-[#0B1325] border border-violet-500/20 text-[11px] font-mono text-violet-300 flex items-center gap-2 shadow-sm">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span class="truncate">{{ $filterLabel }}</span>
            </div>
        </div>
    </div>

    <!-- Custom Date Range Form (Expandable) -->
    <div x-show="showCustomRange" x-cloak class="p-4 rounded-2xl bg-[#0B1325] border border-violet-500/30 shadow-xl space-y-3 backdrop-blur-md">
        <div class="text-[11px] font-mono font-semibold text-violet-400 uppercase tracking-wider flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-violet-400 animate-pulse"></span>
            <span>Filter: Custom Date Range (Format Indonesia DD/MM/YYYY)</span>
        </div>
        <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-end gap-3">
            <input type="hidden" name="filter" value="custom">
            
            <div class="w-44">
                <x-date-picker 
                    name="start_date" 
                    id="start_date" 
                    value="{{ $startDate }}" 
                    label="Dari Tanggal" 
                    placeholder="DD/MM/YYYY" 
                    required 
                />
            </div>

            <div class="w-44">
                <x-date-picker 
                    name="end_date" 
                    id="end_date" 
                    value="{{ $endDate }}" 
                    label="Sampai Tanggal" 
                    placeholder="DD/MM/YYYY" 
                    required 
                />
            </div>

            <button 
                type="submit" 
                class="btn btn-orchid btn-shimmer"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                </svg>
                <span>Terapkan Filter</span>
            </button>
        </form>
    </div>

    <!-- ============================================================== -->
    <!-- 12 CORE KPI METRICS (GRID 2x6 / 4x3 / RESPONSIVE)               -->
    <!-- ============================================================== -->
    <div>
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-xs font-mono font-bold uppercase tracking-wider text-slate-400 flex items-center gap-2">
                <span class="w-2 h-2 rounded bg-teal-400"></span>
                <span>12 CORE PRODUCTION CONTROL METRICS</span>
            </h2>
            <span class="text-[11px] font-mono text-slate-500">100% REALTIME DATABASE DATA</span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-3 sm:gap-4">
            
            <!-- 1. Active Orders -->
            <a href="{{ route('orders.index') }}" class="block p-4 rounded-2xl bg-[#0B1325] border border-slate-800/80 hover:border-teal-500/40 transition-all shadow-md group">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-semibold text-slate-400 group-hover:text-slate-300">Active Orders</span>
                    <div class="w-7 h-7 rounded-lg bg-teal-500/10 text-teal-400 flex items-center justify-center border border-teal-500/20">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                    </div>
                </div>
                <div class="text-2xl font-black font-mono text-white">
                    {{ $metrics['active_orders'] }}
                </div>
                <div class="text-[11px] text-slate-400 mt-1 font-mono flex items-center justify-between">
                    <span>Pesanan Aktif</span>
                    <span class="{{ $metrics['active_orders'] > 0 ? 'text-teal-400 font-semibold' : 'text-slate-500' }}">
                        {{ $metrics['active_orders'] > 0 ? $metrics['active_orders'] . ' Berjalan' : 'No Data' }}
                    </span>
                </div>
            </a>

            <!-- 2. Production Today -->
            <a href="{{ route('production-rolls.index') }}" class="block p-4 rounded-2xl bg-[#0B1325] border border-slate-800/80 hover:border-cyan-500/40 transition-all shadow-md group">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-semibold text-slate-400 group-hover:text-slate-300">Production Today</span>
                    <div class="w-7 h-7 rounded-lg bg-cyan-500/10 text-cyan-400 flex items-center justify-center border border-cyan-500/20">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2" />
                        </svg>
                    </div>
                </div>
                <div class="text-2xl font-black font-mono text-cyan-400">
                    {{ number_format($metrics['production_today_kg'], 1) }} <span class="text-xs text-slate-400">Kg</span>
                </div>
                <div class="text-[11px] text-slate-400 mt-1 font-mono flex items-center justify-between">
                    <span>Hasil Roll</span>
                    <span class="text-slate-300">{{ $metrics['production_today_rolls'] > 0 ? $metrics['production_today_rolls'] . ' Roll' : 'No Data' }}</span>
                </div>
            </a>

            <!-- 3. Production This Month -->
            <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-800/80 hover:border-blue-500/40 transition-all shadow-md group">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-semibold text-slate-400 group-hover:text-slate-300">Production This Month</span>
                    <div class="w-7 h-7 rounded-lg bg-blue-500/10 text-blue-400 flex items-center justify-center border border-blue-500/20">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                </div>
                <div class="text-2xl font-black font-mono text-blue-400">
                    {{ number_format($metrics['production_this_month_kg'], 1) }} <span class="text-xs text-slate-400">Kg</span>
                </div>
                <div class="text-[11px] text-slate-400 mt-1 font-mono flex items-center justify-between">
                    <span>Total Bulan Ini</span>
                    <span class="text-slate-300">{{ $metrics['production_this_month_rolls'] > 0 ? $metrics['production_this_month_rolls'] . ' Roll' : 'No Data' }}</span>
                </div>
            </div>

            <!-- 4. Total Target -->
            <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-800/80 hover:border-violet-500/40 transition-all shadow-md group">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-semibold text-slate-400 group-hover:text-slate-300">Total Target</span>
                    <div class="w-7 h-7 rounded-lg bg-violet-500/10 text-violet-400 flex items-center justify-center border border-violet-500/20">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                    </div>
                </div>
                <div class="text-2xl font-black font-mono text-violet-400">
                    {{ number_format($metrics['total_target_kg'], 1) }} <span class="text-xs text-slate-400">Kg</span>
                </div>
                <div class="text-[11px] text-slate-400 mt-1 font-mono flex items-center justify-between">
                    <span>Pesanan Masuk</span>
                    <span class="text-slate-300">Target SPK</span>
                </div>
            </div>

            <!-- 5. Target Achievement -->
            <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-800/80 hover:border-emerald-500/40 transition-all shadow-md group">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-semibold text-slate-400 group-hover:text-slate-300">Target Achievement</span>
                    <div class="w-7 h-7 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center border border-emerald-500/20">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                        </svg>
                    </div>
                </div>
                <div class="text-2xl font-black font-mono text-emerald-400">
                    {{ $metrics['target_achievement_percent'] }}%
                </div>
                <div class="text-[11px] text-slate-400 mt-1 font-mono flex items-center justify-between">
                    <span>Pencapaian</span>
                    <span class="{{ $metrics['target_achievement_percent'] >= 100 ? 'text-emerald-400 font-bold' : 'text-slate-300' }}">
                        {{ $metrics['target_achievement_percent'] > 0 ? 'On Track' : 'No Data' }}
                    </span>
                </div>
            </div>

            <!-- 6. Remaining Target -->
            <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-800/80 hover:border-amber-500/40 transition-all shadow-md group">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-semibold text-slate-400 group-hover:text-slate-300">Remaining Target</span>
                    <div class="w-7 h-7 rounded-lg bg-amber-500/10 text-amber-400 flex items-center justify-center border border-amber-500/20">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
                <div class="text-2xl font-black font-mono text-amber-400">
                    {{ number_format($metrics['remaining_target_kg'], 1) }} <span class="text-xs text-slate-400">Kg</span>
                </div>
                <div class="text-[11px] text-slate-400 mt-1 font-mono flex items-center justify-between">
                    <span>Sisa Pesanan</span>
                    <span class="text-slate-300">Belum Dirajut</span>
                </div>
            </div>

            <!-- 7. Running Machines -->
            <a href="{{ route('monitor.machines') }}" class="block p-4 rounded-2xl bg-[#0B1325] border border-slate-800/80 hover:border-emerald-500/40 transition-all shadow-md group">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-semibold text-slate-400 group-hover:text-slate-300">Running Machines</span>
                    <div class="w-7 h-7 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center border border-emerald-500/20">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                        </svg>
                    </div>
                </div>
                <div class="text-2xl font-black font-mono text-emerald-400 flex items-baseline gap-1">
                    <span>{{ $metrics['running_machines'] }}</span>
                    <span class="text-xs text-slate-500 font-normal">/ {{ $metrics['total_machines'] }} unit</span>
                </div>
                <div class="text-[11px] text-slate-400 mt-1 font-mono flex items-center justify-between">
                    <span>Mesin Operasi</span>
                    <span class="text-emerald-400 font-semibold">{{ $metrics['running_machines'] }} Aktif</span>
                </div>
            </a>

            <!-- 8. Machines Down -->
            <a href="{{ route('maintenance.index', ['tab' => 'downtime']) }}" class="block p-4 rounded-2xl bg-[#0B1325] border border-slate-800/80 hover:border-rose-500/40 transition-all shadow-md group">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-semibold text-slate-400 group-hover:text-slate-300">Machines Down</span>
                    <div class="w-7 h-7 rounded-lg bg-rose-500/10 text-rose-400 flex items-center justify-center border border-rose-500/20">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                </div>
                <div class="text-2xl font-black font-mono {{ $metrics['machines_down'] > 0 ? 'text-rose-400 animate-pulse' : 'text-slate-300' }}">
                    {{ $metrics['machines_down'] }} <span class="text-xs text-slate-500">unit</span>
                </div>
                <div class="text-[11px] text-slate-400 mt-1 font-mono flex items-center justify-between">
                    <span>Breakdown</span>
                    <span class="{{ $metrics['machines_down'] > 0 ? 'text-rose-400 font-bold' : 'text-slate-500' }}">
                        {{ $metrics['machines_down'] > 0 ? 'Perlu Servis' : 'Semua Siap' }}
                    </span>
                </div>
            </a>

            <!-- 9. Pending QC -->
            <a href="{{ route('quality-controls.index') }}" class="block p-4 rounded-2xl bg-[#0B1325] border border-slate-800/80 hover:border-amber-500/40 transition-all shadow-md group">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-semibold text-slate-400 group-hover:text-slate-300">Pending QC</span>
                    <div class="w-7 h-7 rounded-lg bg-amber-500/10 text-amber-400 flex items-center justify-center border border-amber-500/20">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
                <div class="text-2xl font-black font-mono text-amber-400">
                    {{ $metrics['pending_qc'] }} <span class="text-xs text-slate-400">Roll</span>
                </div>
                <div class="text-[11px] text-slate-400 mt-1 font-mono flex items-center justify-between">
                    <span>Menunggu Uji</span>
                    <span class="text-slate-300">{{ number_format($metrics['pending_qc_kg'], 1) }} Kg</span>
                </div>
            </a>

            <!-- 10. Ready to Ship -->
            <a href="{{ route('deliveries.index') }}" class="block p-4 rounded-2xl bg-[#0B1325] border border-slate-800/80 hover:border-teal-500/40 transition-all shadow-md group">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-semibold text-slate-400 group-hover:text-slate-300">Ready to Ship</span>
                    <div class="w-7 h-7 rounded-lg bg-teal-500/10 text-teal-400 flex items-center justify-center border border-teal-500/20">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                        </svg>
                    </div>
                </div>
                <div class="text-2xl font-black font-mono text-teal-400">
                    {{ $metrics['ready_to_ship'] }} <span class="text-xs text-slate-400">Roll</span>
                </div>
                <div class="text-[11px] text-slate-400 mt-1 font-mono flex items-center justify-between">
                    <span>QC Pass</span>
                    <span class="text-slate-300">{{ number_format($metrics['ready_to_ship_kg'], 1) }} Kg</span>
                </div>
            </a>

            <!-- 11. Material Balance -->
            <a href="{{ route('material.balance') }}" class="block p-4 rounded-2xl bg-[#0B1325] border border-slate-800/80 hover:border-sky-500/40 transition-all shadow-md group">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-semibold text-slate-400 group-hover:text-slate-300">Material Balance</span>
                    <div class="w-7 h-7 rounded-lg bg-sky-500/10 text-sky-400 flex items-center justify-center border border-sky-500/20">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>
                </div>
                <div class="text-2xl font-black font-mono text-sky-400">
                    {{ number_format($metrics['material_balance_kg'], 1) }} <span class="text-xs text-slate-400">Kg</span>
                </div>
                <div class="text-[11px] text-slate-400 mt-1 font-mono flex items-center justify-between">
                    <span>Stok Benang</span>
                    <span class="text-slate-300">Tersedia</span>
                </div>
            </div>

            <!-- 12. Contract Bon This Month -->
            <a href="{{ route('contract-bons.index') }}" class="block p-4 rounded-2xl bg-[#0B1325] border border-slate-800/80 hover:border-indigo-500/40 transition-all shadow-md group">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-semibold text-slate-400 group-hover:text-slate-300">Contract Bon This Month</span>
                    <div class="w-7 h-7 rounded-lg bg-indigo-500/10 text-indigo-400 flex items-center justify-center border border-indigo-500/20">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
                <div class="text-xl font-black font-mono text-indigo-400 truncate" title="Rp {{ number_format($metrics['contract_bon_month_amount'], 0, ',', '.') }}">
                    Rp {{ number_format($metrics['contract_bon_month_amount'], 0, ',', '.') }}
                </div>
                <div class="text-[11px] text-slate-400 mt-1 font-mono flex items-center justify-between">
                    <span>Tagihan Maklon</span>
                    <span class="text-slate-300">{{ number_format($metrics['contract_bon_month_weight'], 1) }} Kg</span>
                </div>
            </a>

        </div>
    </div>

    <!-- ============================================================== -->
    <!-- SECTION 2: PRODUCTION MONITORING (CUMULATIVE TARGET VS ACTUAL) -->
    <!-- ============================================================== -->
    <div class="p-6 rounded-2xl bg-gradient-to-r from-slate-900 via-[#0B1325] to-slate-900 border border-slate-800 shadow-xl space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-800/80 pb-3">
            <div>
                <h3 class="text-sm font-bold font-mono uppercase tracking-wider text-teal-400 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-teal-400 animate-ping"></span>
                    <span>PRODUCTION MONITORING</span>
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">
                    Perbandingan target kuantiti terhadap realisasi rajut seluruh order di lantai produksi.
                </p>
            </div>
            <div class="flex items-center gap-4 text-xs font-mono">
                <span class="text-slate-400">Pencapaian Total: <strong class="text-white text-sm">{{ $metrics['target_achievement_percent'] }}%</strong></span>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-1">
            <div class="p-3.5 rounded-xl bg-slate-950/60 border border-slate-800">
                <span class="text-[11px] font-mono text-slate-400 uppercase">Target Pesanan</span>
                <div class="text-xl font-bold font-mono text-white mt-1">
                    {{ number_format($monitoring['target_kg'], 1) }} <span class="text-xs text-slate-500">Kg</span>
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-950/60 border border-slate-800">
                <span class="text-[11px] font-mono text-slate-400 uppercase">Actual Produksi</span>
                <div class="text-xl font-bold font-mono text-teal-400 mt-1">
                    {{ number_format($monitoring['actual_kg'], 1) }} <span class="text-xs text-slate-500">Kg</span>
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-950/60 border border-slate-800">
                <span class="text-[11px] font-mono text-slate-400 uppercase">Remaining (Sisa)</span>
                <div class="text-xl font-bold font-mono text-amber-400 mt-1">
                    {{ number_format($monitoring['remaining_kg'], 1) }} <span class="text-xs text-slate-500">Kg</span>
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-950/60 border border-slate-800">
                <span class="text-[11px] font-mono text-slate-400 uppercase">Progress %</span>
                <div class="text-xl font-bold font-mono text-emerald-400 mt-1">
                    {{ $monitoring['progress_percent'] }}%
                </div>
            </div>
        </div>

        <!-- Progress Bar -->
        <div class="space-y-1.5 pt-1">
            <div class="w-full bg-slate-950 rounded-full h-3 p-0.5 border border-slate-800 overflow-hidden">
                <div 
                    class="bg-gradient-to-r from-teal-500 via-cyan-400 to-emerald-400 h-full rounded-full transition-all duration-500" 
                    style="width: {{ min(100, $monitoring['progress_percent']) }}%"
                ></div>
            </div>
            <div class="flex justify-between text-[10px] font-mono text-slate-500">
                <span>0 Kg</span>
                <span>{{ number_format($monitoring['actual_kg'], 1) }} Kg Selesai</span>
                <span>{{ number_format($monitoring['target_kg'], 1) }} Kg Target</span>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- SECTION 3: 2-COLUMN GRID (CUSTOMER & SHIFT PRODUCTION)          -->
    <!-- ============================================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- A. PRODUCTION BY CUSTOMER -->
        <div class="p-5 rounded-2xl bg-[#0B1325] border border-slate-800 shadow-lg space-y-4">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div class="flex items-center gap-2">
                    <span class="p-1.5 rounded-lg bg-teal-500/10 text-teal-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-white font-mono uppercase tracking-wider">PRODUCTION BY CUSTOMER</h3>
                        <p class="text-[11px] text-slate-400">Distribusi hasil kain rajut per pelanggan ({{ $filterLabel }})</p>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-800 text-[11px] font-mono text-slate-400 uppercase">
                            <th class="py-2.5 px-3">Customer</th>
                            <th class="py-2.5 px-3 text-center">Orders</th>
                            <th class="py-2.5 px-3 text-right">Output (Kg)</th>
                            <th class="py-2.5 px-3 text-right">Rolls</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60 font-mono">
                        @forelse($productionByCustomer as $cust)
                            <tr class="hover:bg-slate-800/30 transition-colors">
                                <td class="py-2.5 px-3">
                                    <div class="font-bold text-white">{{ $cust->customer_name }}</div>
                                    <div class="text-[10px] text-slate-500">{{ $cust->customer_code }}</div>
                                </td>
                                <td class="py-2.5 px-3 text-center text-slate-300">
                                    {{ $cust->orders_count }}
                                </td>
                                <td class="py-2.5 px-3 text-right font-bold text-teal-400">
                                    {{ number_format($cust->total_kg, 1) }}
                                </td>
                                <td class="py-2.5 px-3 text-right text-slate-300">
                                    {{ $cust->rolls_count }} roll
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-slate-500 font-mono">
                                    No Data / Belum ada produksi untuk customer pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- B. PRODUCTION BY SHIFT -->
        <div class="p-5 rounded-2xl bg-[#0B1325] border border-slate-800 shadow-lg space-y-4">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div class="flex items-center gap-2">
                    <span class="p-1.5 rounded-lg bg-cyan-500/10 text-cyan-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-white font-mono uppercase tracking-wider">PRODUCTION BY SHIFT</h3>
                        <p class="text-[11px] text-slate-400">Komparasi produktivitas antar shift kerja ({{ $filterLabel }})</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                @forelse($productionByShift as $shift)
                    <div class="p-4 rounded-xl bg-slate-900/80 border border-slate-800 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-1 rounded text-xs font-mono font-bold bg-cyan-500/15 text-cyan-300 border border-cyan-500/30">
                                {{ $shift->shift_code }}
                            </span>
                            <span class="text-xs text-slate-400 font-semibold">{{ $shift->shift_name }}</span>
                        </div>

                        <div>
                            <div class="text-2xl font-bold font-mono text-white">
                                {{ number_format($shift->total_kg, 1) }} <span class="text-xs text-slate-400">Kg</span>
                            </div>
                            <div class="text-[11px] text-slate-400 font-mono mt-0.5">
                                Total Produksi: <strong>{{ $shift->rolls_count }} Roll</strong>
                            </div>
                        </div>

                        <!-- Relative share bar -->
                        @php
                            $allShiftKg = $productionByShift->sum('total_kg');
                            $shiftPercent = $allShiftKg > 0 ? round(($shift->total_kg / $allShiftKg) * 100, 1) : 0;
                        @endphp
                        <div class="space-y-1">
                            <div class="w-full bg-slate-950 rounded-full h-2 overflow-hidden border border-slate-800">
                                <div class="bg-cyan-400 h-full rounded-full" style="width: {{ $shiftPercent }}%"></div>
                            </div>
                            <div class="flex justify-between text-[10px] font-mono text-slate-500">
                                <span>Kontribusi</span>
                                <span class="text-cyan-400">{{ $shiftPercent }}%</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-2 py-8 text-center text-slate-500 font-mono">
                        No Data / Belum ada data shift
                    </div>
                @endforelse
            </div>
        </div>

    </div>

    <!-- ============================================================== -->
    <!-- SECTION 4: PRODUCTION BY MACHINE                                -->
    <!-- ============================================================== -->
    <div class="p-5 rounded-2xl bg-[#0B1325] border border-slate-800 shadow-lg space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-800 pb-3">
            <div class="flex items-center gap-2">
                <span class="p-1.5 rounded-lg bg-teal-500/10 text-teal-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2" />
                    </svg>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-white font-mono uppercase tracking-wider">PRODUCTION BY MACHINE</h3>
                    <p class="text-[11px] text-slate-400">Output volume rajut dan kapasitas per unit mesin ({{ $filterLabel }})</p>
                </div>
            </div>
            <span class="text-xs font-mono text-slate-400">8 Mesin Rajut Terpasang</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-800 text-[11px] font-mono text-slate-400 uppercase">
                        <th class="py-2.5 px-3">Kode Mesin</th>
                        <th class="py-2.5 px-3">Nama Mesin & Merk</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 text-right">Kapasitas Harian</th>
                        <th class="py-2.5 px-3 text-right">Output Periode</th>
                        <th class="py-2.5 px-3 text-right">Rolls</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-mono">
                    @forelse($productionByMachine as $pm)
                        <tr class="hover:bg-slate-800/30 transition-colors">
                            <td class="py-2.5 px-3 font-bold text-teal-300">
                                {{ $pm->machine_code }}
                            </td>
                            <td class="py-2.5 px-3">
                                <span class="text-white">{{ $pm->machine_name }}</span>
                                <span class="text-slate-500 text-[10px]">({{ $pm->brand ?? '-' }})</span>
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                @if($pm->status === 'RUNNING' || $pm->status === 'ACTIVE')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">RUNNING</span>
                                @elseif($pm->status === 'MAINTENANCE')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">MAINTENANCE</span>
                                @elseif($pm->status === 'DOWN')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-500/20 text-rose-300 border border-rose-500/30">DOWN</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-500/20 text-slate-400 border border-slate-500/30">{{ $pm->status }}</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-right text-slate-300">
                                {{ number_format($pm->capacity_kg_day, 1) }} Kg/hari
                            </td>
                            <td class="py-2.5 px-3 text-right font-bold {{ $pm->total_kg > 0 ? 'text-teal-400' : 'text-slate-500' }}">
                                {{ number_format($pm->total_kg, 1) }} Kg
                            </td>
                            <td class="py-2.5 px-3 text-right text-slate-300">
                                {{ $pm->rolls_count }} roll
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-slate-500 font-mono">
                                No Data
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- SECTION 5: ORDER PROGRESS                                       -->
    <!-- ============================================================== -->
    <div class="p-5 rounded-2xl bg-[#0B1325] border border-slate-800 shadow-lg space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-800 pb-3">
            <div class="flex items-center gap-2">
                <span class="p-1.5 rounded-lg bg-indigo-500/10 text-indigo-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-white font-mono uppercase tracking-wider">ORDER PROGRESS</h3>
                    <p class="text-[11px] text-slate-400">Progres pemenuhan pesanan pelanggan aktif</p>
                </div>
            </div>
            <a href="{{ route('orders.index') }}" class="text-xs font-mono text-teal-400 hover:text-teal-300 flex items-center gap-1">
                <span>Lihat Semua Pesanan &rarr;</span>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-800 text-[11px] font-mono text-slate-400 uppercase">
                        <th class="py-2.5 px-3">Order #</th>
                        <th class="py-2.5 px-3">Customer</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 text-right">Target (Kg)</th>
                        <th class="py-2.5 px-3 text-right">Actual (Kg)</th>
                        <th class="py-2.5 px-3 text-right">Sisa (Kg)</th>
                        <th class="py-2.5 px-3 w-40 text-center">Progres %</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-mono">
                    @forelse($orderProgress as $ord)
                        <tr class="hover:bg-slate-800/30 transition-colors">
                            <td class="py-2.5 px-3 font-bold text-teal-300">
                                <a href="{{ route('orders.show', $ord->id) }}" class="hover:underline">
                                    {{ $ord->order_number }}
                                </a>
                            </td>
                            <td class="py-2.5 px-3 text-white">
                                {{ $ord->customer_name }}
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-slate-800 text-slate-300 border border-slate-700">
                                    {{ $ord->status }}
                                </span>
                            </td>
                            <td class="py-2.5 px-3 text-right text-slate-300">
                                {{ number_format($ord->target_kg, 1) }}
                            </td>
                            <td class="py-2.5 px-3 text-right font-bold text-teal-400">
                                {{ number_format($ord->actual_kg, 1) }}
                            </td>
                            <td class="py-2.5 px-3 text-right text-amber-400">
                                {{ number_format($ord->remaining_kg, 1) }}
                            </td>
                            <td class="py-2.5 px-3">
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 bg-slate-950 rounded-full h-2 overflow-hidden border border-slate-800">
                                        <div 
                                            class="bg-gradient-to-r from-teal-500 to-emerald-400 h-full rounded-full" 
                                            style="width: {{ $ord->progress_percent }}%"
                                        ></div>
                                    </div>
                                    <span class="text-[10px] w-10 text-right text-slate-400">{{ $ord->progress_percent }}%</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-6 text-center text-slate-500 font-mono">
                                No Data / Belum ada pesanan aktif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- SECTION 6: MACHINE STATUS (M01 - M08)                           -->
    <!-- ============================================================== -->
    <div class="p-6 rounded-2xl bg-[#0B1325] border border-slate-800 shadow-xl space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-800/80 pb-3">
            <div>
                <h3 class="text-sm font-bold font-mono uppercase tracking-wider text-teal-400 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>MACHINE STATUS (M01 - M08)</span>
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">
                    Monitoring operasional dan produksi hari ini untuk seluruh mesin rajut M01 sampai M08.
                </p>
            </div>
            <a href="{{ route('maintenance.index') }}" class="text-xs font-mono text-teal-400 hover:text-teal-300">
                Machine Maintenance Hub &rarr;
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-8 gap-3 pt-1">
            @foreach($machines as $m)
                @php
                    $isDown = ($m->status === 'DOWN') || ($m->active_downtimes > 0);
                    $isMaint = ($m->status === 'MAINTENANCE');
                    $isRunning = ($m->status === 'RUNNING' || $m->status === 'ACTIVE') && !$isDown;
                @endphp
                <div class="p-3.5 rounded-xl bg-slate-950/70 border {{ $isDown ? 'border-rose-500/50 bg-rose-950/20' : ($isMaint ? 'border-amber-500/50 bg-amber-950/20' : 'border-slate-800 hover:border-teal-500/40') }} flex flex-col justify-between transition-all group">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-mono font-extrabold text-sm text-white group-hover:text-teal-400 transition-colors">
                                {{ $m->machine_code }}
                            </span>
                            <span class="w-2 h-2 rounded-full {{ $isDown ? 'bg-rose-500 animate-ping' : ($isMaint ? 'bg-amber-400' : 'bg-emerald-400') }}"></span>
                        </div>
                        <div class="text-[11px] text-slate-400 font-semibold truncate">{{ $m->machine_name }}</div>
                        <div class="text-[10px] text-slate-500 truncate">{{ $m->brand ?? 'Circular' }}</div>
                    </div>

                    <div class="mt-3 pt-2.5 border-t border-slate-900/80 space-y-1">
                        <div class="flex items-center justify-between text-[10px] font-mono">
                            <span class="text-slate-500">Output Hari Ini</span>
                            <span class="font-bold {{ $m->today_kg > 0 ? 'text-teal-400' : 'text-slate-400' }}">
                                {{ $m->today_kg > 0 ? number_format($m->today_kg, 1) . 'k' : '0' }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-[10px] font-mono">
                            <span class="text-slate-500">Rolls</span>
                            <span class="text-slate-300">{{ $m->today_rolls > 0 ? $m->today_rolls . ' roll' : '0' }}</span>
                        </div>
                        <div class="pt-1">
                            @if($isDown)
                                <span class="block text-center px-1.5 py-0.5 rounded text-[9px] font-bold font-mono bg-rose-500/20 text-rose-300 border border-rose-500/30 uppercase">
                                    DOWN
                                </span>
                            @elseif($isMaint)
                                <span class="block text-center px-1.5 py-0.5 rounded text-[9px] font-bold font-mono bg-amber-500/20 text-amber-300 border border-amber-500/30 uppercase">
                                    MAINT
                                </span>
                            @else
                                <span class="block text-center px-1.5 py-0.5 rounded text-[9px] font-bold font-mono bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 uppercase">
                                    RUNNING
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- SECTION 7: 3-COLUMN SUMMARY (QC, DELIVERY, CONTRACT BON)        -->
    <!-- ============================================================== -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

        <!-- 1. QC STATUS -->
        <div class="p-5 rounded-2xl bg-[#0B1325] border border-slate-800 shadow-lg space-y-4">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div class="flex items-center gap-2">
                    <span class="p-1.5 rounded-lg bg-teal-500/10 text-teal-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-white font-mono uppercase tracking-wider">QC STATUS</h3>
                        <p class="text-[11px] text-slate-400">Evaluasi mutu kain ({{ $filterLabel }})</p>
                    </div>
                </div>
                <div class="text-right">
                    <div class="text-xs font-mono font-bold text-teal-400">{{ $qcPassRate }}% Pass</div>
                    <div class="text-[10px] font-mono text-slate-500">{{ $totalQcInspections }} Inspeksi</div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2.5 font-mono text-xs">
                <!-- PASS -->
                <div class="p-2.5 rounded-xl bg-slate-900/80 border border-emerald-500/30">
                    <div class="text-[10px] text-emerald-400 uppercase font-semibold">PASS (Lolos)</div>
                    <div class="text-lg font-bold text-white mt-0.5">
                        {{ $qcBreakdown->get('PASS')?->total_inspections ?? ($qcBreakdown->get('PASSED')?->total_inspections ?? 0) }}
                    </div>
                    <div class="text-[10px] text-slate-400">
                        {{ number_format(($qcBreakdown->get('PASS')?->total_kg ?? ($qcBreakdown->get('PASSED')?->total_kg ?? 0)), 1) }} Kg
                    </div>
                </div>

                <!-- HOLD -->
                <div class="p-2.5 rounded-xl bg-slate-900/80 border border-amber-500/30">
                    <div class="text-[10px] text-amber-400 uppercase font-semibold">HOLD (Tahan)</div>
                    <div class="text-lg font-bold text-white mt-0.5">
                        {{ $qcBreakdown->get('HOLD')?->total_inspections ?? 0 }}
                    </div>
                    <div class="text-[10px] text-slate-400">
                        {{ number_format(($qcBreakdown->get('HOLD')?->total_kg ?? 0), 1) }} Kg
                    </div>
                </div>

                <!-- REWORK -->
                <div class="p-2.5 rounded-xl bg-slate-900/80 border border-sky-500/30">
                    <div class="text-[10px] text-sky-400 uppercase font-semibold">REWORK (Perbaiki)</div>
                    <div class="text-lg font-bold text-white mt-0.5">
                        {{ $qcBreakdown->get('REWORK')?->total_inspections ?? 0 }}
                    </div>
                    <div class="text-[10px] text-slate-400">
                        {{ number_format(($qcBreakdown->get('REWORK')?->total_kg ?? 0), 1) }} Kg
                    </div>
                </div>

                <!-- REJECT -->
                <div class="p-2.5 rounded-xl bg-slate-900/80 border border-rose-500/30">
                    <div class="text-[10px] text-rose-400 uppercase font-semibold">REJECT (Tolak)</div>
                    <div class="text-lg font-bold text-white mt-0.5">
                        {{ $qcBreakdown->get('REJECT')?->total_inspections ?? ($qcBreakdown->get('REJECTED')?->total_inspections ?? 0) }}
                    </div>
                    <div class="text-[10px] text-slate-400">
                        {{ number_format(($qcBreakdown->get('REJECT')?->total_kg ?? ($qcBreakdown->get('REJECTED')?->total_kg ?? 0)), 1) }} Kg
                    </div>
                </div>
            </div>

            <div class="pt-1">
                <a href="{{ route('quality-controls.index') }}" class="text-[11px] font-mono text-teal-400 hover:text-teal-300 flex items-center justify-between">
                    <span>Lihat Semua Log QC</span>
                    <span>&rarr;</span>
                </a>
            </div>
        </div>

        <!-- 2. DELIVERY STATUS -->
        <div class="p-5 rounded-2xl bg-[#0B1325] border border-slate-800 shadow-lg space-y-4">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div class="flex items-center gap-2">
                    <span class="p-1.5 rounded-lg bg-teal-500/10 text-teal-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 4H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-2m-4-1v8m0 0l3-3m-3 3L9 8m-5 5h2.586a1 1 0 01.707.293l2.414 2.414a1 1 0 00.707.293h3.172a1 1 0 00.707-.293l2.414-2.414a1 1 0 01.707-.293H20" />
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-white font-mono uppercase tracking-wider">DELIVERY STATUS</h3>
                        <p class="text-[11px] text-slate-400">Status surat jalan pengiriman ({{ $filterLabel }})</p>
                    </div>
                </div>
                <div class="text-right">
                    <div class="text-xs font-mono font-bold text-teal-400">{{ $deliveryTotals['count'] }} Surat Jalan</div>
                    <div class="text-[10px] font-mono text-slate-500">{{ number_format($deliveryTotals['weight_kg'], 1) }} Kg</div>
                </div>
            </div>

            <div class="space-y-2 font-mono text-xs">
                <!-- DELIVERED -->
                <div class="p-2.5 rounded-xl bg-slate-900/80 border border-slate-800 flex items-center justify-between">
                    <div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 uppercase">DELIVERED</span>
                        <div class="text-[10px] text-slate-400 mt-1">Sudah sampai di customer</div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-bold text-white">{{ $deliveryBreakdown->get('DELIVERED')?->deliveries_count ?? 0 }} SJ</div>
                        <div class="text-[10px] text-slate-400">{{ number_format($deliveryBreakdown->get('DELIVERED')?->total_kg ?? 0, 1) }} Kg</div>
                    </div>
                </div>

                <!-- READY -->
                <div class="p-2.5 rounded-xl bg-slate-900/80 border border-slate-800 flex items-center justify-between">
                    <div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-teal-500/20 text-teal-300 border border-teal-500/30 uppercase">READY</span>
                        <div class="text-[10px] text-slate-400 mt-1">Siap dikirim / proses muat</div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-bold text-white">{{ $deliveryBreakdown->get('READY')?->deliveries_count ?? 0 }} SJ</div>
                        <div class="text-[10px] text-slate-400">{{ number_format($deliveryBreakdown->get('READY')?->total_kg ?? 0, 1) }} Kg</div>
                    </div>
                </div>

                <!-- DRAFT -->
                <div class="p-2.5 rounded-xl bg-slate-900/80 border border-slate-800 flex items-center justify-between">
                    <div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-500/20 text-slate-300 border border-slate-500/30 uppercase">DRAFT</span>
                        <div class="text-[10px] text-slate-400 mt-1">Konsep surat jalan</div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-bold text-white">{{ $deliveryBreakdown->get('DRAFT')?->deliveries_count ?? 0 }} SJ</div>
                        <div class="text-[10px] text-slate-400">{{ number_format($deliveryBreakdown->get('DRAFT')?->total_kg ?? 0, 1) }} Kg</div>
                    </div>
                </div>
            </div>

            <div class="pt-1">
                <a href="{{ route('deliveries.index') }}" class="text-[11px] font-mono text-teal-400 hover:text-teal-300 flex items-center justify-between">
                    <span>Lihat Semua Surat Jalan</span>
                    <span>&rarr;</span>
                </a>
            </div>
        </div>

        <!-- 3. CONTRACT BON SUMMARY -->
        <div class="p-5 rounded-2xl bg-[#0B1325] border border-slate-800 shadow-lg space-y-4">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div class="flex items-center gap-2">
                    <span class="p-1.5 rounded-lg bg-indigo-500/10 text-indigo-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-white font-mono uppercase tracking-wider">CONTRACT BON SUMMARY</h3>
                        <p class="text-[11px] text-slate-400">Rekapitulasi tagihan maklon ({{ $filterLabel }})</p>
                    </div>
                </div>
                <div class="text-right">
                    <div class="text-xs font-mono font-bold text-indigo-400">{{ $contractBonPeriodTotals['count'] }} Bon</div>
                    <div class="text-[10px] font-mono text-slate-500">{{ number_format($contractBonPeriodTotals['total_kg'], 1) }} Kg</div>
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-900/90 border border-slate-800 space-y-1">
                <span class="text-[10px] font-mono text-slate-500 uppercase">Total Nilai Tagihan Periode Ini</span>
                <div class="text-xl font-bold font-mono text-indigo-400">
                    Rp {{ number_format($contractBonPeriodTotals['total_amount'], 0, ',', '.') }}
                </div>
            </div>

            <div class="space-y-2 font-mono text-xs">
                <!-- APPROVED -->
                <div class="p-2.5 rounded-xl bg-slate-900/80 border border-slate-800 flex items-center justify-between">
                    <div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 uppercase">APPROVED</span>
                        <div class="text-[10px] text-slate-400 mt-0.5">Disetujui untuk penagihan</div>
                    </div>
                    <div class="text-right">
                        <div class="text-xs font-bold text-white">{{ $contractBonSummary->get('APPROVED')?->bons_count ?? 0 }} Bon</div>
                        <div class="text-[10px] text-indigo-300">Rp {{ number_format($contractBonSummary->get('APPROVED')?->total_amount ?? 0, 0, ',', '.') }}</div>
                    </div>
                </div>

                <!-- REVIEW / DRAFT -->
                <div class="p-2.5 rounded-xl bg-slate-900/80 border border-slate-800 flex items-center justify-between">
                    <div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30 uppercase">DRAFT / REVIEW</span>
                        <div class="text-[10px] text-slate-400 mt-0.5">Dalam penyusunan / review</div>
                    </div>
                    <div class="text-right">
                        <div class="text-xs font-bold text-white">
                            {{ ($contractBonSummary->get('DRAFT')?->bons_count ?? 0) + ($contractBonSummary->get('REVIEW')?->bons_count ?? 0) }} Bon
                        </div>
                        <div class="text-[10px] text-slate-400">
                            Rp {{ number_format((($contractBonSummary->get('DRAFT')?->total_amount ?? 0) + ($contractBonSummary->get('REVIEW')?->total_amount ?? 0)), 0, ',', '.') }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-1">
                <a href="{{ route('contract-bons.index') }}" class="text-[11px] font-mono text-teal-400 hover:text-teal-300 flex items-center justify-between">
                    <span>Kelola Kontrabon & Penagihan</span>
                    <span>&rarr;</span>
                </a>
            </div>
        </div>

    </div>

</div>
@endsection
