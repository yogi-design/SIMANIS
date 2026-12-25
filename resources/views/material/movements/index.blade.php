@extends('layouts.app')

@section('title', 'Mutasi Material & Histori - SIMANIS')

@section('content')
<div x-data="{
    showNewMovementModal: false,
    selectedBatchId: '{{ request('batch_id') }}',
    movementType: 'USAGE',
    movementDate: '{{ date('Y-m-d') }}',
    adjDirection: 'subtract',
    movementQty: '',
    movementNotes: '',
    activeBatches: {{ Js::from($activeBatches) }},
    getSelectedBatchRemaining() {
        const found = this.activeBatches.find(b => String(b.id) === String(this.selectedBatchId));
        return found ? parseFloat(found.remaining_weight_kg) : 0;
    }
}" class="space-y-6">

    <!-- Header & Action -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold font-mono tracking-wider bg-teal-500/10 text-teal-400 border border-teal-500/20 uppercase">
                    PHASE 5 : MATERIAL MOVEMENT
                </span>
                <span class="text-xs text-slate-500 font-mono">SIMANIS CONTROL</span>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight mt-1 flex items-center gap-2">
                <svg class="w-7 h-7 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                </svg>
                Mutasi Material & Histori Benang
            </h1>
            <p class="text-sm text-slate-400 mt-0.5">
                Audit trail seluruh pergerakan material: Penerimaan (Receipt), Pemakaian Produksi (Usage), Retur, dan Penyesuaian Stok (Adjustment).
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a 
                href="{{ route('material.batches.index') }}" 
                class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-teal-300 border border-slate-700 text-xs font-semibold transition-all"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
                Daftar Batch Benang
            </a>

            <button 
                type="button" 
                @click="showNewMovementModal = true"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 text-slate-950 font-bold text-xs uppercase tracking-wider shadow-lg shadow-amber-950/50 transition-all"
            >
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                Catat Mutasi Benang
            </button>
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

    <!-- 4 Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Mutasi -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md relative overflow-hidden group hover:border-slate-700/80 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Log Mutasi</span>
                <span class="p-2 rounded-xl bg-slate-800/80 text-teal-400 border border-slate-700/50">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold font-mono text-white">{{ number_format($stats['total_movements']) }}</span>
                <span class="text-xs text-slate-400">Transaksi</span>
            </div>
        </div>

        <!-- Total Receipt (In) -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md relative overflow-hidden group hover:border-slate-700/80 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Masuk (Receipt)</span>
                <span class="p-2 rounded-xl bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5 font-mono">
                <span class="text-2xl font-bold text-emerald-400">{{ number_format($stats['total_receipt_kg'], 2, ',', '.') }}</span>
                <span class="text-xs text-slate-400">kg</span>
            </div>
        </div>

        <!-- Total Usage (Out) -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md relative overflow-hidden group hover:border-slate-700/80 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Pemakaian Produksi</span>
                <span class="p-2 rounded-xl bg-amber-500/10 text-amber-400 border border-amber-500/20">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5 font-mono">
                <span class="text-2xl font-bold text-amber-400">{{ number_format($stats['total_usage_kg'], 2, ',', '.') }}</span>
                <span class="text-xs text-slate-400">kg</span>
            </div>
        </div>

        <!-- Total Return -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md relative overflow-hidden group hover:border-slate-700/80 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Retur ke Customer</span>
                <span class="p-2 rounded-xl bg-rose-500/10 text-rose-400 border border-rose-500/20">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5 font-mono">
                <span class="text-2xl font-bold text-rose-400">{{ number_format($stats['total_return_kg'], 2, ',', '.') }}</span>
                <span class="text-xs text-slate-400">kg</span>
            </div>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800/80 backdrop-blur-md">
        <form method="GET" action="{{ route('material.movements.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3">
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
                    placeholder="Cari Batch, Dokumen, Catatan, Customer..." 
                    class="w-full pl-10 pr-4 py-2 bg-slate-950/60 border border-slate-800 rounded-xl text-xs text-white placeholder-slate-400 focus:outline-none focus:border-teal-500 font-mono"
                >
            </div>

            <!-- Type Filter -->
            <div class="md:col-span-3">
                <select 
                    name="type" 
                    class="w-full px-3 py-2 bg-slate-950/60 border border-slate-800 rounded-xl text-xs text-slate-300 focus:outline-none focus:border-teal-500 font-medium"
                >
                    <option value="">-- Semua Jenis Mutasi --</option>
                    @foreach($types as $typeKey => $typeLabel)
                        <option value="{{ $typeKey }}" {{ request('type') === $typeKey ? 'selected' : '' }}>
                            {{ $typeKey }} - {{ $typeLabel }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Date From & To -->
            <div class="md:col-span-3 grid grid-cols-2 gap-2">
                <x-date-picker name="date_from" value="{{ request('date_from') }}" placeholder="Dari DD/MM/YYYY" />
                <x-date-picker name="date_to" value="{{ request('date_to') }}" placeholder="Sampai DD/MM/YYYY" />
            </div>

            <!-- Buttons -->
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
                @if(request()->hasAny(['search', 'type', 'date_from', 'date_to', 'batch_id']))
                    <a 
                        href="{{ route('material.movements.index') }}" 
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

    <!-- Movements Audit Trail Table -->
    <div class="rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md overflow-hidden shadow-xl shadow-slate-950/20">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-800/80 bg-slate-950/40 text-[11px] font-mono uppercase tracking-wider text-slate-400">
                        <th class="py-3.5 px-4">Waktu & Tanggal</th>
                        <th class="py-3.5 px-4">Nomor Batch</th>
                        <th class="py-3.5 px-4">Customer & Benang</th>
                        <th class="py-3.5 px-4">Jenis Mutasi</th>
                        <th class="py-3.5 px-4 text-right">Kuantitas (kg)</th>
                        <th class="py-3.5 px-4">Referensi</th>
                        <th class="py-3.5 px-4">Operator</th>
                        <th class="py-3.5 px-4">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50 text-xs">
                    @forelse($movements as $m)
                        <tr class="hover:bg-slate-800/30 transition-colors group font-mono">
                            <!-- Tanggal & Jam -->
                            <td class="py-3.5 px-4 text-slate-300">
                                <div>{{ $m->movement_date?->format('d/m/Y') }}</div>
                                <div class="text-[10px] text-slate-400">{{ $m->movement_date?->format('H:i:s') }}</div>
                            </td>

                            <!-- Nomor Batch -->
                            <td class="py-3.5 px-4">
                                <a 
                                    href="{{ route('material.batches.show', $m->yarn_batch_id) }}" 
                                    class="font-bold text-teal-300 hover:underline flex items-center gap-1"
                                >
                                    <span>{{ $m->batch?->batch_number }}</span>
                                </a>
                                <div class="text-[10px] text-slate-400">
                                    Sisa: {{ number_format($m->batch?->remaining_weight_kg ?? 0, 2) }} kg
                                </div>
                            </td>

                            <!-- Customer & Benang -->
                            <td class="py-3.5 px-4 font-sans">
                                <div class="font-semibold text-white">{{ $m->batch?->customer?->customer_name }}</div>
                                <div class="text-[11px] text-slate-400 font-mono">
                                    {{ $m->batch?->yarn?->yarn_name }} ({{ $m->batch?->yarn?->yarn_code }})
                                </div>
                            </td>

                            <!-- Jenis Mutasi Badge -->
                            <td class="py-3.5 px-4">
                                @php $badge = $m->type_badge; @endphp
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $badge['bg'] }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $badge['dot'] }}"></span>
                                    {{ $badge['label'] }}
                                </span>
                            </td>

                            <!-- Kuantitas (kg) -->
                            <td class="py-3.5 px-4 text-right">
                                <span class="font-bold text-sm {{ $badge['sign_color'] }}">
                                    {{ $badge['sign'] }} {{ number_format($m->quantity_kg, 3, ',', '.') }} kg
                                </span>
                            </td>

                            <!-- Referensi -->
                            <td class="py-3.5 px-4 text-slate-400">
                                {{ $m->reference_type ?: '-' }}
                            </td>

                            <!-- Operator -->
                            <td class="py-3.5 px-4 text-slate-300 font-sans">
                                {{ $m->creator?->username ?? 'System' }}
                            </td>

                            <!-- Catatan -->
                            <td class="py-3.5 px-4 text-slate-400 font-sans text-[11px]">
                                {{ $m->notes ?: '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center font-sans">
                                <div class="max-w-sm mx-auto flex flex-col items-center">
                                    <div class="p-3 rounded-2xl bg-slate-800/80 border border-slate-700/50 text-slate-400 mb-3">
                                        <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                        </svg>
                                    </div>
                                    <h3 class="text-sm font-bold text-white">Belum Ada Riwayat Mutasi</h3>
                                    <p class="text-xs text-slate-400 mt-1">
                                        Tidak ada catatan pergerakan material yang sesuai dengan filter pencarian.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($movements->hasPages())
            <div class="p-4 border-t border-slate-800/80 bg-slate-950/20">
                {{ $movements->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Catat Mutasi Baru -->
    <div 
        x-show="showNewMovementModal" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
        <div 
            @click.away="showNewMovementModal = false"
            class="w-full max-w-lg p-6 rounded-2xl bg-slate-900 border border-slate-800 shadow-2xl space-y-4"
        >
            <div class="flex items-center gap-3">
                <div class="p-2.5 rounded-xl bg-amber-500/10 text-amber-400 border border-amber-500/20">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-white">Catat Mutasi Material Benang</h3>
                    <p class="text-xs text-slate-400">Pilih batch aktif dan jenis mutasi benang</p>
                </div>
            </div>

            <form action="{{ route('material.movements.store') }}" method="POST" class="space-y-4">
                @csrf

                <!-- Pilih Batch -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Pilih Batch Benang <span class="text-rose-400">*</span>
                    </label>
                    <select 
                        name="yarn_batch_id" 
                        x-model="selectedBatchId"
                        required
                        class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-xs text-white focus:outline-none focus:border-teal-500 font-mono"
                    >
                        <option value="">-- Pilih Batch Benang --</option>
                        <template x-for="b in activeBatches" :key="b.id">
                            <option :value="b.id" x-text="`${b.batch_number} (Sisa: ${b.remaining_weight_kg} kg)`"></option>
                        </template>
                    </select>
                </div>

                <div x-show="selectedBatchId" class="p-3 rounded-xl bg-slate-950/70 border border-slate-800 flex items-center justify-between font-mono text-xs">
                    <span class="text-slate-400">Sisa Stok Batch Terpilih:</span>
                    <span class="text-sm font-bold text-teal-300">
                        <span x-text="getSelectedBatchRemaining()"></span> kg
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                            Jenis Mutasi <span class="text-rose-400">*</span>
                        </label>
                        <select 
                            name="movement_type" 
                            x-model="movementType"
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
                            x-model="movementDate"
                            required
                            class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-xs text-white focus:outline-none focus:border-teal-500 font-mono"
                        >
                    </div>
                </div>

                <!-- Adjustment Direction -->
                <div x-show="movementType === 'ADJUSTMENT'" class="p-3 rounded-xl bg-slate-950 border border-slate-800 space-y-2">
                    <label class="block text-[11px] font-semibold uppercase text-slate-400">
                        Arah Penyesuaian Stok:
                    </label>
                    <div class="flex items-center gap-4 text-xs">
                        <label class="flex items-center gap-1.5 text-rose-300 cursor-pointer">
                            <input type="radio" name="adjustment_direction" value="subtract" x-model="adjDirection">
                            <span>Pengurangan Stok (-)</span>
                        </label>
                        <label class="flex items-center gap-1.5 text-emerald-300 cursor-pointer">
                            <input type="radio" name="adjustment_direction" value="add" x-model="adjDirection">
                            <span>Penambahan Stok (+)</span>
                        </label>
                    </div>
                </div>

                <!-- Kuantitas -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Kuantitas Benang (kg) <span class="text-rose-400">*</span>
                    </label>
                    <input 
                        type="number" 
                        step="0.001" 
                        min="0.001"
                        :max="movementType === 'ADJUSTMENT' && adjDirection === 'add' ? null : getSelectedBatchRemaining()"
                        name="quantity_kg" 
                        x-model="movementQty"
                        placeholder="Contoh: 100.000"
                        required
                        class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-xs text-white focus:outline-none focus:border-teal-500 font-mono font-bold text-right"
                    >
                    <p class="text-[11px] text-slate-400 mt-1">
                        * Sisa stok tidak boleh negatif.
                    </p>
                </div>

                <!-- Catatan -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Catatan & Keterangan
                    </label>
                    <input 
                        type="text" 
                        name="notes" 
                        x-model="movementNotes"
                        placeholder="Keterangan keperluan mutasi..."
                        class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-xs text-white placeholder-slate-400 focus:outline-none focus:border-teal-500"
                    >
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-800">
                    <button 
                        type="button" 
                        @click="showNewMovementModal = false"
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
