@extends('layouts.app')

@section('title', 'Penerimaan Benang & Batch - SIMANIS')

@section('content')
<div x-data="{
    movementModal: {
        show: false,
        batchId: '',
        batchNumber: '',
        remainingWeight: 0,
        type: 'USAGE',
        qty: '',
        date: '{{ date('Y-m-d') }}',
        adjDirection: 'subtract',
        notes: ''
    },
    openMovementModal(id, number, remaining) {
        this.movementModal.batchId = id;
        this.movementModal.batchNumber = number;
        this.movementModal.remainingWeight = parseFloat(remaining) || 0;
        this.movementModal.type = 'USAGE';
        this.movementModal.qty = '';
        this.movementModal.adjDirection = 'subtract';
        this.movementModal.notes = '';
        this.movementModal.show = true;
    }
}" class="space-y-6">

    <!-- Header & Action -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold font-mono tracking-wider bg-teal-500/10 text-teal-400 border border-teal-500/20 uppercase">
                    PHASE 5 : MATERIAL MANAGEMENT
                </span>
                <span class="text-xs text-slate-500 font-mono">SIMANIS CONTROL</span>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight mt-1 flex items-center gap-2">
                <svg class="w-7 h-7 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
                Penerimaan Benang & Saldo Batch
            </h1>
            <p class="text-sm text-slate-400 mt-0.5">
                Pengelolaan nomor batch benang otomatis, penerimaan pasokan customer, pencatatan mutasi, dan saldo material.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a 
                href="{{ route('material.balance') }}" 
                class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-teal-300 border border-slate-700 text-xs font-semibold transition-all"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
                Rekap Saldo Benang
            </a>

            <a 
                href="{{ route('material.batches.create') }}" 
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-teal-500 to-emerald-600 hover:from-teal-400 hover:to-emerald-500 text-slate-950 font-bold text-xs uppercase tracking-wider shadow-lg shadow-teal-950/50 transition-all duration-150 transform hover:-translate-y-0.5 active:translate-y-0"
            >
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                Penerimaan Benang Baru
            </a>
        </div>
    </div>

    <!-- Flash Notifications -->
    @if(session('success'))
        <div class="flex items-center gap-3 p-4 rounded-xl bg-teal-500/10 border border-teal-500/30 text-teal-300 text-sm">
            <svg class="w-5 h-5 text-teal-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div class="flex-1 font-medium">{{ session('success') }}</div>
        </div>
    @endif

    @if(session('error'))
        <div class="flex items-center gap-3 p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-sm">
            <svg class="w-5 h-5 text-rose-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div class="flex-1 font-medium">{{ session('error') }}</div>
        </div>
    @endif

    <!-- Control Center Summary Cards: Received, Used, Remaining Weight -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Batches -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md relative overflow-hidden group hover:border-slate-700/80 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Batch Benang</span>
                <span class="p-2 rounded-xl bg-slate-800/80 text-teal-400 border border-slate-700/50">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold font-mono text-white">{{ number_format($stats['total_batches']) }}</span>
                <span class="text-xs text-slate-400">Batch Terdaftar</span>
            </div>
            <div class="mt-2 text-[11px] font-mono text-slate-400 flex items-center gap-2">
                <span class="text-emerald-400">{{ $stats['available_batches'] }} Aktif</span>
                <span>•</span>
                <span class="text-slate-400">{{ $stats['depleted_batches'] }} Habis</span>
            </div>
        </div>

        <!-- Received Weight -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md relative overflow-hidden group hover:border-slate-700/80 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Received Weight</span>
                <span class="p-2 rounded-xl bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5 font-mono">
                <span class="text-2xl font-bold text-white">{{ number_format($stats['received_weight_kg'], 2, ',', '.') }}</span>
                <span class="text-xs text-slate-400">kg</span>
            </div>
            <div class="mt-2 text-[11px] text-slate-400">Total berat benang yang diterima masuk</div>
        </div>

        <!-- Used Weight -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md relative overflow-hidden group hover:border-slate-700/80 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Used Weight</span>
                <span class="p-2 rounded-xl bg-amber-500/10 text-amber-400 border border-amber-500/20">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5 font-mono">
                <span class="text-2xl font-bold text-amber-400">{{ number_format($stats['used_weight_kg'], 2, ',', '.') }}</span>
                <span class="text-xs text-slate-400">kg</span>
            </div>
            <div class="mt-2 text-[11px] text-slate-400">Total benang terpakai produksi / keluar</div>
        </div>

        <!-- Remaining Weight -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md relative overflow-hidden group hover:border-slate-700/80 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Remaining Weight</span>
                <span class="p-2 rounded-xl bg-teal-500/10 text-teal-400 border border-teal-500/20">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5 font-mono">
                <span class="text-2xl font-bold text-teal-300">{{ number_format($stats['remaining_weight_kg'], 2, ',', '.') }}</span>
                <span class="text-xs text-slate-400">kg</span>
            </div>
            <div class="mt-2 text-[11px] text-teal-400 font-mono">Saldo stok material siap digunakan</div>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800/80 backdrop-blur-md">
        <form method="GET" action="{{ route('material.batches.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <!-- Search Input -->
            <div class="md:col-span-4 relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <input 
                    type="text" 
                    name="search" 
                    value="{{ request('search') }}"
                    placeholder="Cari Batch (YB-...), No. SJ, Customer..." 
                    class="w-full pl-10 pr-4 py-2 bg-slate-950/60 border border-slate-800 rounded-xl text-xs text-white placeholder-slate-400 focus:outline-none focus:border-teal-500 focus:ring-1 focus:ring-teal-500 font-mono"
                >
            </div>

            <!-- Customer Filter -->
            <div class="md:col-span-3">
                <select 
                    name="customer_id" 
                    class="w-full px-3 py-2 bg-slate-950/60 border border-slate-800 rounded-xl text-xs text-slate-300 focus:outline-none focus:border-teal-500 font-medium"
                >
                    <option value="">-- Semua Customer --</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" {{ request('customer_id') == $c->id ? 'selected' : '' }}>
                            {{ $c->customer_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Yarn Filter -->
            <div class="md:col-span-3">
                <select 
                    name="yarn_id" 
                    class="w-full px-3 py-2 bg-slate-950/60 border border-slate-800 rounded-xl text-xs text-slate-300 focus:outline-none focus:border-teal-500 font-medium"
                >
                    <option value="">-- Semua Jenis Benang --</option>
                    @foreach($yarns as $y)
                        <option value="{{ $y->id }}" {{ request('yarn_id') == $y->id ? 'selected' : '' }}>
                            {{ $y->yarn_name }} ({{ $y->yarn_code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Action Buttons -->
            <div class="md:col-span-2 flex items-center gap-2">
                <button 
                    type="submit" 
                    class="flex-1 px-3 py-2 bg-slate-800 hover:bg-slate-700 text-teal-300 border border-slate-700 hover:border-teal-500/40 rounded-xl text-xs font-semibold transition-all flex items-center justify-center gap-1.5"
                >
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                    Filter
                </button>
                @if(request()->hasAny(['search', 'customer_id', 'yarn_id', 'status']))
                    <a 
                        href="{{ route('material.batches.index') }}" 
                        class="p-2 bg-slate-800/60 hover:bg-slate-800 text-slate-400 hover:text-rose-400 rounded-xl border border-slate-800 transition-all"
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

    <!-- Batches Table -->
    <div class="rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md overflow-hidden shadow-xl shadow-slate-950/20">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-800/80 bg-slate-950/40 text-[11px] font-mono uppercase tracking-wider text-slate-400">
                        <th class="py-3.5 px-4">Nomor Batch</th>
                        <th class="py-3.5 px-4">Customer & Order Ref</th>
                        <th class="py-3.5 px-4">Jenis Benang</th>
                        <th class="py-3.5 px-4">Tgl Terima & SJ</th>
                        <th class="py-3.5 px-4 text-right">Received (kg)</th>
                        <th class="py-3.5 px-4 text-right">Used (kg)</th>
                        <th class="py-3.5 px-4 text-right">Remaining (kg)</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50 text-xs">
                    @forelse($batches as $batch)
                        <tr class="hover:bg-slate-800/30 transition-colors group">
                            <!-- Nomor Batch -->
                            <td class="py-3.5 px-4">
                                <a 
                                    href="{{ route('material.batches.show', $batch) }}" 
                                    class="font-mono font-bold text-teal-300 hover:text-teal-200 transition-colors flex items-center gap-1.5"
                                >
                                    <span>{{ $batch->batch_number }}</span>
                                    <svg class="w-3.5 h-3.5 opacity-0 group-hover:opacity-100 transition-opacity" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                    </svg>
                                </a>
                                <div class="text-[10px] text-slate-400 font-mono mt-0.5">
                                    {{ $batch->movements->count() }} log mutasi
                                </div>
                            </td>

                            <!-- Customer & Order -->
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-white">{{ $batch->customer?->customer_name }}</div>
                                @if($batch->order)
                                    <div class="text-[10px] font-mono text-teal-400/90 flex items-center gap-1 mt-0.5">
                                        <span>Order:</span>
                                        <a href="{{ route('orders.show', $batch->order_id) }}" class="underline hover:text-teal-300">
                                            {{ $batch->order->order_number }}
                                        </a>
                                    </div>
                                @else
                                    <div class="text-[10px] text-slate-400 font-mono italic">Stok Pasokan Umum</div>
                                @endif
                            </td>

                            <!-- Jenis Benang -->
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-white">{{ $batch->yarn?->yarn_name ?? '-' }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">
                                    {{ $batch->yarn?->yarn_code }} • {{ $batch->yarn?->brand ?? 'No Brand' }}
                                </div>
                            </td>

                            <!-- Tanggal Terima & Dokumen -->
                            <td class="py-3.5 px-4 font-mono">
                                <div class="text-slate-300">{{ $batch->received_date?->format('d/m/Y') }}</div>
                                <div class="text-[10px] text-slate-400">
                                    SJ: {{ $batch->document_number ?: '-' }}
                                </div>
                            </td>

                            <!-- Received Weight -->
                            <td class="py-3.5 px-4 text-right font-mono font-bold text-white">
                                {{ number_format($batch->received_weight_kg, 2, ',', '.') }} kg
                            </td>

                            <!-- Used Weight -->
                            <td class="py-3.5 px-4 text-right font-mono text-amber-400 font-bold">
                                {{ number_format($batch->used_weight_kg, 2, ',', '.') }} kg
                                <div class="text-[9px] text-slate-400 font-normal">
                                    ({{ $batch->usage_percent }}%)
                                </div>
                            </td>

                            <!-- Remaining Weight -->
                            <td class="py-3.5 px-4 text-right font-mono font-bold text-teal-300 text-sm">
                                {{ number_format($batch->remaining_weight_kg, 2, ',', '.') }} kg
                            </td>

                            <!-- Status -->
                            <td class="py-3.5 px-4 text-center">
                                @php $badge = $batch->status_badge; @endphp
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold font-mono tracking-wider border {{ $badge['bg'] }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $badge['dot'] }}"></span>
                                    {{ $badge['label'] }}
                                </span>
                            </td>

                            <!-- Aksi -->
                            <td class="py-3.5 px-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <!-- View Detail -->
                                    <a 
                                        href="{{ route('material.batches.show', $batch) }}" 
                                        class="p-1.5 rounded-lg bg-slate-800/80 hover:bg-slate-700 text-slate-300 hover:text-teal-300 transition-colors"
                                        title="Lihat Detail & Riwayat Mutasi"
                                    >
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </a>

                                    <!-- Quick Record Movement (Usage/Return/Adj) -->
                                    @if((float) $batch->remaining_weight_kg > 0)
                                        <button 
                                            type="button" 
                                            @click="openMovementModal('{{ $batch->id }}', '{{ $batch->batch_number }}', '{{ $batch->remaining_weight_kg }}')"
                                            class="p-1.5 rounded-lg bg-amber-500/10 hover:bg-amber-500/20 text-amber-400 hover:text-amber-300 border border-amber-500/20 transition-colors"
                                            title="Catat Pemakaian / Mutasi"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                            </svg>
                                        </button>
                                    @endif

                                    <!-- Delete (Only if un-used) -->
                                    @if($batch->canBeDeleted())
                                        <form action="{{ route('material.batches.destroy', $batch) }}" method="POST" onsubmit="return confirm('Hapus batch benang {{ $batch->batch_number }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button 
                                                type="submit" 
                                                class="p-1.5 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 hover:text-rose-300 border border-rose-500/20 transition-colors"
                                                title="Hapus Batch"
                                            >
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center">
                                <div class="max-w-sm mx-auto flex flex-col items-center">
                                    <div class="p-3 rounded-2xl bg-slate-800/80 border border-slate-700/50 text-slate-400 mb-3">
                                        <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                        </svg>
                                    </div>
                                    <h3 class="text-sm font-bold text-white">Belum Ada Batch Benang</h3>
                                    <p class="text-xs text-slate-400 mt-1 mb-4">
                                        Belum ada data penerimaan benang yang sesuai dengan filter pencarian.
                                    </p>
                                    <a 
                                        href="{{ route('material.batches.create') }}" 
                                        class="px-4 py-2 rounded-xl bg-teal-500/20 text-teal-300 border border-teal-500/40 text-xs font-semibold hover:bg-teal-500/30 transition-all"
                                    >
                                        + Catat Penerimaan Benang Pertama
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($batches->hasPages())
            <div class="p-4 border-t border-slate-800/80 bg-slate-950/20">
                {{ $batches->links() }}
            </div>
        @endif
    </div>

    <!-- Quick Movement Modal -->
    <div 
        x-show="movementModal.show" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
        <div 
            @click.away="movementModal.show = false"
            class="w-full max-w-lg p-6 rounded-2xl bg-slate-900 border border-slate-800 shadow-2xl space-y-4"
        >
            <div class="flex items-center gap-3">
                <div class="p-2.5 rounded-xl bg-amber-500/10 text-amber-400 border border-amber-500/20">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-white">Catat Mutasi Material</h3>
                    <p class="text-xs text-slate-400 font-mono">Batch: <span class="text-teal-400 font-bold" x-text="movementModal.batchNumber"></span></p>
                </div>
            </div>

            <!-- Warning Saldo Tersedia -->
            <div class="p-3.5 rounded-xl bg-slate-950/70 border border-slate-800 flex items-center justify-between font-mono text-xs">
                <span class="text-slate-400">Sisa Stok Tersedia:</span>
                <span class="text-base font-bold text-teal-300">
                    <span x-text="movementModal.remainingWeight"></span> kg
                </span>
            </div>

            <form action="{{ route('material.movements.store') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="yarn_batch_id" :value="movementModal.batchId">

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                            Jenis Mutasi <span class="text-rose-400">*</span>
                        </label>
                        <select 
                            name="movement_type" 
                            x-model="movementModal.type"
                            class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-xs text-white focus:outline-none focus:border-teal-500 font-medium"
                            required
                        >
                            <option value="USAGE">USAGE (Pemakaian Produksi)</option>
                            <option value="RETURN">RETURN (Pengembalian ke Customer)</option>
                            <option value="ADJUSTMENT">ADJUSTMENT (Penyesuaian Stok)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                            Tanggal Mutasi <span class="text-rose-400">*</span>
                        </label>
                        <input 
                            type="date" 
                            name="movement_date" 
                            x-model="movementModal.date"
                            required
                            class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-xs text-white focus:outline-none focus:border-teal-500 font-mono"
                        >
                    </div>
                </div>

                <!-- Adjustment Direction Selection -->
                <div x-show="movementModal.type === 'ADJUSTMENT'" class="p-3 rounded-xl bg-slate-950 border border-slate-800 space-y-2">
                    <label class="block text-[11px] font-semibold uppercase text-slate-400">
                        Arah Penyesuaian Stok:
                    </label>
                    <div class="flex items-center gap-4 text-xs">
                        <label class="flex items-center gap-1.5 text-rose-300 cursor-pointer">
                            <input type="radio" name="adjustment_direction" value="subtract" x-model="movementModal.adjDirection">
                            <span>Pengurangan Stok (-)</span>
                        </label>
                        <label class="flex items-center gap-1.5 text-emerald-300 cursor-pointer">
                            <input type="radio" name="adjustment_direction" value="add" x-model="movementModal.adjDirection">
                            <span>Penambahan Stok (+)</span>
                        </label>
                    </div>
                </div>

                <!-- Kuantitas (kg) -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Kuantitas Benang (kg) <span class="text-rose-400">*</span>
                    </label>
                    <input 
                        type="number" 
                        step="0.001" 
                        min="0.001"
                        :max="movementModal.type === 'ADJUSTMENT' && movementModal.adjDirection === 'add' ? null : movementModal.remainingWeight"
                        name="quantity_kg" 
                        x-model="movementModal.qty"
                        placeholder="Contoh: 150.500"
                        required
                        class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-xs text-white focus:outline-none focus:border-teal-500 font-mono font-bold text-right"
                    >
                    <p class="text-[11px] text-slate-400 mt-1">
                        * Sistem secara ketat menolak sisa stok negatif. Maksimal pengeluaran saat ini: <strong class="text-teal-400 font-mono" x-text="movementModal.remainingWeight"></strong> kg.
                    </p>
                </div>

                <!-- Catatan -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Catatan & Referensi Dokumen
                    </label>
                    <input 
                        type="text" 
                        name="notes" 
                        x-model="movementModal.notes"
                        placeholder="Contoh: Pemakaian benang untuk order ORD-2026-..., surat jalan retur..."
                        class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-xs text-white placeholder-slate-400 focus:outline-none focus:border-teal-500"
                    >
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-800">
                    <button 
                        type="button" 
                        @click="movementModal.show = false"
                        class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition-colors"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold transition-all shadow-md shadow-amber-950/50"
                    >
                        Simpan Mutasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
