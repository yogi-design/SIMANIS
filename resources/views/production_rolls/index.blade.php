@extends('layouts.app')

@section('title', 'Daftar Roll Produksi (Production Rolls) - SIMANIS')

@section('content')
<div class="space-y-6">

    <!-- Header & Quick Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold font-mono tracking-wider bg-teal-500/10 text-teal-400 border border-teal-500/20 uppercase">
                    PHASE 7 : PRODUCTION ROLL
                </span>
                <span class="text-xs text-slate-500 font-mono">SIMANIS CONTROL</span>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight mt-1 flex items-center gap-2">
                <svg class="w-7 h-7 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
                Daftar Hasil Roll Produksi
            </h1>
            <p class="text-sm text-slate-400 mt-0.5">
                Audit log dan rekapitulasi penimbangan roll kain rajut dari lantai produksi.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a 
                href="{{ route('production-rolls.create') }}" 
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-teal-500 to-emerald-600 hover:from-teal-400 hover:to-emerald-500 text-slate-950 font-bold text-xs uppercase tracking-wider shadow-lg shadow-teal-950/50 transition-all duration-150 transform hover:-translate-y-0.5 active:translate-y-0"
            >
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                + Input Roll Baru (Timbangan)
            </a>
        </div>
    </div>

    <!-- Summary Metrics Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Roll Hari Ini -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block">Roll Hari Ini</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold font-mono text-emerald-400">{{ number_format($stats['today_rolls']) }}</span>
                <span class="text-xs text-slate-400">Roll Timbang</span>
            </div>
            <div class="text-[11px] text-slate-500 mt-1">Output riil hari ini</div>
        </div>

        <!-- Berat Hari Ini (KG) -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block">Total Berat Hari Ini</span>
            <div class="mt-2 flex items-baseline gap-1.5 font-mono">
                <span class="text-2xl font-bold text-teal-300">{{ number_format($stats['today_kg'], 1, ',', '.') }}</span>
                <span class="text-xs text-slate-400">kg</span>
            </div>
            <div class="text-[11px] text-slate-500 mt-1">Akumulasi timbangan hari ini</div>
        </div>

        <!-- Total Roll Terdaftar -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block">Total Akumulasi Roll</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold font-mono text-white">{{ number_format($stats['total_rolls']) }}</span>
                <span class="text-xs text-slate-400">Total Roll</span>
            </div>
            <div class="text-[11px] text-slate-500 mt-1">Sejak awal operasional</div>
        </div>

        <!-- Total KG Terdaftar -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block">Total Berat Produksi</span>
            <div class="mt-2 flex items-baseline gap-1.5 font-mono">
                <span class="text-2xl font-bold text-amber-300">{{ number_format($stats['total_kg'], 1, ',', '.') }}</span>
                <span class="text-xs text-slate-400">kg</span>
            </div>
            <div class="text-[11px] text-slate-500 mt-1">Total seluruh kain yang dirajut</div>
        </div>
    </div>

    <!-- Filter and Search Bar -->
    <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md">
        <form action="{{ route('production-rolls.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
            <!-- Search Text -->
            <div class="lg:col-span-4">
                <input 
                    type="text" 
                    name="search" 
                    value="{{ request('search') }}"
                    placeholder="Cari nomor roll, order, customer, mesin..."
                    class="w-full px-3.5 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs placeholder-slate-500 focus:outline-none focus:ring-1 focus:ring-teal-500"
                >
            </div>

            <!-- Date Filter -->
            <div class="lg:col-span-3">
                <x-date-picker 
                    name="date" 
                    value="{{ request('date') }}" 
                    placeholder="DD/MM/YYYY" 
                />
            </div>

            <!-- Machine Filter -->
            <div class="lg:col-span-2">
                <select name="machine_id" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:outline-none focus:ring-1 focus:ring-violet-500">
                    <option value="">Semua Mesin</option>
                    @foreach($machines as $m)
                        <option value="{{ $m->id }}" {{ request('machine_id') == $m->id ? 'selected' : '' }}>
                            {{ $m->machine_code }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Shift Filter -->
            <div class="lg:col-span-2">
                <select name="shift_id" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:outline-none focus:ring-1 focus:ring-violet-500">
                    <option value="">Semua Shift</option>
                    @foreach($shifts as $s)
                        <option value="{{ $s->id }}" {{ request('shift_id') == $s->id ? 'selected' : '' }}>
                            {{ $s->shift_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Submit Filter -->
            <div class="lg:col-span-1 flex items-center gap-1.5">
                <button 
                    type="submit" 
                    class="btn btn-orchid w-full h-[38px]"
                    title="Terapkan Filter"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293-.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                </button>
                @if(request()->anyFilled(['search', 'date', 'machine_id', 'shift_id']))
                    <a 
                        href="{{ route('production-rolls.index') }}" 
                        class="p-2 text-rose-400 hover:text-rose-300 transition-colors"
                        title="Reset Filter"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Rolls Table -->
    <div class="rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md overflow-hidden shadow-xl shadow-slate-950/20">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-800/80 bg-slate-950/40 text-[11px] font-mono uppercase tracking-wider text-slate-400">
                        <th class="py-3.5 px-4">Nomor Roll</th>
                        <th class="py-3.5 px-4">Waktu Timbang</th>
                        <th class="py-3.5 px-4">Mesin & Shift</th>
                        <th class="py-3.5 px-4">Order Maklon & Kain</th>
                        <th class="py-3.5 px-4">Operator</th>
                        <th class="py-3.5 px-4 text-right">Berat (KG)</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50 text-xs">
                    @forelse($rolls as $roll)
                        <tr class="hover:bg-slate-800/30 transition-colors">
                            <td class="py-3.5 px-4">
                                <a href="{{ route('production-rolls.show', $roll) }}" class="font-mono font-bold text-teal-300 hover:underline">
                                    {{ $roll->roll_number }}
                                </a>
                                <div class="text-[10px] text-slate-500 font-mono">
                                    SPK: {{ $roll->productionPlan?->plan_number ?? '-' }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-mono text-slate-200">
                                    {{ $roll->production_datetime?->format('d/m/Y') }}
                                </div>
                                <div class="text-[11px] text-slate-400 font-mono">
                                    {{ $roll->production_datetime?->format('H:i') }} WIB
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-white font-mono">
                                    {{ $roll->machine?->machine_code }}
                                </div>
                                <div class="text-[11px] text-slate-400">
                                    {{ $roll->shift?->shift_name }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-medium text-white truncate max-w-xs">
                                    {{ $roll->order?->order_number }} — {{ $roll->order?->customer?->customer_name }}
                                </div>
                                <div class="text-[11px] text-slate-400">
                                    Item #{{ $roll->orderItem?->item_number }} ({{ $roll->orderItem?->grammage?->value_gram }} gr)
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="text-slate-300">
                                    {{ $roll->operator?->employee_name ?? 'Operator' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <span class="font-mono font-bold text-emerald-400 text-sm">
                                    {{ number_format($roll->weight_kg, 2, ',', '.') }}
                                </span>
                                <span class="text-[10px] text-slate-500 block">KG</span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold border {{ $roll->status_badge_classes }}">
                                    {{ $roll->status_label }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <a 
                                    href="{{ route('production-rolls.show', $roll) }}" 
                                    class="p-1.5 rounded-lg text-slate-400 hover:text-teal-300 hover:bg-slate-800 transition-colors inline-block"
                                    title="Lihat Detail Roll"
                                >
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center">
                                <div class="max-w-sm mx-auto flex flex-col items-center">
                                    <div class="p-3 rounded-2xl bg-slate-800/80 border border-slate-700/50 text-slate-400 mb-3">
                                        <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                        </svg>
                                    </div>
                                    <h3 class="text-sm font-bold text-white">Belum Ada Roll Produksi</h3>
                                    <p class="text-xs text-slate-400 mt-1 mb-4">
                                        Belum ada roll kain yang ditimbang atau tidak ada roll yang sesuai kriteria pencarian.
                                    </p>
                                    <a 
                                        href="{{ route('production-rolls.create') }}" 
                                        class="px-4 py-2 rounded-xl bg-teal-500/20 text-teal-300 border border-teal-500/40 text-xs font-semibold hover:bg-teal-500/30 transition-all"
                                    >
                                        + Input Roll Pertama
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($rolls->hasPages())
            <div class="p-4 border-t border-slate-800/80 bg-slate-950/20">
                {{ $rolls->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
