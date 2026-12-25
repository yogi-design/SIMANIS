@extends('layouts.app')

@section('title', 'Laporan QC Roll ' . $qualityControl->roll?->roll_number . ' - SIMANIS')

@section('content')
<div class="space-y-6 max-w-5xl mx-auto">
    <!-- Header Navigation -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('quality-controls.index') }}" class="text-xs font-semibold text-slate-400 hover:text-teal-400 transition-colors flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Kembali ke Daftar QC
                </a>
                <span class="text-slate-600">•</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-teal-500/10 text-teal-400 border border-teal-500/20">
                    LAPORAN INSPEKSI MUTU
                </span>
            </div>
            <div class="flex items-center gap-3 mt-1">
                <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight font-mono">
                    {{ $qualityControl->roll?->roll_number }}
                </h1>
                <span class="px-3.5 py-1 rounded-full text-xs font-mono font-bold border {{ $qualityControl->result_badge_classes }}">
                    {{ $qualityControl->result }}
                </span>
            </div>
            <p class="text-xs text-slate-400 mt-1">
                Diperiksa pada: <span class="text-white font-semibold">{{ $qualityControl->qc_date?->format('d F Y, H:i') }} WIB</span> 
                • Oleh: <span class="text-teal-300 font-semibold">{{ $qualityControl->inspector?->name ?? 'Inspector' }}</span>
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <a 
                href="{{ route('quality-controls.edit', $qualityControl) }}" 
                class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold transition-all border border-slate-700 flex items-center gap-1.5"
            >
                <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                Ubah Hasil QC
            </a>

            <a 
                href="{{ route('quality-controls.create') }}" 
                class="px-4 py-2 rounded-xl bg-teal-500 hover:bg-teal-400 text-slate-950 font-bold text-xs uppercase tracking-wider transition-all flex items-center gap-1.5 shadow-lg shadow-teal-500/20"
            >
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                + Inspeksi Roll Baru
            </a>
        </div>
    </div>

    <!-- Delivery Eligibility Business Rule Callout Banner -->
    @if($qualityControl->isEligibleForDelivery())
        <div class="p-4 rounded-2xl bg-emerald-950/40 border border-emerald-500/50 flex items-start gap-3 shadow-lg shadow-emerald-950/20">
            <div class="p-2 rounded-xl bg-emerald-500/20 text-emerald-400 shrink-0">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <div>
                <h3 class="text-sm font-bold text-emerald-200">
                    STATUS: MEMENUHI SYARAT PENGIRIMAN (ELIGIBLE FOR DELIVERY)
                </h3>
                <p class="text-xs text-emerald-300 mt-0.5 leading-relaxed">
                    Roll ini telah dinyatakan lolos mutu standar pabrik (PASS) dan <strong>dapat dipilih untuk pembuatan surat jalan pengiriman (delivery)</strong> kepada pelanggan.
                </p>
            </div>
        </div>
    @else
        <div class="p-4 rounded-2xl bg-rose-950/40 border border-rose-500/50 flex items-start gap-3 shadow-lg shadow-rose-950/20">
            <div class="p-2 rounded-xl bg-rose-500/20 text-rose-400 shrink-0">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <div>
                <h3 class="text-sm font-bold text-rose-200">
                    STATUS: DIBLOKIR DARI PROSES DELIVERY NORMAL (INELIGIBLE)
                </h3>
                <p class="text-xs text-rose-300 mt-0.5 leading-relaxed">
                    Sesuai aturan bisnis SIMANIS: Roll berstatus <strong>{{ $qualityControl->result }}</strong> <strong>DILARANG KERAS</strong> masuk ke dalam proses pengiriman delivery normal sampai ada keputusan perbaikan atau penyesuaian khusus.
                </p>
            </div>
        </div>
    @endif

    <!-- Defect & Inspection Metrics Overview -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Berat Roll -->
        <div class="p-5 rounded-2xl bg-slate-900/60 border border-slate-800 backdrop-blur-md">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block">Berat Roll</span>
            <div class="flex items-baseline gap-1.5 mt-2 font-mono">
                <span class="text-3xl font-black text-white">{{ number_format($qualityControl->roll?->weight_kg ?? 0, 2, ',', '.') }}</span>
                <span class="text-xs text-slate-400">KG</span>
            </div>
            <div class="text-[11px] text-slate-500 mt-1">Bobot riil hasil rajut</div>
        </div>

        <!-- Hole Count -->
        <div class="p-5 rounded-2xl bg-slate-900/60 border border-slate-800 backdrop-blur-md">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block">Jumlah Cacat Lubang</span>
            <div class="flex items-baseline gap-1.5 mt-2 font-mono">
                <span class="text-3xl font-black {{ ($qualityControl->hole_count ?? 0) > 0 ? 'text-rose-400' : 'text-emerald-400' }}">
                    {{ $qualityControl->hole_count ?? 0 }}
                </span>
                <span class="text-xs text-slate-400">Titik</span>
            </div>
            <div class="text-[11px] text-slate-500 mt-1">Standar toleransi: &le; 2 titik</div>
        </div>

        <!-- Broken Needle Length -->
        <div class="p-5 rounded-2xl bg-slate-900/60 border border-slate-800 backdrop-blur-md">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block">Garis Jarum Patah</span>
            <div class="flex items-baseline gap-1.5 mt-2 font-mono">
                <span class="text-3xl font-black {{ ($qualityControl->broken_needle_length ?? 0) > 0 ? 'text-amber-400' : 'text-emerald-400' }}">
                    {{ number_format($qualityControl->broken_needle_length ?? 0, 1) }}
                </span>
                <span class="text-xs text-slate-400">CM</span>
            </div>
            <div class="text-[11px] text-slate-500 mt-1">Panjang garis cacat</div>
        </div>

        <!-- Hasil Keputusan -->
        <div class="p-5 rounded-2xl bg-slate-900/60 border border-slate-800 backdrop-blur-md">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 block">Keputusan Mutu</span>
            <div class="mt-2">
                <span class="text-2xl font-black font-mono {{ $qualityControl->result === 'PASS' ? 'text-emerald-400' : ($qualityControl->result === 'HOLD' ? 'text-amber-400' : 'text-rose-400') }}">
                    {{ $qualityControl->result }}
                </span>
            </div>
            <div class="text-[11px] text-slate-400 mt-1">
                {{ $qualityControl->result_label }}
            </div>
        </div>
    </div>

    <!-- Technical Details Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Left: Roll & Order Origin Information (2 cols) -->
        <div class="lg:col-span-2 space-y-6">
            
            <!-- Order & Fabric Details -->
            <div class="p-6 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md space-y-4">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                    <h3 class="text-xs font-bold text-white uppercase tracking-wider flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-teal-400"></span>
                        Asal Pesanan Kain & Pelanggan
                    </h3>
                    <a href="{{ route('production-rolls.show', $qualityControl->roll) }}" class="text-xs font-mono text-teal-400 hover:underline">
                        Lihat Data Roll →
                    </a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Nama Pelanggan</span>
                        <span class="font-bold text-white text-sm">{{ $qualityControl->roll?->order?->customer?->customer_name }}</span>
                        <span class="text-[11px] text-slate-500 block font-mono">{{ $qualityControl->roll?->order?->customer?->customer_code }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Nomor Order</span>
                        <span class="font-mono font-bold text-teal-300">{{ $qualityControl->roll?->order?->order_number }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Item Order</span>
                        <span class="font-semibold text-white">Item #{{ $qualityControl->roll?->orderItem?->item_number }}</span>
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-slate-950/70 border border-slate-800/80 grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                    <div>
                        <span class="text-slate-500 block text-[10px]">Gramasi:</span>
                        <span class="font-bold text-white">
                            {{ $qualityControl->roll?->orderItem?->grammage?->value_gram }} gr ({{ $qualityControl->roll?->orderItem?->grammage?->grammage_code }})
                        </span>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-[10px]">Benang:</span>
                        <span class="font-medium text-slate-200">
                            {{ $qualityControl->roll?->orderItem?->yarn?->yarn_name ?? 'Bebas' }}
                        </span>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-[10px]">Mesin & Shift Rajut:</span>
                        <span class="font-mono font-bold text-amber-300">
                            {{ $qualityControl->roll?->machine?->machine_code }}
                        </span>
                        <span class="text-slate-400 text-[10px]">({{ $qualityControl->roll?->shift?->shift_name }})</span>
                    </div>
                </div>
            </div>

            <!-- Notes -->
            @if($qualityControl->notes)
                <div class="p-6 rounded-2xl bg-slate-900/60 border border-slate-800/80 space-y-2 text-xs">
                    <span class="font-bold text-slate-300 uppercase tracking-wider block">Catatan Khusus Pemeriksa QC</span>
                    <p class="text-slate-200 leading-relaxed p-3.5 rounded-xl bg-slate-950/70 border border-slate-800">
                        {{ $qualityControl->notes }}
                    </p>
                </div>
            @endif

        </div>

        <!-- Right: Inspector & System Audit (1 col) -->
        <div class="space-y-6">
            
            <div class="p-6 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md space-y-4 text-xs">
                <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider border-b border-slate-800 pb-2">
                    Informasi Audit QC
                </h3>

                <div class="space-y-3 text-slate-400">
                    <div class="flex justify-between">
                        <span>Pemeriksa QC:</span>
                        <span class="text-white font-medium">{{ $qualityControl->inspector?->name ?? 'User Sistem' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Waktu Inspeksi:</span>
                        <span class="text-slate-200 font-mono">{{ $qualityControl->qc_date?->format('d/m/Y H:i') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Status Roll Terkini:</span>
                        <span class="font-mono font-bold text-teal-400">{{ $qualityControl->roll?->status }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Tercatat Pada:</span>
                        <span class="text-slate-300 font-mono">{{ $qualityControl->created_at->format('d/m/Y H:i') }}</span>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-800/80 text-[11px] text-slate-500 leading-relaxed">
                    Sertifikasi ini terekam di SIMANIS Quality Assurance Log dan dijadikan dasar validasi sebelum pembuatan Delivery Order.
                </div>
            </div>

        </div>

    </div>
</div>
@endsection
