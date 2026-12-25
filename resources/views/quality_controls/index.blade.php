@extends('layouts.app')

@section('title', 'Quality Control (Inspeksi Mutu) - SIMANIS')

@section('content')
<div class="space-y-6">

    <!-- Header & Action -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold font-mono tracking-wider bg-teal-500/10 text-teal-400 border border-teal-500/20 uppercase">
                    PHASE 8 : QUALITY CONTROL
                </span>
                <span class="text-xs text-slate-500 font-mono">STANDAR MUTU KAIN</span>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight mt-1 flex items-center gap-2">
                <svg class="w-7 h-7 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                Quality Control & Inspeksi Kain
            </h1>
            <p class="text-sm text-slate-400 mt-0.5">
                Pemeriksaan fisik kain per roll. Roll berstatus <strong class="text-emerald-400">PASS</strong> siap dikirim, sedangkan <strong class="text-amber-400">HOLD</strong>, <strong class="text-rose-400">REJECT</strong>, dan <strong class="text-cyan-400">REWORK</strong> diblokir dari delivery.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a 
                href="{{ route('quality-controls.create') }}" 
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-teal-500 to-emerald-600 hover:from-teal-400 hover:to-emerald-500 text-slate-950 font-bold text-xs uppercase tracking-wider shadow-lg shadow-teal-950/50 transition-all duration-150 transform hover:-translate-y-0.5 active:translate-y-0"
            >
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                + Input Inspeksi QC Baru
            </a>
        </div>
    </div>

    <!-- 5 Core Metrics Cards: Pending QC, Passed, Hold, Rejected, Rework -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
        <!-- 1. Pending QC -->
        <a 
            href="{{ route('quality-controls.index', ['tab' => 'pending']) }}" 
            class="p-4 rounded-2xl border transition-all duration-200 block group {{ $currentTab === 'pending' ? 'bg-slate-900 border-teal-500/60 shadow-lg shadow-teal-950/30' : 'bg-slate-900/60 border-slate-800/80 hover:border-slate-700' }}"
        >
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Pending QC</span>
                <span class="w-2 h-2 rounded-full bg-cyan-400 animate-ping"></span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-bold font-mono text-cyan-300">{{ number_format($stats['pending_count']) }}</span>
                <span class="text-xs text-slate-400">Roll</span>
            </div>
            <div class="text-[10px] text-slate-500 mt-1 font-mono">
                {{ number_format($stats['pending_kg'], 1, ',', '.') }} kg belum inspeksi
            </div>
        </a>

        <!-- 2. Passed (Siap Delivery) -->
        <a 
            href="{{ route('quality-controls.index', ['tab' => 'pass']) }}" 
            class="p-4 rounded-2xl border transition-all duration-200 block group {{ $currentTab === 'pass' ? 'bg-slate-900 border-emerald-500/60 shadow-lg shadow-emerald-950/30' : 'bg-slate-900/60 border-slate-800/80 hover:border-slate-700' }}"
        >
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-400">Passed</span>
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-bold font-mono text-emerald-400">{{ number_format($stats['passed_count']) }}</span>
                <span class="text-xs text-slate-400">Roll</span>
            </div>
            <div class="text-[10px] text-emerald-400/80 mt-1 font-mono font-medium">
                ✓ Siap Dikirim (Delivery)
            </div>
        </a>

        <!-- 3. Hold (Karantina) -->
        <a 
            href="{{ route('quality-controls.index', ['tab' => 'hold']) }}" 
            class="p-4 rounded-2xl border transition-all duration-200 block group {{ $currentTab === 'hold' ? 'bg-slate-900 border-amber-500/60 shadow-lg shadow-amber-950/30' : 'bg-slate-900/60 border-slate-800/80 hover:border-slate-700' }}"
        >
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-amber-400">Hold</span>
                <span class="w-2 h-2 rounded-full bg-amber-400"></span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-bold font-mono text-amber-400">{{ number_format($stats['hold_count']) }}</span>
                <span class="text-xs text-slate-400">Roll</span>
            </div>
            <div class="text-[10px] text-amber-400/80 mt-1 font-mono">
                ⛔ Karantina Teknis
            </div>
        </a>

        <!-- 4. Rejected (Ditolak) -->
        <a 
            href="{{ route('quality-controls.index', ['tab' => 'reject']) }}" 
            class="p-4 rounded-2xl border transition-all duration-200 block group {{ $currentTab === 'reject' ? 'bg-slate-900 border-rose-500/60 shadow-lg shadow-rose-950/30' : 'bg-slate-900/60 border-slate-800/80 hover:border-slate-700' }}"
        >
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-rose-400">Rejected</span>
                <span class="w-2 h-2 rounded-full bg-rose-400"></span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-bold font-mono text-rose-400">{{ number_format($stats['rejected_count']) }}</span>
                <span class="text-xs text-slate-400">Roll</span>
            </div>
            <div class="text-[10px] text-rose-400/80 mt-1 font-mono">
                ⛔ Cacat Ditolak
            </div>
        </a>

        <!-- 5. Rework (Perlu Rajut Ulang) -->
        <a 
            href="{{ route('quality-controls.index', ['tab' => 'rework']) }}" 
            class="p-4 rounded-2xl border transition-all duration-200 block group {{ $currentTab === 'rework' ? 'bg-slate-900 border-cyan-500/60 shadow-lg shadow-cyan-950/30' : 'bg-slate-900/60 border-slate-800/80 hover:border-slate-700' }}"
        >
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-cyan-400">Rework</span>
                <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-bold font-mono text-cyan-400">{{ number_format($stats['rework_count']) }}</span>
                <span class="text-xs text-slate-400">Roll</span>
            </div>
            <div class="text-[10px] text-cyan-400/80 mt-1 font-mono">
                ⛔ Perlu Penanganan
            </div>
        </a>
    </div>

    <!-- Navigation Tabs Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-800 pb-2">
        <div class="flex flex-wrap items-center gap-1.5 text-xs">
            <a 
                href="{{ route('quality-controls.index', ['tab' => 'all']) }}" 
                class="px-3.5 py-1.5 rounded-xl font-semibold transition-all {{ $currentTab === 'all' ? 'bg-teal-500 text-slate-950 shadow-md shadow-teal-500/20' : 'bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800' }}"
            >
                Semua Hasil QC
            </a>
            <a 
                href="{{ route('quality-controls.index', ['tab' => 'pending']) }}" 
                class="px-3.5 py-1.5 rounded-xl font-semibold transition-all flex items-center gap-1.5 {{ $currentTab === 'pending' ? 'bg-cyan-500 text-slate-950 shadow-md shadow-cyan-500/20' : 'bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800' }}"
            >
                <span>Pending QC</span>
                <span class="px-1.5 py-0.2 rounded text-[10px] font-mono {{ $currentTab === 'pending' ? 'bg-slate-950 text-cyan-300' : 'bg-slate-800 text-slate-300' }}">
                    {{ $stats['pending_count'] }}
                </span>
            </a>
            <a 
                href="{{ route('quality-controls.index', ['tab' => 'pass']) }}" 
                class="px-3.5 py-1.5 rounded-xl font-semibold transition-all flex items-center gap-1.5 {{ $currentTab === 'pass' ? 'bg-emerald-500 text-slate-950 shadow-md shadow-emerald-500/20' : 'bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800' }}"
            >
                <span>Passed (Siap Delivery)</span>
                <span class="px-1.5 py-0.2 rounded text-[10px] font-mono {{ $currentTab === 'pass' ? 'bg-slate-950 text-emerald-300' : 'bg-slate-800 text-slate-300' }}">
                    {{ $stats['passed_count'] }}
                </span>
            </a>
            <a 
                href="{{ route('quality-controls.index', ['tab' => 'hold']) }}" 
                class="px-3.5 py-1.5 rounded-xl font-semibold transition-all flex items-center gap-1.5 {{ $currentTab === 'hold' ? 'bg-amber-500 text-slate-950 shadow-md shadow-amber-500/20' : 'bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800' }}"
            >
                <span>Hold</span>
                <span class="px-1.5 py-0.2 rounded text-[10px] font-mono {{ $currentTab === 'hold' ? 'bg-slate-950 text-amber-300' : 'bg-slate-800 text-slate-300' }}">
                    {{ $stats['hold_count'] }}
                </span>
            </a>
            <a 
                href="{{ route('quality-controls.index', ['tab' => 'reject']) }}" 
                class="px-3.5 py-1.5 rounded-xl font-semibold transition-all flex items-center gap-1.5 {{ $currentTab === 'reject' ? 'bg-rose-500 text-slate-950 shadow-md shadow-rose-500/20' : 'bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800' }}"
            >
                <span>Rejected</span>
                <span class="px-1.5 py-0.2 rounded text-[10px] font-mono {{ $currentTab === 'reject' ? 'bg-slate-950 text-rose-300' : 'bg-slate-800 text-slate-300' }}">
                    {{ $stats['rejected_count'] }}
                </span>
            </a>
            <a 
                href="{{ route('quality-controls.index', ['tab' => 'rework']) }}" 
                class="px-3.5 py-1.5 rounded-xl font-semibold transition-all flex items-center gap-1.5 {{ $currentTab === 'rework' ? 'bg-cyan-600 text-white shadow-md' : 'bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800' }}"
            >
                <span>Rework</span>
                <span class="px-1.5 py-0.2 rounded text-[10px] font-mono {{ $currentTab === 'rework' ? 'bg-slate-950 text-cyan-300' : 'bg-slate-800 text-slate-300' }}">
                    {{ $stats['rework_count'] }}
                </span>
            </a>
        </div>

        <!-- Search / Date Form -->
        <form action="{{ route('quality-controls.index') }}" method="GET" class="flex items-center gap-2">
            <input type="hidden" name="tab" value="{{ $currentTab }}">
            <input 
                type="text" 
                name="search" 
                value="{{ request('search') }}"
                placeholder="Cari roll, order, customer..." 
                class="px-3 py-2 rounded-xl bg-[#070D1A] border border-slate-700/80 text-white text-xs placeholder-slate-500 focus:outline-none focus:ring-1 focus:ring-violet-500"
            >
            <div class="w-36">
                <x-date-picker 
                    name="date" 
                    value="{{ request('date') }}" 
                    placeholder="DD/MM/YYYY" 
                />
            </div>
            <button type="submit" class="btn btn-orchid h-[38px] px-3.5" title="Filter">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </button>
        </form>
    </div>

    <!-- Table Section -->
    <div class="rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md overflow-hidden shadow-xl shadow-slate-950/20">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-800/80 bg-slate-950/40 text-[11px] font-mono uppercase tracking-wider text-slate-400">
                        <th class="py-3.5 px-4">Nomor Roll</th>
                        <th class="py-3.5 px-4">Order Maklon & Customer</th>
                        <th class="py-3.5 px-4">Mesin & Shift</th>
                        <th class="py-3.5 px-4 text-right">Berat (kg)</th>
                        @if($currentTab !== 'pending')
                            <th class="py-3.5 px-4">Waktu QC & Petugas</th>
                            <th class="py-3.5 px-4 text-center">Cacat (Lubang / Jarum)</th>
                            <th class="py-3.5 px-4 text-center">Keputusan Mutu</th>
                            <th class="py-3.5 px-4 text-center">Status Delivery</th>
                        @else
                            <th class="py-3.5 px-4">Waktu Timbang</th>
                            <th class="py-3.5 px-4 text-center">Status</th>
                        @endif
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50 text-xs">
                    @forelse($items as $item)
                        @php
                            $isPendingTab = ($currentTab === 'pending');
                            $roll = $isPendingTab ? $item : $item->roll;
                            $qc = $isPendingTab ? null : $item;
                        @endphp
                        <tr class="hover:bg-slate-800/30 transition-colors">
                            <td class="py-3.5 px-4">
                                <span class="font-mono font-bold text-teal-300 block">
                                    {{ $roll?->roll_number }}
                                </span>
                                <span class="text-[10px] text-slate-500 font-mono">
                                    ID: #{{ $roll?->id }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-medium text-white truncate max-w-xs">
                                    {{ $roll?->order?->order_number }} — {{ $roll?->order?->customer?->customer_name }}
                                </div>
                                <div class="text-[11px] text-slate-400">
                                    Item #{{ $roll?->orderItem?->item_number }} ({{ $roll?->orderItem?->grammage?->value_gram }} gr)
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-white font-mono">
                                    {{ $roll?->machine?->machine_code }}
                                </div>
                                <div class="text-[11px] text-slate-400">
                                    {{ $roll?->shift?->shift_name }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <span class="font-mono font-bold text-white">
                                    {{ number_format($roll?->weight_kg ?? 0, 2, ',', '.') }}
                                </span>
                                <span class="text-[10px] text-slate-500 block">KG</span>
                            </td>

                            @if(! $isPendingTab)
                                <!-- Tanggal QC & Petugas -->
                                <td class="py-3.5 px-4">
                                    <div class="font-mono text-slate-200">
                                        {{ $qc->qc_date?->format('d/m/Y H:i') }}
                                    </div>
                                    <div class="text-[11px] text-slate-400">
                                        {{ $qc->inspector?->name ?? 'Petugas QC' }}
                                    </div>
                                </td>

                                <!-- Cacat Lubang & Jarum -->
                                <td class="py-3.5 px-4 text-center font-mono">
                                    <span class="text-slate-300">{{ $qc->hole_count ?? 0 }} lubang</span>
                                    <span class="text-slate-600">•</span>
                                    <span class="text-slate-300">{{ number_format($qc->broken_needle_length ?? 0, 1) }} cm</span>
                                </td>

                                <!-- Keputusan Mutu -->
                                <td class="py-3.5 px-4 text-center">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-mono font-bold border {{ $qc->result_badge_classes }}">
                                        {{ $qc->result }}
                                    </span>
                                </td>

                                <!-- Delivery Status Rule Notice -->
                                <td class="py-3.5 px-4 text-center">
                                    @if($qc->isEligibleForDelivery())
                                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                                            ✓ SIAP DELIVERY
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-rose-500/10 text-rose-400 border border-rose-500/30">
                                            ⛔ DIBLOKIR DELIVERY
                                        </span>
                                    @endif
                                </td>

                                <!-- Aksi -->
                                <td class="py-3.5 px-4 text-right">
                                    <a 
                                        href="{{ route('quality-controls.show', $qc) }}" 
                                        class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-teal-300 text-xs font-semibold transition-colors inline-block"
                                    >
                                        Detail QC
                                    </a>
                                </td>
                            @else
                                <!-- Tab PENDING QC -->
                                <td class="py-3.5 px-4 font-mono text-slate-400">
                                    {{ $roll->production_datetime?->format('d/m/Y H:i') }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-cyan-500/10 text-cyan-400 border border-cyan-500/30">
                                        MENUNGGU QC
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <a 
                                        href="{{ route('quality-controls.create', ['roll_id' => $roll->id]) }}" 
                                        class="px-3 py-1.5 rounded-xl bg-teal-500 hover:bg-teal-400 text-slate-950 font-bold text-xs transition-all inline-block shadow-sm"
                                    >
                                        + Periksa QC
                                    </a>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $currentTab === 'pending' ? '7' : '9' }}" class="py-12 text-center">
                                <div class="max-w-sm mx-auto flex flex-col items-center">
                                    <div class="p-3 rounded-2xl bg-slate-800/80 border border-slate-700/50 text-slate-400 mb-3">
                                        <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                        </svg>
                                    </div>
                                    <h3 class="text-sm font-bold text-white">Tidak Ada Data Inspeksi</h3>
                                    <p class="text-xs text-slate-400 mt-1 mb-4">
                                        Tidak ditemukan roll pada status ini atau belum ada pemeriksaan yang sesuai kriteria filter.
                                    </p>
                                    <a 
                                        href="{{ route('quality-controls.create') }}" 
                                        class="px-4 py-2 rounded-xl bg-teal-500/20 text-teal-300 border border-teal-500/40 text-xs font-semibold hover:bg-teal-500/30 transition-all"
                                    >
                                        + Mulai Inspeksi Baru
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($items->hasPages())
            <div class="p-4 border-t border-slate-800/80 bg-slate-950/20">
                {{ $items->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
