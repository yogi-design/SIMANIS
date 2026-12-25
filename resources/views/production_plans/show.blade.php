@extends('layouts.app')

@section('title', 'Detail Rencana Produksi ' . $productionPlan->plan_number . ' - SIMANIS')

@section('content')
<div class="space-y-6 max-w-6xl mx-auto">
    <!-- Header Navigation & Action Bar -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('production-plans.index') }}" class="text-xs font-semibold text-slate-400 hover:text-teal-400 transition-colors flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Kembali ke Jadwal Produksi
                </a>
                <span class="text-slate-600">•</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-teal-500/10 text-teal-400 border border-teal-500/20">
                    KONTROL JADWAL
                </span>
            </div>
            <div class="flex items-center gap-3 mt-1">
                <h1 class="text-2xl font-bold text-white tracking-tight font-mono">
                    {{ $productionPlan->plan_number }}
                </h1>
                <span class="px-3 py-1 rounded-full text-xs font-mono font-bold border {{ $productionPlan->status_badge_classes }}">
                    {{ $productionPlan->status_label }}
                </span>
            </div>
            <p class="text-xs text-slate-400 mt-1">
                Direncanakan untuk tanggal: <span class="text-white font-semibold">{{ $productionPlan->planned_date?->format('d F Y') }}</span> 
                • Shift: <span class="text-amber-400 font-semibold">{{ $productionPlan->shift?->shift_name }}</span> ({{ substr($productionPlan->shift?->start_time, 0, 5) }} - {{ substr($productionPlan->shift?->end_time, 0, 5) }})
            </p>
        </div>

        <!-- Action Buttons -->
        <div class="flex flex-wrap items-center gap-2.5">
            @if($productionPlan->canBeEdited())
                <a 
                    href="{{ route('production-plans.edit', $productionPlan) }}" 
                    class="px-4 py-2 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-300 hover:bg-amber-500/20 text-xs font-semibold transition-all flex items-center gap-1.5 shadow-sm"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    Ubah Planning
                </a>
            @endif

            <!-- Workflow Status Transitions -->
            @if($productionPlan->status === \App\Models\ProductionPlan::STATUS_PLANNED)
                <form action="{{ route('production-plans.update-status', $productionPlan) }}" method="POST" onsubmit="return confirm('Mulai produksi untuk planning ini? Status akan berubah ke IN_PROGRESS.');">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ \App\Models\ProductionPlan::STATUS_IN_PROGRESS }}">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 font-semibold text-xs transition-all flex items-center gap-1.5 shadow-lg shadow-cyan-500/20 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Mulai Produksi
                    </button>
                </form>

                <form action="{{ route('production-plans.update-status', $productionPlan) }}" method="POST" onsubmit="return confirm('Yakin ingin membatalkan rencana produksi ini?');">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ \App\Models\ProductionPlan::STATUS_CANCELLED }}">
                    <button type="submit" class="px-3 py-2 rounded-xl bg-red-500/10 border border-red-500/20 text-red-400 hover:bg-red-500/20 text-xs font-semibold transition-all">
                        Batalkan Plan
                    </button>
                </form>
            @elseif($productionPlan->status === \App\Models\ProductionPlan::STATUS_IN_PROGRESS)
                <form action="{{ route('production-plans.update-status', $productionPlan) }}" method="POST" onsubmit="return confirm('Selesaikan rencana produksi ini? Pastikan seluruh roll rajut telah diproses.');">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ \App\Models\ProductionPlan::STATUS_COMPLETED }}">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-semibold text-xs transition-all flex items-center gap-1.5 shadow-lg shadow-emerald-500/20 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        Selesaikan Plan
                    </button>
                </form>
            @endif

            <a 
                href="{{ route('production-plans.create') }}" 
                class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold transition-all flex items-center gap-1.5 border border-slate-700"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Buat Plan Baru
            </a>
        </div>
    </div>

    <!-- Core Metrics Overview -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Target Weight -->
        <div class="p-5 rounded-2xl bg-slate-900/60 backdrop-blur-md border border-slate-800/80">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block">Target Berat Rencana</span>
            <div class="flex items-baseline gap-1.5 mt-2">
                <span class="text-3xl font-bold font-mono text-teal-300">
                    {{ number_format($productionPlan->planned_weight_kg, 2) }}
                </span>
                <span class="text-xs font-semibold text-slate-400">KG</span>
            </div>
            <div class="text-[11px] text-slate-500 mt-1">Alokasi target rajut shift ini</div>
        </div>

        <!-- Actual Production -->
        <div class="p-5 rounded-2xl bg-slate-900/60 backdrop-blur-md border border-slate-800/80">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block">Realisasi Produksi</span>
            <div class="flex items-baseline gap-1.5 mt-2">
                <span class="text-3xl font-bold font-mono text-emerald-300">
                    {{ number_format($productionPlan->actual_production_kg, 2) }}
                </span>
                <span class="text-xs font-semibold text-slate-400">KG</span>
            </div>
            <div class="text-[11px] text-slate-500 mt-1">Roll terbit di Phase 7</div>
        </div>

        <!-- Machine Allocation -->
        <div class="p-5 rounded-2xl bg-slate-900/60 backdrop-blur-md border border-slate-800/80">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block">Mesin Terjadwal</span>
            <div class="flex items-baseline gap-2 mt-2">
                <span class="text-2xl font-bold font-mono text-white">
                    {{ $productionPlan->machine?->machine_code }}
                </span>
                <span class="text-xs text-slate-400 truncate">
                    {{ $productionPlan->machine?->machine_name }}
                </span>
            </div>
            <div class="text-[11px] text-slate-500 mt-1">
                Kapasitas: {{ number_format($productionPlan->machine?->capacity_kg_day ?? 0, 0) }} kg/hari
            </div>
        </div>

        <!-- Operator Assigned -->
        <div class="p-5 rounded-2xl bg-slate-900/60 backdrop-blur-md border border-slate-800/80">
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block">Operator Penanggung Jawab</span>
            <div class="text-base font-bold text-white mt-2 truncate">
                {{ $productionPlan->operator?->employee_name ?? 'Belum Ditentukan' }}
            </div>
            <div class="text-[11px] text-slate-500 mt-1">
                {{ $productionPlan->operator ? ($productionPlan->operator->employee_code . ' • ' . ($productionPlan->operator->position ?? 'Operator')) : 'Dapat dialokasikan saat produksi' }}
            </div>
        </div>
    </div>

    <!-- Main Detail Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Left: Order & Item Specifications (2 Cols) -->
        <div class="lg:col-span-2 space-y-6">
            
            <!-- Order & Customer Information Card -->
            <div class="bg-slate-900/60 backdrop-blur-md rounded-2xl border border-slate-800/80 p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-lg bg-teal-500/10 text-teal-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <h2 class="text-sm font-semibold text-white uppercase tracking-wider">Informasi Order Maklon</h2>
                    </div>
                    <a href="{{ route('orders.show', $productionPlan->order) }}" class="text-xs text-teal-400 hover:underline flex items-center gap-1 font-mono">
                        {{ $productionPlan->order?->order_number }}
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                        </svg>
                    </a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Nama Customer</span>
                        <span class="font-bold text-white text-sm">{{ $productionPlan->order?->customer?->customer_name ?? '-' }}</span>
                        <span class="text-[11px] text-slate-500 block">{{ $productionPlan->order?->customer?->customer_code }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Status Order</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold mt-1 inline-block
                            @if($productionPlan->order?->status === 'COMPLETED') bg-emerald-500/10 text-emerald-400 border border-emerald-500/20
                            @elseif($productionPlan->order?->status === 'IN_PRODUCTION') bg-cyan-500/10 text-cyan-400 border border-cyan-500/20
                            @elseif($productionPlan->order?->status === 'PLANNED') bg-amber-500/10 text-amber-400 border border-amber-500/20
                            @else bg-slate-800 text-slate-300 border border-slate-700 @endif
                        ">
                            {{ $productionPlan->order?->status }}
                        </span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Batas Waktu (Deadline)</span>
                        <span class="font-bold text-white font-mono">
                            {{ $productionPlan->order?->deadline ? $productionPlan->order->deadline->format('d/m/Y') : '-' }}
                        </span>
                    </div>
                </div>

                <!-- Selected Item Details -->
                <div class="mt-4 p-4 rounded-xl bg-slate-950/70 border border-slate-800/80 space-y-3">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-mono text-teal-400 font-bold">Item #{{ $productionPlan->orderItem?->item_number }}</span>
                        <span class="text-slate-400">Total Target Item: <strong class="text-white font-mono">{{ number_format($productionPlan->orderItem?->target_kg ?? 0, 1) }} kg</strong></span>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs pt-1">
                        <div>
                            <span class="text-[11px] text-slate-400 block">Gramasi</span>
                            <span class="font-semibold text-white">
                                {{ $productionPlan->orderItem?->grammage?->value_gram }} gr ({{ $productionPlan->orderItem?->grammage?->grammage_code }})
                            </span>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-400 block">Jenis Benang</span>
                            <span class="font-semibold text-white">
                                {{ $productionPlan->orderItem?->yarn?->yarn_name ?? 'Bebas / Sesuai Pasokan' }}
                            </span>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-400 block">Tarif Snapshot</span>
                            <span class="font-mono font-bold text-teal-400">
                                Rp {{ number_format($productionPlan->orderItem?->tariff_per_kg ?? 0, 0, ',', '.') }}/kg
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Material & Yarn Batch Allocation -->
            <div class="bg-slate-900/60 backdrop-blur-md rounded-2xl border border-slate-800/80 p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-lg bg-teal-500/10 text-teal-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                            </svg>
                        </div>
                        <h2 class="text-sm font-semibold text-white uppercase tracking-wider">Lot Benang (Yarn Batch) yang Ditugaskan</h2>
                    </div>
                    @if($productionPlan->yarnBatch)
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-teal-500/10 text-teal-400 border border-teal-500/20">
                            {{ $productionPlan->yarnBatch->status }}
                        </span>
                    @endif
                </div>

                @if($productionPlan->yarnBatch)
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                        <div>
                            <span class="text-slate-400 block text-[11px]">Nomor Batch</span>
                            <span class="font-mono font-bold text-teal-300 text-sm">
                                {{ $productionPlan->yarnBatch->batch_number }}
                            </span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Spesifikasi Benang</span>
                            <span class="font-bold text-white">
                                {{ $productionPlan->yarnBatch->yarn?->yarn_name ?? '-' }}
                            </span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Total Diterima</span>
                            <span class="font-mono font-bold text-slate-300">
                                {{ number_format($productionPlan->yarnBatch->received_weight_kg, 1) }} kg
                            </span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Sisa Stok Gudang</span>
                            <span class="font-mono font-bold text-emerald-400">
                                {{ number_format($productionPlan->yarnBatch->remaining_weight_kg, 1) }} kg
                            </span>
                        </div>
                    </div>
                @else
                    <div class="p-4 rounded-xl bg-slate-950/40 border border-slate-800 text-center text-xs text-slate-400">
                        <span class="text-slate-300 font-medium">Belum ada lot benang spesifik yang ditautkan pada rencana ini.</span>
                        <p class="text-[11px] text-slate-500 mt-1">Lot benang dapat dialokasikan dengan mengubah planning atau saat penginputan roll produksi di lantai pabrik.</p>
                    </div>
                @endif
            </div>

            <!-- Notes & Instructions -->
            @if($productionPlan->notes)
                <div class="bg-slate-900/60 backdrop-blur-md rounded-2xl border border-slate-800/80 p-6 space-y-2">
                    <h3 class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Catatan / Instruksi Khusus</h3>
                    <p class="text-sm text-slate-200 whitespace-pre-line leading-relaxed p-3 rounded-xl bg-slate-950/50 border border-slate-800">
                        {{ $productionPlan->notes }}
                    </p>
                </div>
            @endif

        </div>

        <!-- Right: Technical Machine Specs & Audit Trail (1 Col) -->
        <div class="space-y-6">
            
            <!-- Machine Technical Details -->
            <div class="bg-slate-900/60 backdrop-blur-md rounded-2xl border border-slate-800/80 p-6 space-y-4">
                <div class="flex items-center gap-2 border-b border-slate-800 pb-3">
                    <div class="p-1.5 rounded-lg bg-teal-500/10 text-teal-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                        </svg>
                    </div>
                    <h3 class="text-xs font-semibold text-white uppercase tracking-wider">Spesifikasi Mesin Rajut</h3>
                </div>

                <div class="space-y-3 text-xs">
                    <div class="flex items-center justify-between py-1 border-b border-slate-800/60">
                        <span class="text-slate-400">Kode & Nama:</span>
                        <span class="font-mono font-bold text-white">{{ $productionPlan->machine?->machine_code }} ({{ $productionPlan->machine?->machine_name }})</span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-800/60">
                        <span class="text-slate-400">Merek / Tipe:</span>
                        <span class="text-slate-200">{{ $productionPlan->machine?->brand ?? '-' }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-800/60">
                        <span class="text-slate-400">Kapasitas Maksimal:</span>
                        <span class="font-mono font-bold text-teal-400">{{ number_format($productionPlan->machine?->capacity_kg_day ?? 0, 0) }} kg/hari</span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-800/60">
                        <span class="text-slate-400">Lokasi Penempatan:</span>
                        <span class="text-slate-200">{{ $productionPlan->machine?->location ?? '-' }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1">
                        <span class="text-slate-400">Status Mesin:</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                            {{ $productionPlan->machine?->status ?? 'ACTIVE' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Schedule & Shift Card -->
            <div class="bg-slate-900/60 backdrop-blur-md rounded-2xl border border-slate-800/80 p-6 space-y-4">
                <div class="flex items-center gap-2 border-b border-slate-800 pb-3">
                    <div class="p-1.5 rounded-lg bg-amber-500/10 text-amber-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h3 class="text-xs font-semibold text-white uppercase tracking-wider">Jadwal Shift Kerja</h3>
                </div>

                <div class="space-y-3 text-xs">
                    <div class="flex items-center justify-between py-1 border-b border-slate-800/60">
                        <span class="text-slate-400">Nama Shift:</span>
                        <span class="font-bold text-amber-300">{{ $productionPlan->shift?->shift_name }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-800/60">
                        <span class="text-slate-400">Jam Operasi:</span>
                        <span class="font-mono text-slate-200">
                            {{ substr($productionPlan->shift?->start_time, 0, 5) }} - {{ substr($productionPlan->shift?->end_time, 0, 5) }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between py-1">
                        <span class="text-slate-400">Tanggal Rencana:</span>
                        <span class="font-mono font-semibold text-white">
                            {{ $productionPlan->planned_date?->format('d/m/Y') }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Audit Trail Card -->
            <div class="bg-slate-900/60 backdrop-blur-md rounded-2xl border border-slate-800/80 p-6 space-y-3 text-xs">
                <h3 class="font-semibold text-slate-400 uppercase tracking-wider text-[11px] border-b border-slate-800 pb-2">Informasi Sistem</h3>
                <div class="space-y-2 text-slate-400">
                    <div class="flex justify-between">
                        <span>Dibuat Oleh:</span>
                        <span class="text-white font-medium">{{ $productionPlan->creator?->name ?? 'Sistem' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Waktu Pembuatan:</span>
                        <span class="text-slate-300 font-mono">{{ $productionPlan->created_at->format('d/m/Y H:i') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Pembaruan Terakhir:</span>
                        <span class="text-slate-300 font-mono">{{ $productionPlan->updated_at->format('d/m/Y H:i') }}</span>
                    </div>
                </div>
            </div>

        </div>

    </div>
</div>
@endsection
