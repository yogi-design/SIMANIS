@extends('layouts.app')

@section('title', 'Ubah Laporan QC Roll ' . $qualityControl->roll?->roll_number . ' - SIMANIS')

@section('content')
<div 
    x-data="{
        holeCount: '{{ old('hole_count', $qualityControl->hole_count) }}',
        brokenNeedleLength: '{{ old('broken_needle_length', $qualityControl->broken_needle_length) }}',
        result: '{{ old('result', $qualityControl->result) }}',
        notes: `{{ old('notes', $qualityControl->notes) }}`,
        qcDate: '{{ old('qc_date', $qualityControl->qc_date?->format('Y-m-d\TH:i')) }}',
        qcBy: '{{ old('qc_by', $qualityControl->qc_by) }}'
    }"
    class="space-y-6 max-w-5xl mx-auto"
>
    <!-- Header Navigation -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('quality-controls.show', $qualityControl) }}" class="text-xs font-semibold text-slate-400 hover:text-teal-400 transition-colors flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Kembali ke Laporan QC
                </a>
                <span class="text-slate-600">•</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20">
                    EDIT MODE
                </span>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight mt-1 flex items-center gap-2">
                <svg class="w-7 h-7 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                Perbarui Hasil Inspeksi QC (Roll: {{ $qualityControl->roll?->roll_number }})
            </h1>
            <p class="text-sm text-slate-400 mt-0.5">
                Evaluasi ulang parameter cacat kain atau perbarui status keputusan kelayakan pengiriman.
            </p>
        </div>
    </div>

    <!-- Edit Form -->
    <form action="{{ route('quality-controls.update', $qualityControl) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Left: Defect Metrics & Notes (2 cols) -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Roll Summary (Locked) -->
                <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-md space-y-3">
                    <h2 class="text-xs font-bold text-teal-400 uppercase tracking-wider font-mono">
                        Data Roll Terkait (Terkunci)
                    </h2>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        <div class="p-2.5 rounded-lg bg-slate-950 border border-slate-800">
                            <span class="text-slate-500 block text-[10px]">Nomor Roll</span>
                            <span class="font-mono font-bold text-white">{{ $qualityControl->roll?->roll_number }}</span>
                        </div>
                        <div class="p-2.5 rounded-lg bg-slate-950 border border-slate-800">
                            <span class="text-slate-500 block text-[10px]">Berat Kain</span>
                            <span class="font-mono font-bold text-teal-300">{{ number_format($qualityControl->roll?->weight_kg, 2) }} kg</span>
                        </div>
                        <div class="p-2.5 rounded-lg bg-slate-950 border border-slate-800">
                            <span class="text-slate-500 block text-[10px]">Order</span>
                            <span class="font-mono font-bold text-slate-200">{{ $qualityControl->roll?->order?->order_number }}</span>
                        </div>
                        <div class="p-2.5 rounded-lg bg-slate-950 border border-slate-800">
                            <span class="text-slate-500 block text-[10px]">Pelanggan</span>
                            <span class="font-bold text-white truncate block">{{ $qualityControl->roll?->order?->customer?->customer_name }}</span>
                        </div>
                    </div>
                </div>

                <!-- Defect Metrics Inputs -->
                <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-md space-y-4">
                    <h2 class="text-base font-semibold text-white border-b border-slate-800 pb-3">
                        Parameter Uji Cacat Fisik
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label class="block text-xs font-medium text-slate-300">
                                Jumlah Lubang (Hole Count) <span class="text-rose-400">*</span>
                            </label>
                            <input 
                                type="number" 
                                name="hole_count" 
                                min="0"
                                x-model="holeCount" 
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white font-mono text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500"
                            >
                            @error('hole_count')
                                <p class="text-xs text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-xs font-medium text-slate-300">
                                Garis Jarum Patah (CM) <span class="text-rose-400">*</span>
                            </label>
                            <input 
                                type="number" 
                                step="0.01" 
                                min="0"
                                name="broken_needle_length" 
                                x-model="brokenNeedleLength" 
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white font-mono text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500"
                            >
                            @error('broken_needle_length')
                                <p class="text-xs text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                        <div class="space-y-1.5">
                            <label class="block text-xs font-medium text-slate-300">
                                Waktu Pemeriksaan QC <span class="text-rose-400">*</span>
                            </label>
                            <input 
                                type="datetime-local" 
                                name="qc_date" 
                                x-model="qcDate" 
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white font-mono text-xs focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500"
                            >
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-xs font-medium text-slate-300">
                                Petugas Pemeriksa QC
                            </label>
                            <select 
                                name="qc_by" 
                                x-model="qcBy"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500"
                            >
                                @foreach($inspectors as $ins)
                                    <option value="{{ $ins->id }}" {{ $qualityControl->qc_by == $ins->id ? 'selected' : '' }}>
                                        {{ $ins->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="space-y-1.5 pt-2">
                        <label class="block text-xs font-medium text-slate-300">
                            Catatan Khusus Mutu Kain
                        </label>
                        <textarea 
                            name="notes" 
                            rows="3" 
                            x-model="notes"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 resize-none"
                        ></textarea>
                    </div>
                </div>

            </div>

            <!-- Right: Decision Options & Actions (1 col) -->
            <div class="space-y-6">
                
                <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-md space-y-4">
                    <h2 class="text-base font-semibold text-white border-b border-slate-800 pb-3">
                        Keputusan Mutu (Result)
                    </h2>

                    <div class="space-y-2.5">
                        <!-- PASS -->
                        <label 
                            class="p-3.5 rounded-xl border flex items-start gap-3 cursor-pointer transition-all"
                            :class="result === 'PASS' ? 'bg-emerald-950/50 border-emerald-500/80 shadow-md ring-1 ring-emerald-500/30' : 'bg-slate-950/60 border-slate-800 hover:border-slate-700'"
                        >
                            <input type="radio" name="result" value="PASS" x-model="result" class="mt-0.5 text-emerald-500 focus:ring-emerald-500">
                            <div>
                                <span class="font-bold text-sm block" :class="result === 'PASS' ? 'text-emerald-300' : 'text-slate-300'">
                                    PASS (Lolos Mutu)
                                </span>
                                <span class="text-[11px] text-slate-400 block mt-0.5">
                                    Memenuhi syarat delivery.
                                </span>
                            </div>
                        </label>

                        <!-- HOLD -->
                        <label 
                            class="p-3.5 rounded-xl border flex items-start gap-3 cursor-pointer transition-all"
                            :class="result === 'HOLD' ? 'bg-amber-950/50 border-amber-500/80 shadow-md ring-1 ring-amber-500/30' : 'bg-slate-950/60 border-slate-800 hover:border-slate-700'"
                        >
                            <input type="radio" name="result" value="HOLD" x-model="result" class="mt-0.5 text-amber-500 focus:ring-amber-500">
                            <div>
                                <span class="font-bold text-sm block" :class="result === 'HOLD' ? 'text-amber-300' : 'text-slate-300'">
                                    HOLD (Karantina)
                                </span>
                                <span class="text-[11px] text-slate-400 block mt-0.5">
                                    Diblokir dari delivery normal.
                                </span>
                            </div>
                        </label>

                        <!-- REJECT -->
                        <label 
                            class="p-3.5 rounded-xl border flex items-start gap-3 cursor-pointer transition-all"
                            :class="result === 'REJECT' ? 'bg-rose-950/50 border-rose-500/80 shadow-md ring-1 ring-rose-500/30' : 'bg-slate-950/60 border-slate-800 hover:border-slate-700'"
                        >
                            <input type="radio" name="result" value="REJECT" x-model="result" class="mt-0.5 text-rose-500 focus:ring-rose-500">
                            <div>
                                <span class="font-bold text-sm block" :class="result === 'REJECT' ? 'text-rose-300' : 'text-slate-300'">
                                    REJECT (Ditolak)
                                </span>
                                <span class="text-[11px] text-slate-400 block mt-0.5">
                                    Diblokir total dari delivery.
                                </span>
                            </div>
                        </label>

                        <!-- REWORK -->
                        <label 
                            class="p-3.5 rounded-xl border flex items-start gap-3 cursor-pointer transition-all"
                            :class="result === 'REWORK' ? 'bg-cyan-950/50 border-cyan-500/80 shadow-md ring-1 ring-cyan-500/30' : 'bg-slate-950/60 border-slate-800 hover:border-slate-700'"
                        >
                            <input type="radio" name="result" value="REWORK" x-model="result" class="mt-0.5 text-cyan-500 focus:ring-cyan-500">
                            <div>
                                <span class="font-bold text-sm block" :class="result === 'REWORK' ? 'text-cyan-300' : 'text-slate-300'">
                                    REWORK (Rajut Ulang)
                                </span>
                                <span class="text-[11px] text-slate-400 block mt-0.5">
                                    Perlu penanganan ulang.
                                </span>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="space-y-3">
                    <button 
                        type="submit" 
                        class="w-full py-3.5 px-4 rounded-xl font-bold text-xs uppercase tracking-wider transition-all duration-200 flex items-center justify-center gap-2 shadow-lg bg-amber-500 hover:bg-amber-400 text-slate-950 cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan Perubahan QC</span>
                    </button>

                    <a 
                        href="{{ route('quality-controls.show', $qualityControl) }}" 
                        class="w-full py-2.5 px-4 rounded-xl bg-slate-950 border border-slate-800 hover:bg-slate-800 text-slate-400 hover:text-white text-xs font-semibold text-center block transition-all"
                    >
                        Batalkan
                    </a>
                </div>

            </div>

        </div>
    </form>
</div>
@endsection
