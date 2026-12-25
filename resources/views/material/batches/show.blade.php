@extends('layouts.app')

@section('title', 'Detail Batch Benang ' . $batch->batch_number . ' - SIMANIS')

@section('content')
<div 
    x-data="{
        showMovementModal: false,
        movementType: 'USAGE',
        movementQty: '',
        movementDate: '{{ date('Y-m-d') }}',
        adjDirection: 'subtract',
        movementNotes: '',
        remainingWeight: {{ (float) $batch->remaining_weight_kg }}
    }" 
    class="space-y-6 max-w-6xl mx-auto"
>
    <!-- Top Bar & Breadcrumb -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('material.batches.index') }}" class="text-xs font-semibold text-slate-400 hover:text-teal-400 transition-colors flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Kembali ke Daftar Batch
                </a>
                <span class="text-slate-600">•</span>
                <span class="text-xs font-mono text-slate-500">KARTU STOK BATCH</span>
            </div>

            <div class="flex flex-wrap items-center gap-3 mt-1.5">
                <h1 class="text-2xl sm:text-3xl font-bold font-mono text-white tracking-tight">
                    {{ $batch->batch_number }}
                </h1>
                
                @php $badge = $batch->status_badge; @endphp
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold font-mono tracking-wider border {{ $badge['bg'] }}">
                    <span class="w-2 h-2 rounded-full {{ $badge['dot'] }}"></span>
                    {{ $badge['label'] }}
                </span>
            </div>
            <p class="text-xs text-slate-400 mt-1">
                Diterima pada {{ $batch->received_date?->format('d M Y') }} oleh <span class="text-slate-300 font-semibold">{{ $batch->receiver?->username ?? 'System' }}</span>
                @if($batch->document_number)
                    • Surat Jalan: <span class="font-mono text-slate-300">{{ $batch->document_number }}</span>
                @endif
            </p>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center gap-2">
            @if((float) $batch->remaining_weight_kg > 0)
                <button 
                    type="button" 
                    @click="showMovementModal = true"
                    class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-teal-500 to-emerald-600 hover:from-teal-400 hover:to-emerald-500 text-slate-950 font-bold text-xs uppercase tracking-wider transition-all shadow-md shadow-teal-950/40 flex items-center gap-2"
                >
                    <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                    Catat Mutasi / Pemakaian
                </button>
            @endif

            @if($batch->canBeDeleted())
                <form action="{{ route('material.batches.destroy', $batch) }}" method="POST" onsubmit="return confirm('Hapus batch benang ini?');">
                    @csrf
                    @method('DELETE')
                    <button 
                        type="submit" 
                        class="p-2.5 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/20 transition-all"
                        title="Hapus Batch"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </button>
                </form>
            @endif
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

    <!-- Material Balance Cards: Received, Used, Remaining Weight -->
    <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800/80 backdrop-blur-md shadow-xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-teal-400"></span>
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-200">Saldo Fisik Benang (Material Balance)</h2>
            </div>
            <div class="text-xs font-mono text-slate-400">
                Tingkat Terpakai: <span class="font-bold text-amber-400 text-sm">{{ $batch->usage_percent }}%</span>
            </div>
        </div>

        <!-- Big Visual Balance Progress Bar -->
        <div class="space-y-1.5">
            <div class="w-full bg-slate-950 rounded-full h-3 p-0.5 border border-slate-800 overflow-hidden flex">
                <!-- Used Segment -->
                <div 
                    class="h-full bg-amber-500 transition-all duration-500 rounded-l-full"
                    style="width: {{ $batch->usage_percent }}%"
                    title="Terpakai: {{ $batch->used_weight_kg }} kg"
                ></div>
                <!-- Remaining Segment -->
                <div 
                    class="h-full bg-teal-500 transition-all duration-500 rounded-r-full"
                    style="width: {{ $batch->remaining_percent }}%"
                    title="Sisa: {{ $batch->remaining_weight_kg }} kg"
                ></div>
            </div>
            <div class="flex items-center justify-between text-[11px] font-mono text-slate-400">
                <span class="text-amber-400 font-semibold">● Terpakai: {{ number_format($batch->used_weight_kg, 2) }} kg</span>
                <span class="text-teal-400 font-semibold">● Sisa Stok: {{ number_format($batch->remaining_weight_kg, 2) }} kg</span>
            </div>
        </div>

        <!-- 3 Metrics Grid -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 font-mono">
            <!-- Received Weight -->
            <div class="p-4 rounded-xl bg-slate-950/60 border border-slate-800/80">
                <div class="flex items-center justify-between text-slate-400 text-xs uppercase">
                    <span>Received Weight</span>
                    <span class="p-1 rounded bg-slate-800 text-slate-400">Masuk</span>
                </div>
                <div class="text-2xl font-bold text-white mt-2">
                    {{ number_format($batch->received_weight_kg, 3, ',', '.') }}
                    <span class="text-xs font-normal text-slate-400">kg</span>
                </div>
                <div class="text-[10px] text-slate-400 mt-1 font-sans">
                    Total berat awal saat penerimaan pasokan
                </div>
            </div>

            <!-- Used Weight -->
            <div class="p-4 rounded-xl bg-slate-950/60 border border-slate-800/80">
                <div class="flex items-center justify-between text-slate-400 text-xs uppercase">
                    <span>Used Weight</span>
                    <span class="p-1 rounded bg-amber-500/10 text-amber-400">Keluar</span>
                </div>
                <div class="text-2xl font-bold text-amber-400 mt-2">
                    {{ number_format($batch->used_weight_kg, 3, ',', '.') }}
                    <span class="text-xs font-normal text-slate-400">kg</span>
                </div>
                <div class="text-[10px] text-slate-400 mt-1 font-sans">
                    Total pemakaian produksi & retur
                </div>
            </div>

            <!-- Remaining Weight -->
            <div class="p-4 rounded-xl bg-slate-950/60 border border-slate-800/80">
                <div class="flex items-center justify-between text-slate-400 text-xs uppercase">
                    <span>Remaining Weight</span>
                    <span class="p-1 rounded bg-teal-500/10 text-teal-400">Sisa</span>
                </div>
                <div class="text-2xl font-bold text-teal-300 mt-2">
                    {{ number_format($batch->remaining_weight_kg, 3, ',', '.') }}
                    <span class="text-xs font-normal text-slate-400">kg</span>
                </div>
                <div class="text-[10px] text-teal-400/80 mt-1 font-sans">
                    Saldo benang riil yang siap digunakan
                </div>
            </div>
        </div>
    </div>

    <!-- 2-Column Overview Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Customer & Order Card -->
        <div class="p-5 rounded-2xl bg-slate-900/70 border border-slate-800/80 backdrop-blur-md space-y-3 shadow-xl">
            <div class="flex items-center gap-2 pb-2 border-b border-slate-800">
                <svg class="w-4 h-4 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-300">Customer & Referensi Order</h3>
            </div>

            <div class="space-y-2 text-xs">
                <div>
                    <div class="text-[10px] text-slate-400 font-mono uppercase">Nama Customer</div>
                    <div class="font-bold text-white text-sm mt-0.5">{{ $batch->customer?->customer_name }}</div>
                    <div class="text-[11px] font-mono text-teal-400">{{ $batch->customer?->customer_code }}</div>
                </div>

                <div class="pt-1">
                    <div class="text-[10px] text-slate-400 font-mono uppercase">Alokasi Order Maklon</div>
                    @if($batch->order)
                        <div class="mt-0.5 flex items-center gap-2">
                            <a href="{{ route('orders.show', $batch->order_id) }}" class="font-mono font-bold text-teal-300 hover:underline">
                                {{ $batch->order->order_number }}
                            </a>
                            <span class="px-2 py-0.2 rounded text-[10px] bg-slate-800 text-slate-300 font-mono">
                                {{ $batch->order->status }}
                            </span>
                        </div>
                    @else
                        <div class="text-slate-400 italic mt-0.5">Pasokan Benang Bebas / Belum Diikat ke Order Tertentu</div>
                    @endif
                </div>

                @if($batch->orderItem)
                    <div class="pt-1">
                        <div class="text-[10px] text-slate-400 font-mono uppercase">Item Order Terkait</div>
                        <div class="text-slate-200 mt-0.5 font-mono">
                            Item #{{ $batch->orderItem->item_number }} - {{ $batch->orderItem->grammage?->value_gram }} gr (Target: {{ number_format($batch->orderItem->target_kg, 2) }} kg)
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Yarn & Document Details Card -->
        <div class="p-5 rounded-2xl bg-slate-900/70 border border-slate-800/80 backdrop-blur-md space-y-3 shadow-xl">
            <div class="flex items-center gap-2 pb-2 border-b border-slate-800">
                <svg class="w-4 h-4 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-300">Spesifikasi Benang & Dokumen</h3>
            </div>

            <div class="space-y-2 text-xs">
                <div>
                    <div class="text-[10px] text-slate-400 font-mono uppercase">Jenis Benang</div>
                    <div class="font-bold text-white text-sm mt-0.5">{{ $batch->yarn?->yarn_name ?? '-' }}</div>
                    <div class="text-[11px] font-mono text-slate-400">
                        {{ $batch->yarn?->yarn_code }} • Brand: {{ $batch->yarn?->brand ?: 'Tanpa Merek' }}
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 pt-1 font-mono">
                    <div>
                        <div class="text-[10px] text-slate-400 uppercase">No. Surat Jalan</div>
                        <div class="text-white font-semibold mt-0.5">{{ $batch->document_number ?: '-' }}</div>
                    </div>
                    <div>
                        <div class="text-[10px] text-slate-400 uppercase">Satuan</div>
                        <div class="text-slate-300 mt-0.5">{{ $batch->yarn?->unit ?? 'KG' }}</div>
                    </div>
                </div>

                <div class="pt-1">
                    <div class="text-[10px] text-slate-400 font-mono uppercase">Catatan Kemasan / Fisik</div>
                    <div class="text-slate-300 mt-0.5 italic">{{ $batch->notes ?: 'Tidak ada catatan.' }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Material History / Movement Ledger Table (Kartu Stok) -->
    <div class="rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md overflow-hidden shadow-xl shadow-slate-950/20 space-y-0">
        <div class="p-4 bg-slate-950/50 border-b border-slate-800 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                </svg>
                <h3 class="text-sm font-bold text-white uppercase tracking-wider">
                    Riwayat Mutasi & Kartu Stok Batch ({{ $batch->movements->count() }} Transaksi)
                </h3>
            </div>
            <span class="text-xs font-mono text-slate-400">Audit trail pergerakan material</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-800 bg-slate-950/70 text-[11px] font-mono uppercase tracking-wider text-slate-400">
                        <th class="py-3 px-4">Waktu & Tanggal</th>
                        <th class="py-3 px-4">Jenis Mutasi</th>
                        <th class="py-3 px-4 text-right">Kuantitas (kg)</th>
                        <th class="py-3 px-4">Referensi / Ref ID</th>
                        <th class="py-3 px-4">Operator / Dicatat Oleh</th>
                        <th class="py-3 px-4">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50 text-xs">
                    @forelse($batch->movements as $m)
                        <tr class="hover:bg-slate-800/30 transition-colors font-mono">
                            <!-- Tanggal & Waktu -->
                            <td class="py-3 px-4 text-slate-300">
                                <div>{{ $m->movement_date?->format('d/m/Y') }}</div>
                                <div class="text-[10px] text-slate-400">{{ $m->movement_date?->format('H:i:s') }}</div>
                            </td>

                            <!-- Jenis Mutasi -->
                            <td class="py-3 px-4">
                                @php $mBadge = $m->type_badge; @endphp
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $mBadge['bg'] }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $mBadge['dot'] }}"></span>
                                    {{ $mBadge['label'] }}
                                </span>
                            </td>

                            <!-- Kuantitas -->
                            <td class="py-3 px-4 text-right">
                                <span class="font-bold text-sm {{ $mBadge['sign_color'] }}">
                                    {{ $mBadge['sign'] }} {{ number_format($m->quantity_kg, 3, ',', '.') }} kg
                                </span>
                            </td>

                            <!-- Referensi -->
                            <td class="py-3 px-4 text-slate-400">
                                {{ $m->reference_type ?: '-' }}
                            </td>

                            <!-- Operator -->
                            <td class="py-3 px-4 text-slate-300 font-sans">
                                {{ $m->creator?->username ?? 'System' }}
                            </td>

                            <!-- Catatan -->
                            <td class="py-3 px-4 text-slate-400 font-sans text-[11px]">
                                {{ $m->notes ?: '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-500 font-sans">
                                Belum ada riwayat mutasi benang.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Catat Mutasi -->
    <div 
        x-show="showMovementModal" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
        <div 
            @click.away="showMovementModal = false"
            class="w-full max-w-lg p-6 rounded-2xl bg-slate-900 border border-slate-800 shadow-2xl space-y-4"
        >
            <div class="flex items-center gap-3">
                <div class="p-2.5 rounded-xl bg-amber-500/10 text-amber-400 border border-amber-500/20">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-white">Catat Mutasi Benang</h3>
                    <p class="text-xs text-slate-400 font-mono">Batch: <strong class="text-teal-400">{{ $batch->batch_number }}</strong></p>
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-950/70 border border-slate-800 flex items-center justify-between font-mono text-xs">
                <span class="text-slate-400">Sisa Stok Benang (Remaining Weight):</span>
                <span class="text-base font-bold text-teal-300">
                    {{ number_format($batch->remaining_weight_kg, 3, ',', '.') }} kg
                </span>
            </div>

            <form action="{{ route('material.movements.store') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="yarn_batch_id" value="{{ $batch->id }}">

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
                        Arah Penyesuaian:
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
                        :max="movementType === 'ADJUSTMENT' && adjDirection === 'add' ? null : remainingWeight"
                        name="quantity_kg" 
                        x-model="movementQty"
                        placeholder="0.000"
                        required
                        class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-xs text-white focus:outline-none focus:border-teal-500 font-mono font-bold text-right"
                    >
                    <p class="text-[11px] text-slate-400 mt-1">
                        * Sisa stok tidak boleh negatif. Maksimal pengeluaran saat ini: <strong class="text-teal-400 font-mono">{{ number_format($batch->remaining_weight_kg, 3) }}</strong> kg.
                    </p>
                </div>

                <!-- Catatan -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Catatan Mutasi
                    </label>
                    <input 
                        type="text" 
                        name="notes" 
                        x-model="movementNotes"
                        placeholder="Contoh: Pemakaian rajut roll 1-10, retur kelebihan benang..."
                        class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-xs text-white placeholder-slate-400 focus:outline-none focus:border-teal-500"
                    >
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-800">
                    <button 
                        type="button" 
                        @click="showMovementModal = false"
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
