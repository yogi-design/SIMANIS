@extends('layouts.app')

@section('title', 'Ubah Kontrabon ' . $contractBon->contract_bon_number . ' - SIMANIS')

@section('content')
<div 
    x-data="{
        periodStart: '{{ old('period_start', $contractBon->period_start?->format('Y-m-d')) }}',
        periodEnd: '{{ old('period_end', $contractBon->period_end?->format('Y-m-d')) }}',
        status: '{{ old('status', $contractBon->status) }}',
        notes: `{{ old('notes', $contractBon->notes ?? '') }}`,
        
        rollsList: @js($billableRolls->map(fn($r) => [
            'id' => $r->id,
            'roll_number' => $r->roll_number,
            'weight_kg' => (float) $r->weight_kg,
            'tariff_per_kg' => (float) ($r->orderItem?->tariff_per_kg ?? 0),
            'amount' => round((float) $r->weight_kg * (float) ($r->orderItem?->tariff_per_kg ?? 0), 2),
            'delivery_number' => $r->deliveryDetail?->delivery?->delivery_number ?? '-',
            'delivery_date' => $r->deliveryDetail?->delivery?->delivery_date?->format('d/m/Y') ?? '-',
            'order_number' => $r->order?->order_number ?? '-',
            'grammage' => ($r->orderItem?->grammage?->value_gram ?? 0) . ' gr',
            'yarn' => $r->orderItem?->yarn?->yarn_name ?? '-',
        ])),
        selectedRolls: @js(array_map('intval', old('rolls', $selectedRollIds))),

        toggleRoll(id) {
            const numId = parseInt(id);
            const idx = this.selectedRolls.indexOf(numId);
            if (idx > -1) {
                this.selectedRolls.splice(idx, 1);
            } else {
                this.selectedRolls.push(numId);
            }
        },

        toggleSelectAll() {
            if (this.isAllSelected()) {
                this.selectedRolls = [];
            } else {
                this.selectedRolls = this.rollsList.map(r => parseInt(r.id));
            }
        },

        isAllSelected() {
            if (this.rollsList.length === 0) return false;
            return this.rollsList.every(r => this.selectedRolls.includes(parseInt(r.id)));
        },

        isRollSelected(id) {
            return this.selectedRolls.includes(parseInt(id));
        },

        getTotalWeight() {
            const sum = this.rollsList
                .filter(r => this.selectedRolls.includes(parseInt(r.id)))
                .reduce((total, r) => total + parseFloat(r.weight_kg), 0);
            return sum.toFixed(2);
        },

        getTotalAmount() {
            const sum = this.rollsList
                .filter(r => this.selectedRolls.includes(parseInt(r.id)))
                .reduce((total, r) => total + parseFloat(r.amount), 0);
            return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(sum);
        }
    }"
    class="space-y-6 max-w-6xl mx-auto"
