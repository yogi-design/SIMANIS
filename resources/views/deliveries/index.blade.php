@extends('layouts.app')

@section('title', 'Delivery & Surat Jalan - SIMANIS')

@section('content')
<div class="space-y-6">

    <!-- Header & Action -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold font-mono tracking-wider bg-teal-500/10 text-teal-400 border border-teal-500/20 uppercase">
                    PHASE 9 : LOGISTIK & PENGIRIMAN
                </span>
                <span class="text-xs text-slate-500 font-mono">SURAT JALAN KAIN</span>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight mt-1 flex items-center gap-2">
                <svg class="w-7 h-7 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 4H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-2m-4-1v8m0 0l3-3m-3 3L9 8m-5 5h2.586a1 1 0 01.707.293l2.414 2.414a1 1 0 00.707.293h3.172a1 1 0 00.707-.293l2.414-2.414a1 1 0 01.707-.293H20" />
                </svg>
                Surat Jalan (Deliveries)
            </h1>
            <p class="text-sm text-slate-400 mt-0.5">
                Pengelolaan dokumen pengiriman roll kain hasil produksi dengan status <strong class="text-emerald-400">QC PASS</strong> kepada pelanggan.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a 
                href="{{ route('deliveries.create') }}" 
                class="btn btn-orchid btn-shimmer"
            >
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span>+ Buat Surat Jalan Baru</span>
            </a>
        </div>
    </div>

    <!-- 4 Status Metric Cards: Draft, Ready, Delivered, Cancelled -->
    <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <!-- 1. Draft -->
        <a 
            href="{{ route('deliveries.index', ['status' => 'draft']) }}" 
            class="p-4 rounded-2xl border transition-all duration-200 block group {{ $currentStatus === 'draft' ? 'bg-slate-900 border-slate-500 shadow-lg shadow-slate-950/30' : 'bg-slate-900/60 border-slate-800/80 hover:border-slate-700' }}"
        >
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Draft</span>
                <span class="w-2 h-2 rounded-full bg-slate-400"></span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-bold font-mono text-slate-300">{{ number_format($stats['draft_count']) }}</span>
                <span class="text-xs text-slate-400">Surat Jalan</span>
            </div>
            <div class="text-[10px] text-slate-500 mt-1 font-mono">
                Penyiapan dokumen & roll
            </div>
        </a>

        <!-- 2. Ready -->
        <a 
            href="{{ route('deliveries.index', ['status' => 'ready']) }}" 
            class="p-4 rounded-2xl border transition-all duration-200 block group {{ $currentStatus === 'ready' ? 'bg-slate-900 border-amber-500/60 shadow-lg shadow-amber-950/30' : 'bg-slate-900/60 border-slate-800/80 hover:border-slate-700' }}"
        >
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-amber-400">Ready</span>
                <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-bold font-mono text-amber-400">{{ number_format($stats['ready_count']) }}</span>
                <span class="text-xs text-slate-400">Surat Jalan</span>
            </div>
            <div class="text-[10px] text-amber-400/80 mt-1 font-mono">
                Siap dikirim ke customer
            </div>
        </a>

        <!-- 3. Delivered -->
        <a 
            href="{{ route('deliveries.index', ['status' => 'delivered']) }}" 
            class="p-4 rounded-2xl border transition-all duration-200 block group {{ $currentStatus === 'delivered' ? 'bg-slate-900 border-emerald-500/60 shadow-lg shadow-emerald-950/30' : 'bg-slate-900/60 border-slate-800/80 hover:border-slate-700' }}"
        >
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-400">Delivered</span>
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-bold font-mono text-emerald-400">{{ number_format($stats['delivered_count']) }}</span>
                <span class="text-xs text-slate-400">Selesai</span>
            </div>
            <div class="text-[10px] text-emerald-400/80 mt-1 font-mono font-medium">
                ✓ {{ number_format($stats['delivered_kg'], 1, ',', '.') }} kg terkirim aman
            </div>
        </a>

        <!-- 4. Cancelled -->
        <a 
            href="{{ route('deliveries.index', ['status' => 'cancelled']) }}" 
            class="p-4 rounded-2xl border transition-all duration-200 block group {{ $currentStatus === 'cancelled' ? 'bg-slate-900 border-rose-500/60 shadow-lg shadow-rose-950/30' : 'bg-slate-900/60 border-slate-800/80 hover:border-slate-700' }}"
        >
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-rose-400">Cancelled</span>
                <span class="w-2 h-2 rounded-full bg-rose-400"></span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-bold font-mono text-rose-400">{{ number_format($stats['cancelled_count']) }}</span>
                <span class="text-xs text-slate-400">Batal</span>
            </div>
            <div class="text-[10px] text-rose-400/80 mt-1 font-mono">
                Roll telah dibebaskan
            </div>
        </a>
    </div>

    <!-- Filter & Tabs Navigation -->
    <div class="bg-slate-900/80 backdrop-blur-md rounded-2xl border border-slate-800/90 p-4 space-y-4">
        <!-- Status Tabs Bar -->
        <div class="flex items-center gap-1.5 border-b border-slate-800 pb-3 overflow-x-auto">
            <a 
                href="{{ route('deliveries.index', ['status' => 'all']) }}" 
                class="px-3.5 py-1.5 rounded-lg text-xs font-semibold tracking-wide transition-all {{ $currentStatus === 'all' ? 'bg-teal-500/15 text-teal-400 border border-teal-500/30 shadow-sm' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }}"
            >
                Semua Status ({{ $stats['total_count'] }})
            </a>
            <a 
                href="{{ route('deliveries.index', ['status' => 'draft']) }}" 
                class="px-3.5 py-1.5 rounded-lg text-xs font-semibold tracking-wide transition-all {{ $currentStatus === 'draft' ? 'bg-slate-700/50 text-slate-200 border border-slate-600 shadow-sm' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }}"
            >
                Draft ({{ $stats['draft_count'] }})
            </a>
            <a 
                href="{{ route('deliveries.index', ['status' => 'ready']) }}" 
                class="px-3.5 py-1.5 rounded-lg text-xs font-semibold tracking-wide transition-all {{ $currentStatus === 'ready' ? 'bg-amber-500/15 text-amber-400 border border-amber-500/30 shadow-sm' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }}"
            >
                Ready ({{ $stats['ready_count'] }})
            </a>
            <a 
                href="{{ route('deliveries.index', ['status' => 'delivered']) }}" 
                class="px-3.5 py-1.5 rounded-lg text-xs font-semibold tracking-wide transition-all {{ $currentStatus === 'delivered' ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 shadow-sm' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }}"
            >
                Delivered ({{ $stats['delivered_count'] }})
            </a>
            <a 
                href="{{ route('deliveries.index', ['status' => 'cancelled']) }}" 
                class="px-3.5 py-1.5 rounded-lg text-xs font-semibold tracking-wide transition-all {{ $currentStatus === 'cancelled' ? 'bg-rose-500/15 text-rose-400 border border-rose-500/30 shadow-sm' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }}"
            >
                Cancelled ({{ $stats['cancelled_count'] }})
            </a>
        </div>

        <!-- Search & Filter Form -->
        <form method="GET" action="{{ route('deliveries.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <input type="hidden" name="status" value="{{ $currentStatus }}">

            <div>
                <label class="block text-[11px] font-mono uppercase tracking-wider text-slate-400 mb-1">Cari Data</label>
                <div class="relative">
                    <input 
                        type="text" 
                        name="search" 
                        value="{{ request('search') }}" 
                        placeholder="No SJ, Armada, Supir, Order..." 
                        class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-teal-500 transition-colors"
                    >
                    @if(request('search'))
                        <a href="{{ route('deliveries.index', ['status' => $currentStatus]) }}" class="absolute right-2.5 top-2.5 text-slate-500 hover:text-slate-300">
                            ✕
                        </a>
                    @endif
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-mono uppercase tracking-wider text-slate-400 mb-1">Pelanggan (Customer)</label>
                <select 
                    name="customer_id" 
                    class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-teal-500 transition-colors"
                >
                    <option value="">Semua Pelanggan</option>
                    @foreach($customers as $cust)
                        <option value="{{ $cust->id }}" {{ request('customer_id') == $cust->id ? 'selected' : '' }}>
                            {{ $cust->customer_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-mono uppercase tracking-wider text-slate-400 mb-1">Tanggal Pengiriman</label>
                <x-date-picker 
                    name="date" 
                    value="{{ request('date') }}" 
                    placeholder="DD/MM/YYYY" 
                />
            </div>

            <div class="flex items-end gap-2">
                <button 
                    type="submit" 
                    class="btn btn-teal w-full h-[38px]"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <span>Terapkan Filter</span>
                </button>
                @if(request()->anyFilled(['search', 'customer_id', 'date']))
                    <a 
                        href="{{ route('deliveries.index', ['status' => $currentStatus]) }}" 
                        class="btn btn-dark h-[38px] px-3"
                        title="Reset Filter"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Deliveries Table Card -->
    <div class="bg-slate-900/80 backdrop-blur-md rounded-2xl border border-slate-800/90 overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-slate-800 bg-slate-950/60 font-mono text-[11px] text-slate-400 uppercase tracking-wider">
                        <th class="py-3 px-4">No. Surat Jalan</th>
                        <th class="py-3 px-4">Tanggal Kirim</th>
                        <th class="py-3 px-4">Customer & Order</th>
                        <th class="py-3 px-4">Kendaraan & Driver</th>
                        <th class="py-3 px-4 text-center">Total Roll</th>
                        <th class="py-3 px-4 text-right">Total Berat (kg)</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 text-slate-300">
                    @forelse($deliveries as $deliv)
                        <tr class="hover:bg-slate-800/30 transition-colors group">
                            
                            <!-- Nomor SJ -->
                            <td class="py-3 px-4">
                                <a href="{{ route('deliveries.show', $deliv) }}" class="font-mono font-bold text-teal-400 hover:underline flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-teal-500/70" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    {{ $deliv->delivery_number }}
                                </a>
                                <div class="text-[10px] text-slate-500 mt-0.5">
                                    Dibuat: {{ $deliv->creator?->name ?? 'System' }}
                                </div>
                            </td>

                            <!-- Tanggal Kirim -->
                            <td class="py-3 px-4 font-mono text-slate-300 whitespace-nowrap">
                                {{ $deliv->delivery_date?->format('d/m/Y') ?? '-' }}
                                <div class="text-[10px] text-slate-500">
                                    {{ $deliv->delivery_date?->diffForHumans() }}
                                </div>
                            </td>

                            <!-- Customer & Order -->
                            <td class="py-3 px-4">
                                <div class="font-semibold text-white">
                                    {{ $deliv->customer?->customer_name ?? '-' }}
                                </div>
                                <div class="font-mono text-[11px] text-slate-400 mt-0.5">
                                    Ref: {{ $deliv->order?->order_number ?? '-' }}
                                </div>
                            </td>

                            <!-- Kendaraan & Driver -->
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-1 text-slate-200">
                                    <span class="font-mono font-semibold">{{ $deliv->vehicle_number ?? 'Tanpa Armada' }}</span>
                                </div>
                                <div class="text-[11px] text-slate-400 mt-0.5">
                                    Supir: {{ $deliv->driver_name ?? '-' }}
                                </div>
                            </td>

                            <!-- Total Roll -->
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-full bg-slate-800 text-slate-200 font-mono font-bold text-xs border border-slate-700">
                                    {{ $deliv->total_rolls }} roll
                                </span>
                            </td>

                            <!-- Total Berat (kg) -->
                            <td class="py-3 px-4 text-right">
                                <span class="font-mono font-bold text-emerald-400 text-sm">
                                    {{ number_format($deliv->total_weight_kg, 2) }}
                                </span>
                                <span class="text-[10px] text-slate-500 ml-0.5">kg</span>
                            </td>

                            <!-- Status -->
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold font-mono tracking-wider border {{ $deliv->status_badge_classes }}">
                                    @if($deliv->status === 'DELIVERED')
                                        <svg class="w-3 h-3 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                        </svg>
                                    @elseif($deliv->status === 'READY')
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                    @endif
                                    {{ $deliv->status_label }}
                                </span>
                                @if($deliv->status === 'DELIVERED' && $deliv->received_by_name)
                                    <div class="text-[10px] text-slate-500 mt-0.5 font-mono truncate max-w-[120px] mx-auto">
                                        Penerima: {{ $deliv->received_by_name }}
                                    </div>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-2">
                                    <a 
                                        href="{{ route('deliveries.show', $deliv) }}" 
                                        class="btn-icon btn-icon-teal p-1.5 rounded-lg bg-slate-800 text-slate-400 hover:text-teal-400 transition-colors"
                                        title="Lihat Detail & Cetak"
                                    >
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </a>

                                    @if($deliv->canBeEdited())
                                        <a 
                                            href="{{ route('deliveries.edit', $deliv) }}" 
                                            class="btn-icon btn-icon-amber p-1.5 rounded-lg bg-slate-800 text-slate-400 hover:text-amber-400 transition-colors"
                                            title="Ubah Draft"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </a>
                                    @endif
                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-500">
                                <div class="max-w-sm mx-auto space-y-2">
                                    <svg class="w-12 h-12 mx-auto text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 4H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-2m-4-1v8m0 0l3-3m-3 3L9 8m-5 5h2.586a1 1 0 01.707.293l2.414 2.414a1 1 0 00.707.293h3.172a1 1 0 00.707-.293l2.414-2.414a1 1 0 01.707-.293H20" />
                                    </svg>
                                    <p class="text-sm font-medium text-slate-400">Belum ada data Surat Jalan.</p>
                                    <p class="text-xs text-slate-500">
                                        Klik tombol <strong class="text-teal-400">+ Buat Surat Jalan Baru</strong> untuk membuat pengiriman bagi roll dengan QC PASS.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($deliveries->hasPages())
            <div class="p-4 border-t border-slate-800 bg-slate-950/40">
                {{ $deliveries->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
