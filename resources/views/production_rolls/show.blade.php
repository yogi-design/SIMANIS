@extends('layouts.app')

@section('title', 'Detail Roll Produksi ' . $productionRoll->roll_number . ' - SIMANIS')

@section('content')
<div class="space-y-6 max-w-5xl mx-auto">
    <!-- Header Navigation & Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('production-rolls.index') }}" class="text-xs font-semibold text-slate-400 hover:text-teal-400 transition-colors flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Kembali ke Daftar Roll
                </a>
                <span class="text-slate-600">•</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-teal-500/10 text-teal-400 border border-teal-500/20">
                    LABEL PRODUKSI
                </span>
            </div>
            <div class="flex items-center gap-3 mt-1">
                <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight font-mono">
                    {{ $productionRoll->roll_number }}
                </h1>
                <span class="px-3 py-1 rounded-full text-xs font-mono font-bold border {{ $productionRoll->status_badge_classes }}">
                    {{ $productionRoll->status_label }}
                </span>
            </div>
            <p class="text-xs text-slate-400 mt-1">
                Ditimbang pada: <span class="text-white font-semibold">{{ $productionRoll->production_datetime?->format('d F Y, H:i') }} WIB</span>
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a 
                href="{{ route('production-rolls.create', ['plan_id' => $productionRoll->production_plan_id]) }}" 
                class="px-4 py-2 rounded-xl bg-teal-500 hover:bg-teal-400 text-slate-950 font-bold text-xs uppercase tracking-wider transition-all flex items-center gap-1.5 shadow-lg shadow-teal-500/20"
            >
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                + Input Roll SPK Ini
            </a>
        </div>
    </div>

    <!-- Core Metrics Overview -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- Berat Riil Timbangan -->
        <div class="p-6 rounded-2xl bg-gradient-to-br from-slate-900 to-slate-950 border-2 border-teal-500/40 backdrop-blur-md shadow-xl shadow-teal-950/20">
            <span class="text-xs font-bold uppercase tracking-wider text-teal-400 block font-mono">Berat Riil Timbangan</span>
            <div class="flex items-baseline gap-2 mt-2">
                <span class="text-4xl sm:text-5xl font-black font-mono text-white tracking-tight">
                    {{ number_format($productionRoll->weight_kg, 2, ',', '.') }}
                </span>
                <span class="text-lg font-black font-mono text-teal-400">KG</span>
            </div>
            <div class="text-[11px] text-slate-400 mt-1">Bobot bersih roll kain rajut</div>
        </div>

        <!-- Mesin & Shift -->
        <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-md">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block">Mesin & Shift</span>
            <div class="flex items-baseline gap-2 mt-2">
                <span class="text-2xl font-black font-mono text-white">
                    {{ $productionRoll->machine?->machine_code }}
                </span>
                <span class="text-xs text-amber-400 font-semibold">
                    {{ $productionRoll->shift?->shift_name }}
                </span>
            </div>
            <div class="text-[11px] text-slate-400 mt-1">
                {{ $productionRoll->machine?->machine_name }} ({{ $productionRoll->machine?->location ?? 'Line Produksi' }})
            </div>
        </div>

        <!-- Operator Penimbang -->
        <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-md">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block">Operator Penanggung Jawab</span>
            <div class="text-xl font-bold text-white mt-2 truncate">
                {{ $productionRoll->operator?->employee_name ?? 'Operator Lantai Mesin' }}
            </div>
            <div class="text-[11px] text-slate-400 mt-1 font-mono">
                {{ $productionRoll->operator?->employee_code ?? '-' }} • {{ $productionRoll->operator?->position ?? 'Operator' }}
            </div>
        </div>
    </div>

    <!-- Technical Details Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Left: Order & Item Specifications (2 Cols) -->
        <div class="lg:col-span-2 space-y-6">
            
            <!-- Order & Customer Information -->
            <div class="p-6 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md space-y-4">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                    <h3 class="text-xs font-bold text-white uppercase tracking-wider flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                        Asal Pesanan (Order Maklon)
                    </h3>
                    <a href="{{ route('orders.show', $productionRoll->order) }}" class="text-xs font-mono text-teal-400 hover:underline">
                        {{ $productionRoll->order?->order_number }}
                    </a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Nama Pelanggan</span>
                        <span class="font-bold text-white text-sm">{{ $productionRoll->order?->customer?->customer_name }}</span>
                        <span class="text-[11px] text-slate-500 block font-mono">{{ $productionRoll->order?->customer?->customer_code }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Status Order</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold mt-1 inline-block bg-cyan-500/10 text-cyan-400 border border-cyan-500/20">
                            {{ $productionRoll->order?->status }}
                        </span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Item Order</span>
                        <span class="font-bold text-white">Item #{{ $productionRoll->orderItem?->item_number }}</span>
                        <span class="text-[11px] text-slate-400 block">Target: {{ number_format($productionRoll->orderItem?->target_kg ?? 0, 1) }} kg</span>
                    </div>
                </div>

                <!-- Fabric Spec Box -->
                <div class="p-4 rounded-xl bg-slate-950/70 border border-slate-800/80 grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[10px]">Gramasi Kain:</span>
                        <span class="font-semibold text-white">
                            {{ $productionRoll->orderItem?->grammage?->value_gram }} gr ({{ $productionRoll->orderItem?->grammage?->grammage_code }})
                        </span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px]">Jenis Benang:</span>
                        <span class="font-semibold text-white">
                            {{ $productionRoll->orderItem?->yarn?->yarn_name ?? 'Bebas / Sesuai Pasokan' }}
                        </span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px]">Tarif Maklon:</span>
                        <span class="font-mono font-bold text-teal-400">
                            Rp {{ number_format($productionRoll->orderItem?->tariff_per_kg ?? 0, 0, ',', '.') }}/kg
                        </span>
                    </div>
                </div>
            </div>

            <!-- Production Plan Context -->
            <div class="p-6 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md space-y-4">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                    <h3 class="text-xs font-bold text-white uppercase tracking-wider flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                        Rencana Produksi Induk (SPK)
                    </h3>
                    @if($productionRoll->productionPlan)
                        <a href="{{ route('production-plans.show', $productionRoll->productionPlan) }}" class="text-xs font-mono text-amber-400 hover:underline">
                            {{ $productionRoll->productionPlan->plan_number }}
                        </a>
                    @endif
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Tanggal Rencana</span>
                        <span class="font-mono font-bold text-white">
                            {{ $productionRoll->productionPlan?->planned_date?->format('d/m/Y') ?? '-' }}
                        </span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Target Berat Plan</span>
                        <span class="font-mono font-bold text-teal-300">
                            {{ number_format($productionRoll->productionPlan?->planned_weight_kg ?? 0, 1) }} kg
                        </span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Status Plan</span>
                        <span class="font-bold text-slate-300">
                            {{ $productionRoll->productionPlan?->status_label ?? '-' }}
                        </span>
                    </div>
                </div>

                <!-- Lot Benang Used -->
                @if($productionRoll->yarnBatch)
                    <div class="p-3.5 rounded-xl bg-slate-950/60 border border-slate-800/80 flex items-center justify-between text-xs">
                        <div>
                            <span class="text-[10px] text-slate-400 uppercase tracking-wider block">Lot Benang Terkait:</span>
                            <span class="font-mono font-bold text-teal-300 text-sm">{{ $productionRoll->yarnBatch->batch_number }}</span>
                            <span class="text-slate-400 text-[11px]">({{ $productionRoll->yarnBatch->yarn?->yarn_name }})</span>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] text-slate-500 block">Sisa Stok Lot:</span>
                            <span class="font-mono font-bold text-emerald-400">{{ number_format($productionRoll->yarnBatch->remaining_weight_kg, 1) }} kg</span>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Notes -->
            @if($productionRoll->notes)
                <div class="p-5 rounded-2xl bg-slate-900/60 border border-slate-800/80 space-y-2 text-xs">
                    <span class="font-bold text-slate-300 uppercase tracking-wider block">Catatan Produksi Roll</span>
                    <p class="text-slate-300 leading-relaxed p-3 rounded-xl bg-slate-950/60 border border-slate-800/60">
                        {{ $productionRoll->notes }}
                    </p>
                </div>
            @endif

        </div>

        <!-- Right: Technical Metadata & Audit Trail (1 Col) -->
        <div class="space-y-6">
            
            <!-- Audit Trail & System Log -->
            <div class="p-6 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md space-y-4 text-xs">
                <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider border-b border-slate-800 pb-2">
                    Informasi Sistem & Audit Trail
                </h3>

                <div class="space-y-2.5 text-slate-400">
                    <div class="flex justify-between">
                        <span>Diinput Oleh Akun:</span>
                        <span class="text-white font-medium">{{ $productionRoll->creator?->name ?? 'Operator' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Waktu Rekam Sistem:</span>
                        <span class="text-slate-300 font-mono">{{ $productionRoll->created_at->format('d/m/Y H:i:s') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Status Tahap:</span>
                        <span class="font-bold text-teal-400 font-mono">{{ $productionRoll->status }}</span>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-800/80 text-[11px] text-slate-500 leading-relaxed">
                    Roll ini berstatus <strong>PRODUCED</strong> dan siap untuk proses inspeksi mutu (Quality Control) pada Phase 8.
                </div>
            </div>

        </div>

    </div>
</div>
@endsection