>
    <!-- Header Navigation -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('contract-bons.show', $contractBon) }}" class="text-xs font-semibold text-slate-400 hover:text-teal-400 transition-colors flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Batal & Kembali ke Detail
                </a>
                <span class="text-slate-600">•</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20">
                    EDIT DRAFT KONTRABON
                </span>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight mt-1 flex items-center gap-2 font-mono">
                Ubah Kontrabon {{ $contractBon->contract_bon_number }}
            </h1>
            <p class="text-sm text-slate-400 mt-0.5">
                Sesuaikan periode tagihan atau pilih/hapus roll yang ditagihkan kepada pelanggan.
            </p>
        </div>

        <div class="px-4 py-2.5 rounded-2xl bg-slate-900/90 border border-amber-500/30 text-right">
            <span class="text-[10px] uppercase font-mono tracking-wider text-slate-400 block">Status Saat Ini:</span>
            <span class="text-sm font-mono font-bold text-amber-400 tracking-wider">{{ $contractBon->status_label }}</span>
        </div>
    </div>

    <!-- Alert Notifications -->
    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-300 text-xs flex items-center gap-2">
            <svg class="w-5 h-5 shrink-0 text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-300 text-xs space-y-1">
            <div class="font-bold">Mohon perbaiki kesalahan berikut:</div>
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Main Edit Form -->
    <form action="{{ route('contract-bons.update', $contractBon) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- Left Col: Form Metadata (1 Col) -->
            <div class="space-y-6">
                
                <!-- Customer (Locked) -->
                <div class="p-6 rounded-2xl bg-slate-900/80 border border-slate-800 backdrop-blur-md space-y-4">
                    <div class="flex items-center gap-2 border-b border-slate-800 pb-3">
                        <span class="w-6 h-6 rounded-md bg-teal-500/20 text-teal-400 text-xs font-mono font-bold flex items-center justify-center">1</span>
                        <h2 class="text-sm font-semibold text-white">Pelanggan (Terkunci)</h2>
                    </div>

                    <div>
                        <span class="text-[10px] uppercase font-mono text-slate-400 block">Nama Pelanggan</span>
                        <div class="font-bold text-white text-base mt-0.5">
                            {{ $contractBon->customer?->customer_name ?? '-' }}
                        </div>
                        <div class="text-xs font-mono text-slate-400">{{ $contractBon->customer?->customer_code ?? '-' }}</div>
                        <div class="text-xs text-slate-300 mt-1">{{ $contractBon->customer?->address ?? '' }}</div>
                    </div>
                </div>

                <!-- Parameters Card -->
                <div class="p-6 rounded-2xl bg-slate-900/80 border border-slate-800 backdrop-blur-md space-y-4">
                    <div class="flex items-center gap-2 border-b border-slate-800 pb-3">
                        <span class="w-6 h-6 rounded-md bg-amber-500/20 text-amber-400 text-xs font-mono font-bold flex items-center justify-center">2</span>
                        <h2 class="text-sm font-semibold text-white">Periode & Keterangan</h2>
                    </div>

                    <!-- Period Start -->
                    <div @date-changed="periodStart = $event.detail.isoDate">
                        <x-date-picker 
                            name="period_start" 
                            id="period_start" 
                            value="{{ old('period_start', $contractBon->period_start?->format('Y-m-d')) }}" 
                            label="Periode Pengiriman Awal" 
                            placeholder="DD/MM/YYYY" 
                            required 
                        />
                    </div>

                    <!-- Period End -->
                    <div @date-changed="periodEnd = $event.detail.isoDate">
                        <x-date-picker 
                            name="period_end" 
                            id="period_end" 
                            value="{{ old('period_end', $contractBon->period_end?->format('Y-m-d')) }}" 
                            label="Periode Pengiriman Akhir" 
                            placeholder="DD/MM/YYYY" 
                            required 
                        />
                    </div>

                    <!-- Status Dokumen -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-medium text-slate-300">
                            Status Dokumen
                        </label>
                        <select 
                            name="status" 
                            x-model="status" 
                            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-teal-500 transition-colors font-mono"
                        >
                            <option value="DRAFT">DRAFT (Penyusunan Tagihan)</option>
                            <option value="REVIEW">REVIEW (Ajukan untuk Verifikasi)</option>
                        </select>
                    </div>

                    <!-- Catatan / Keterangan -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-medium text-slate-300">Catatan Kontrabon</label>
                        <textarea 
                            name="notes" 
                            x-model="notes" 
                            rows="2" 
                            placeholder="Catatan penagihan, tempo..."
                            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-teal-500 transition-colors"
                        ></textarea>
                    </div>
                </div>

                <!-- Live Summary Card -->
                <div class="p-5 rounded-2xl bg-gradient-to-br from-slate-900 to-slate-950 border border-amber-500/30 shadow-xl space-y-3">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-2">
                        <span class="text-[11px] font-mono uppercase tracking-wider text-amber-400 font-bold">Ringkasan Tagihan</span>
                        <span class="text-xs text-slate-400 font-mono">Live Counter</span>
                    </div>

                    <div class="space-y-2 pt-1">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-slate-400">Total Roll Terpilih:</span>
                            <span class="font-mono font-bold text-white text-sm">
                                <span x-text="selectedRolls.length">0</span> roll
                            </span>
                        </div>

                        <div class="flex items-center justify-between text-xs">
                            <span class="text-slate-400">Total Berat Bersih (kg):</span>
                            <span class="font-mono font-bold text-slate-200 text-sm">
                                <span x-text="getTotalWeight()">0.00</span> kg
                            </span>
                        </div>

                        <div class="pt-2 border-t border-slate-800 flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase text-slate-300">Total Nilai Tagihan:</span>
                            <span class="font-mono font-bold text-emerald-400 text-base" x-text="getTotalAmount()">
                                Rp 0
                            </span>
                        </div>
                    </div>

                    <div class="pt-3">
                        <button 
                            type="submit" 
                            :disabled="selectedRolls.length === 0"
                            class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-amber-500 to-teal-500 hover:from-amber-400 hover:to-teal-400 text-slate-950 font-bold text-xs uppercase tracking-wider shadow-lg shadow-amber-950/50 transition-all flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Simpan Perubahan Kontrabon</span>
                        </button>
                    </div>
                </div>

            </div>

            <!-- Right Col: Billable Rolls Table (2 Cols) -->
            <div class="lg:col-span-2 space-y-4">
                <div class="p-6 rounded-2xl bg-slate-900/80 border border-slate-800 backdrop-blur-md space-y-4">
                    
                    <!-- Table Header & Select All -->
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-800 pb-4">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-md bg-amber-500/20 text-amber-400 text-xs font-mono font-bold flex items-center justify-center">3</span>
                            <div>
                                <h2 class="text-sm font-semibold text-white">Daftar Roll Muatan yang Ditagihkan</h2>
                                <p class="text-xs text-slate-400">Pilih atau hapus centang roll yang ditagihkan dalam kontrabon ini</p>
                            </div>
                        </div>

                        <!-- Select All / Deselect Controls -->
                        <div class="flex items-center gap-3">
                            <template x-if="rollsList.length > 0">
                                <button 
                                    type="button" 
                                    @click="toggleSelectAll()" 
                                    class="text-xs font-semibold px-3 py-1.5 rounded-lg border transition-colors flex items-center gap-1.5"
                                    :class="isAllSelected() ? 'bg-teal-500/20 text-teal-300 border-teal-500/40' : 'bg-slate-800 text-slate-300 border-slate-700 hover:bg-slate-700'"
                                >
                                    <span x-text="isAllSelected() ? 'Batal Pilih Semua' : 'Pilih Semua Roll'"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Rolls Table -->
                    <div class="overflow-x-auto rounded-xl border border-slate-800">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="bg-slate-950/70 border-b border-slate-800 font-mono text-[11px] text-slate-400 uppercase tracking-wider">
                                    <th class="py-3 px-3 text-center w-12">Pilih</th>
                                    <th class="py-3 px-3">Surat Jalan</th>
                                    <th class="py-3 px-3">Nomor Roll</th>
                                    <th class="py-3 px-3">Kain & Order</th>
                                    <th class="py-3 px-3 text-right">Berat (Kg)</th>
                                    <th class="py-3 px-3 text-right">Tarif (Rp)</th>
                                    <th class="py-3 px-3 text-right">Jumlah (Rp)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60 text-slate-300">
                                <template x-for="roll in rollsList" :key="roll.id">
                                    <tr 
                                        @click="toggleRoll(roll.id)" 
                                        class="cursor-pointer transition-colors"
                                        :class="isRollSelected(roll.id) ? 'bg-amber-500/10 hover:bg-amber-500/15' : 'hover:bg-slate-800/40'"
                                    >
                                        <!-- Checkbox -->
                                        <td class="py-2.5 px-3 text-center" @click.stop>
                                            <input 
                                                type="checkbox" 
                                                name="rolls[]" 
                                                :value="roll.id"
                                                :checked="isRollSelected(roll.id)"
                                                @change="toggleRoll(roll.id)"
                                                class="w-4 h-4 rounded text-teal-500 bg-slate-950 border-slate-700 focus:ring-teal-500 focus:ring-offset-slate-900 cursor-pointer"
                                            >
                                        </td>

                                        <!-- Delivery Reference -->
                                        <td class="py-2.5 px-3 font-mono">
                                            <span class="text-teal-400 font-semibold" x-text="roll.delivery_number"></span>
                                            <div class="text-[10px] text-slate-500" x-text="roll.delivery_date"></div>
                                        </td>

                                        <!-- Roll Number -->
                                        <td class="py-2.5 px-3">
                                            <span class="font-mono font-bold text-white" x-text="roll.roll_number"></span>
                                        </td>

                                        <!-- Kain & Order -->
                                        <td class="py-2.5 px-3">
                                            <div class="text-slate-200" x-text="roll.grammage"></div>
                                            <div class="text-[10px] text-slate-400 font-mono" x-text="`Ref: ${roll.order_number}`"></div>
                                        </td>

                                        <!-- Berat (Kg) -->
                                        <td class="py-2.5 px-3 text-right font-mono font-semibold text-slate-200">
                                            <span x-text="parseFloat(roll.weight_kg).toFixed(2)"></span> kg
                                        </td>

                                        <!-- Tarif / Kg -->
                                        <td class="py-2.5 px-3 text-right font-mono text-slate-400">
                                            Rp <span x-text="new Intl.NumberFormat('id-ID').format(roll.tariff_per_kg)"></span>
                                        </td>

                                        <!-- Amount = Weight * Tariff -->
                                        <td class="py-2.5 px-3 text-right font-mono font-bold text-emerald-400">
                                            Rp <span x-text="new Intl.NumberFormat('id-ID').format(roll.amount)"></span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot>
                                <tr class="bg-slate-950/80 border-t border-slate-800 font-mono text-xs">
                                    <td colspan="4" class="py-3 px-3 text-right font-bold text-slate-300 uppercase">
                                        Total Ditagihkan (<span x-text="selectedRolls.length"></span> Roll):
                                    </td>
                                    <td class="py-3 px-3 text-right font-bold text-slate-200">
                                        <span x-text="getTotalWeight()">0.00</span> kg
                                    </td>
                                    <td class="py-3 px-3"></td>
                                    <td class="py-3 px-3 text-right font-bold text-emerald-400 text-sm">
                                        <span x-text="getTotalAmount()">Rp 0</span>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                </div>
            </div>

        </div>
    </form>

</div>
@endsection
