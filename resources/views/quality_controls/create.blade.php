@extends('layouts.app')

@section('title', 'Form Inspeksi Quality Control - SIMANIS')

@section('content')
<div 
    x-data="{
        rollId: '{{ old('roll_id', $selectedRollId) }}',
        qcDate: '{{ old('qc_date', now()->format('Y-m-d\TH:i')) }}',
        qcBy: '{{ old('qc_by', auth()->id()) }}',
        holeCount: '{{ old('hole_count', 0) }}',
        brokenNeedleLength: '{{ old('broken_needle_length', '0.00') }}',
        result: '{{ old('result', 'PASS') }}',
        notes: `{{ old('notes', '') }}`,

        rollData: {
            roll_number: '{{ $selectedRoll?->roll_number ?? '-' }}',
            weight_kg: '{{ number_format($selectedRoll?->weight_kg ?? 0, 2) }}',
            order_number: '{{ $selectedRoll?->order?->order_number ?? '-' }}',
            customer_name: '{{ $selectedRoll?->order?->customer?->customer_name ?? '-' }}',
            machine_code: '{{ $selectedRoll?->machine?->machine_code ?? '-' }}',
            machine_name: '{{ $selectedRoll?->machine?->machine_name ?? '-' }}',
            shift_name: '{{ $selectedRoll?->shift?->shift_name ?? '-' }}',
            operator_name: '{{ $selectedRoll?->operator?->employee_name ?? 'Belum Ditentukan' }}',
            grammage: '{{ ($selectedRoll?->orderItem?->grammage?->value_gram ?? 0) . ' gr' }}',
            yarn: '{{ $selectedRoll?->orderItem?->yarn?->yarn_name ?? 'Bebas' }}',
            production_date: '{{ $selectedRoll?->production_datetime?->format('d/m/Y H:i') ?? '-' }}'
        },

        isLoadingRoll: false,

        onRollChange() {
            if (!this.rollId) return;
            this.isLoadingRoll = true;
            fetch(`{{ url('quality-controls/rolls') }}/${this.rollId}/details`)
                .then(res => res.json())
                .then(data => {
                    this.rollData = data;
                    this.isLoadingRoll = false;
                })
                .catch(() => {
                    this.isLoadingRoll = false;
                });
        }
    }"
    class="space-y-6 max-w-5xl mx-auto"
>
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
                    INSPEKSI MUTU
                </span>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight mt-1 flex items-center gap-2">
                <svg class="w-7 h-7 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                Pemeriksaan Quality Control (QC Roll)
            </h1>
            <p class="text-sm text-slate-400 mt-0.5">
                Pengujian cacat kain (lubang & garis jarum patah) untuk menentukan kelayakan pengiriman pesanan customer.
            </p>
        </div>
    </div>

    <!-- Form Section -->
    <form action="{{ route('quality-controls.store') }}" method="POST" class="space-y-6">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Left: Roll Specification & Locked Information (2 cols) -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Roll Picker Card -->
                <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-md space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-md bg-teal-500/20 text-teal-400 text-xs font-mono font-bold flex items-center justify-center">1</span>
                            <h2 class="text-base font-semibold text-white">Pilih Roll Produksi</h2>
                        </div>
                        <span class="text-xs text-amber-400 font-mono">QC Hanya untuk Production Roll</span>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-medium text-slate-300">
                            Pilih Roll Kain yang Diinspeksi <span class="text-rose-400">*</span>
                        </label>
                        <select 
                            name="roll_id" 
                            x-model="rollId" 
                            @change="onRollChange()"
                            required
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 hover:border-teal-500 text-white text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/40 focus:border-teal-500 transition-all font-mono font-bold"
                        >
                            <option value="">-- PILIH NOMOR ROLL --</option>
                            @foreach($candidateRolls as $cr)
                                <option value="{{ $cr->id }}" {{ $selectedRollId == $cr->id ? 'selected' : '' }}>
                                    {{ $cr->roll_number }} — {{ number_format($cr->weight_kg, 2) }} kg ({{ $cr->order?->customer?->customer_name }} • Mesin {{ $cr->machine?->machine_code }})
                                </option>
                            @endforeach
                        </select>
                        @error('roll_id')
                            <p class="text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Locked Roll Specs Preview -->
                    <div class="p-4 rounded-xl bg-slate-950/80 border border-slate-800/80 space-y-3 text-xs">
                        <div class="text-[11px] font-mono text-teal-400 font-bold uppercase tracking-wider flex items-center justify-between">
                            <span>Spesifikasi Terkunci dari Roll:</span>
                            <span class="text-slate-400 font-normal">Waktu Timbang: <strong class="text-slate-200" x-text="rollData.production_date"></strong></span>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div class="p-2.5 rounded-lg bg-slate-900 border border-slate-800">
                                <span class="text-slate-500 block text-[10px]">Berat Roll</span>
                                <span class="text-base font-black font-mono text-teal-300">
                                    <span x-text="rollData.weight_kg"></span> kg
                                </span>
                            </div>
                            <div class="p-2.5 rounded-lg bg-slate-900 border border-slate-800">
                                <span class="text-slate-500 block text-[10px]">Customer</span>
                                <span class="font-bold text-white truncate block" x-text="rollData.customer_name"></span>
                            </div>
                            <div class="p-2.5 rounded-lg bg-slate-900 border border-slate-800">
                                <span class="text-slate-500 block text-[10px]">Nomor Order</span>
                                <span class="font-mono font-bold text-slate-200" x-text="rollData.order_number"></span>
                            </div>
                            <div class="p-2.5 rounded-lg bg-slate-900 border border-slate-800">
                                <span class="text-slate-500 block text-[10px]">Mesin & Shift</span>
                                <span class="font-mono text-amber-300 font-bold" x-text="rollData.machine_code"></span>
                                <span class="text-[10px] text-slate-400 block" x-text="rollData.shift_name"></span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 pt-1">
                            <div class="p-2 rounded-lg bg-slate-900/60 border border-slate-800">
                                <span class="text-slate-500 block text-[10px]">Gramasi Kain:</span>
                                <span class="font-semibold text-slate-200" x-text="rollData.grammage"></span>
                            </div>
                            <div class="p-2 rounded-lg bg-slate-900/60 border border-slate-800">
                                <span class="text-slate-500 block text-[10px]">Spesifikasi Benang:</span>
                                <span class="font-semibold text-slate-200" x-text="rollData.yarn"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Defect Metrics & Physical Inspection Card -->
                <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-md space-y-4">
                    <div class="flex items-center gap-2 border-b border-slate-800 pb-3">
                        <span class="w-6 h-6 rounded-md bg-teal-500/20 text-teal-400 text-xs font-mono font-bold flex items-center justify-center">2</span>
                        <h2 class="text-base font-semibold text-white">Parameter Pengujian Cacat Kain</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Hole Count -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-medium text-slate-300">
                                Jumlah Lubang / Bolong (Hole Count) <span class="text-rose-400">*</span>
                            </label>
                            <div class="relative">
                                <input 
                                    type="number" 
                                    name="hole_count" 
                                    min="0"
                                    x-model="holeCount" 
                                    required
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white font-mono text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500"
                                >
                                <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-mono text-slate-500">
                                    Titik
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500">Masukkan 0 jika kain mulus tanpa cacat lubang.</p>
                            @error('hole_count')
                                <p class="text-xs text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Broken Needle Length -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-medium text-slate-300">
                                Panjang Garis Jarum Patah (Broken Needle Length) <span class="text-rose-400">*</span>
                            </label>
                            <div class="relative">
                                <input 
                                    type="number" 
                                    step="0.01" 
                                    min="0"
                                    name="broken_needle_length" 
                                    x-model="brokenNeedleLength" 
                                    required
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white font-mono text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500"
                                >
                                <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-mono text-slate-500">
                                    CM
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500">Panjang akumulasi garis akibat jarum patah (cm).</p>
                            @error('broken_needle_length')
                                <p class="text-xs text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- QC Date & Inspector -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                        <div class="space-y-1.5">
                            <label class="block text-xs font-medium text-slate-300">
                                Tanggal & Jam Pemeriksaan QC <span class="text-rose-400">*</span>
                            </label>
                            <input 
                                type="datetime-local" 
                                name="qc_date" 
                                x-model="qcDate" 
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white font-mono text-xs focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500"
                            >
                            @error('qc_date')
                                <p class="text-xs text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-xs font-medium text-slate-300">
                                Petugas Pemeriksa QC (Inspector)
                            </label>
                            <select 
                                name="qc_by" 
                                x-model="qcBy"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500"
                            >
                                @foreach($inspectors as $ins)
                                    <option value="{{ $ins->id }}" {{ auth()->id() == $ins->id ? 'selected' : '' }}>
                                        {{ $ins->name }} ({{ $ins->username }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Notes -->
                    <div class="space-y-1.5 pt-2">
                        <label class="block text-xs font-medium text-slate-300">
                            Catatan Khusus Mutu Kain / Rekomendasi
                        </label>
                        <textarea 
                            name="notes" 
                            rows="3" 
                            x-model="notes"
                            placeholder="Catatan hasil perabaan kain, gramasi aktual timbangan, atau rekomendasi..."
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 resize-none"
                        ></textarea>
                    </div>
                </div>

            </div>

            <!-- Right: Decision & Delivery Rule Notice (1 col) -->
            <div class="space-y-6">
                
                <!-- Decision Result Radio Selection -->
                <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-md space-y-4">
                    <div class="flex items-center gap-2 border-b border-slate-800 pb-3">
                        <span class="w-6 h-6 rounded-md bg-teal-500/20 text-teal-400 text-xs font-mono font-bold flex items-center justify-center">3</span>
                        <h2 class="text-base font-semibold text-white">Keputusan Mutu (Result)</h2>
                    </div>

                    <div class="space-y-2.5">
                        <!-- PASS -->
                        <label 
                            class="p-3.5 rounded-xl border flex items-start gap-3 cursor-pointer transition-all"
                            :class="result === 'PASS' ? 'bg-emerald-950/50 border-emerald-500/80 shadow-md shadow-emerald-950/30 ring-1 ring-emerald-500/30' : 'bg-slate-950/60 border-slate-800 hover:border-slate-700'"
                        >
                            <input type="radio" name="result" value="PASS" x-model="result" class="mt-0.5 text-emerald-500 focus:ring-emerald-500">
                            <div>
                                <span class="font-bold text-sm block" :class="result === 'PASS' ? 'text-emerald-300' : 'text-slate-300'">
                                    PASS (Lolos Mutu)
                                </span>
                                <span class="text-[11px] text-slate-400 block mt-0.5">
                                    Kain memenuhi standar mutu. <strong>DAPAT DIPILIH UNTUK DELIVERY</strong>.
                                </span>
                            </div>
                        </label>

                        <!-- HOLD -->
                        <label 
                            class="p-3.5 rounded-xl border flex items-start gap-3 cursor-pointer transition-all"
                            :class="result === 'HOLD' ? 'bg-amber-950/50 border-amber-500/80 shadow-md shadow-amber-950/30 ring-1 ring-amber-500/30' : 'bg-slate-950/60 border-slate-800 hover:border-slate-700'"
                        >
                            <input type="radio" name="result" value="HOLD" x-model="result" class="mt-0.5 text-amber-500 focus:ring-amber-500">
                            <div>
                                <span class="font-bold text-sm block" :class="result === 'HOLD' ? 'text-amber-300' : 'text-slate-300'">
                                    HOLD (Karantina)
                                </span>
                                <span class="text-[11px] text-slate-400 block mt-0.5">
                                    Menunggu evaluasi teknis. <strong>TIDAK BOLEH MASUK DELIVERY</strong>.
                                </span>
                            </div>
                        </label>

                        <!-- REJECT -->
                        <label 
                            class="p-3.5 rounded-xl border flex items-start gap-3 cursor-pointer transition-all"
                            :class="result === 'REJECT' ? 'bg-rose-950/50 border-rose-500/80 shadow-md shadow-rose-950/30 ring-1 ring-rose-500/30' : 'bg-slate-950/60 border-slate-800 hover:border-slate-700'"
                        >
                            <input type="radio" name="result" value="REJECT" x-model="result" class="mt-0.5 text-rose-500 focus:ring-rose-500">
                            <div>
                                <span class="font-bold text-sm block" :class="result === 'REJECT' ? 'text-rose-300' : 'text-slate-300'">
                                    REJECT (Ditolak)
                                </span>
                                <span class="text-[11px] text-slate-400 block mt-0.5">
                                    Cacat parah tidak memenuhi syarat. <strong>DIBLOKIR TOTAL DARI DELIVERY</strong>.
                                </span>
                            </div>
                        </label>

                        <!-- REWORK -->
                        <label 
                            class="p-3.5 rounded-xl border flex items-start gap-3 cursor-pointer transition-all"
                            :class="result === 'REWORK' ? 'bg-cyan-950/50 border-cyan-500/80 shadow-md shadow-cyan-950/30 ring-1 ring-cyan-500/30' : 'bg-slate-950/60 border-slate-800 hover:border-slate-700'"
                        >
                            <input type="radio" name="result" value="REWORK" x-model="result" class="mt-0.5 text-cyan-500 focus:ring-cyan-500">
                            <div>
                                <span class="font-bold text-sm block" :class="result === 'REWORK' ? 'text-cyan-300' : 'text-slate-300'">
                                    REWORK (Penanganan Ulang)
                                </span>
                                <span class="text-[11px] text-slate-400 block mt-0.5">
                                    Perlu perbaikan atau rajut ulang. <strong>TIDAK BOLEH MASUK DELIVERY NORMAL</strong>.
                                </span>
                            </div>
                        </label>
                    </div>

                    @error('result')
                        <p class="text-xs text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Business Rule Callout -->
                <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800 text-xs space-y-2">
                    <div class="flex items-center gap-2 font-bold text-white">
                        <svg class="w-4 h-4 text-amber-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <span>Aturan Integritas Pengiriman:</span>
                    </div>
                    <p class="text-slate-400 leading-relaxed text-[11px]">
                        Sistem SIMANIS mengunci integritas delivery. Hanya roll yang berstatus <span class="text-emerald-400 font-bold">PASS</span> yang akan muncul pada pemilihan surat jalan pengiriman (Delivery).
                    </p>
                </div>

                <!-- Submit Button -->
                <div class="space-y-3">
                    <button 
                        type="submit" 
                        :disabled="!rollId"
                        class="w-full py-3.5 px-4 rounded-xl font-bold text-xs uppercase tracking-wider transition-all duration-200 flex items-center justify-center gap-2 shadow-lg"
                        :class="rollId ? 'bg-gradient-to-r from-teal-500 to-emerald-600 hover:from-teal-400 hover:to-emerald-500 text-slate-950 shadow-teal-500/25 cursor-pointer' : 'bg-slate-800 text-slate-500 border border-slate-700 cursor-not-allowed'"
                    >
                        <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan Keputusan QC</span>
                    </button>

                    <a 
                        href="{{ route('quality-controls.index') }}" 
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
