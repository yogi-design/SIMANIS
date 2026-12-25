@extends('layouts.app')

@section('title', 'Ubah Rencana Produksi ' . $productionPlan->plan_number . ' - SIMANIS')

@section('content')
<div 
    x-data="{
        planId: '{{ $productionPlan->id }}',
        orderId: '{{ old('order_id', $productionPlan->order_id) }}',
        orderItemId: '{{ old('order_item_id', $productionPlan->order_item_id) }}',
        machineId: '{{ old('machine_id', $productionPlan->machine_id) }}',
        shiftId: '{{ old('shift_id', $productionPlan->shift_id) }}',
        operatorId: '{{ old('operator_id', $productionPlan->operator_id) }}',
        yarnBatchId: '{{ old('yarn_batch_id', $productionPlan->yarn_batch_id) }}',
        plannedDate: '{{ old('planned_date', $productionPlan->planned_date?->format('Y-m-d')) }}',
        plannedWeightKg: '{{ old('planned_weight_kg', $productionPlan->planned_weight_kg) }}',
        notes: `{{ old('notes', $productionPlan->notes) }}`,

        itemsList: [],
        selectedItem: null,
        isLoadingItems: false,

        // Konflik Jadwal
        isCheckingConflict: false,
        conflictDetected: false,
        conflictMessage: '',
        conflictPlanNumber: '',

        onOrderChange() {
            this.selectedItem = null;
            this.itemsList = [];
            if (!this.orderId) return;

            this.isLoadingItems = true;
            fetch(`{{ url('production-plans/orders') }}/${this.orderId}/items`)
                .then(res => res.json())
                .then(data => {
                    this.itemsList = data;
                    this.isLoadingItems = false;
                    this.selectedItem = this.itemsList.find(i => String(i.id) === String(this.orderItemId)) || null;
                })
                .catch(() => {
                    this.isLoadingItems = false;
                });
        },

        onOrderItemChange() {
            this.selectedItem = this.itemsList.find(i => String(i.id) === String(this.orderItemId)) || null;
        },

        checkScheduleConflict() {
            if (!this.plannedDate || !this.machineId || !this.shiftId) {
                this.conflictDetected = false;
                this.conflictMessage = '';
                this.conflictPlanNumber = '';
                return;
            }

            this.isCheckingConflict = true;
            const url = `{{ route('production-plans.check-conflict') }}?date=${this.plannedDate}&machine_id=${this.machineId}&shift_id=${this.shiftId}&exclude_id=${this.planId}`;
            
            fetch(url)
                .then(res => res.json())
                .then(data => {
                    this.isCheckingConflict = false;
                    this.conflictDetected = data.conflict;
                    if (data.conflict) {
                        this.conflictPlanNumber = data.plan_number;
                        this.conflictMessage = data.message;
                    } else {
                        this.conflictPlanNumber = '';
                        this.conflictMessage = '';
                    }
                })
                .catch(() => {
                    this.isCheckingConflict = false;
                });
        }
    }"
    x-init="
        if (orderId) onOrderChange();
        $watch('plannedDate', () => checkScheduleConflict());
        $watch('machineId', () => checkScheduleConflict());
        $watch('shiftId', () => checkScheduleConflict());
        checkScheduleConflict();
    "
    class="space-y-6 max-w-5xl mx-auto"
>
    <!-- Header Navigation -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('production-plans.show', $productionPlan) }}" class="text-xs font-semibold text-slate-400 hover:text-teal-400 transition-colors flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Kembali ke Detail Plan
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
                Ubah Rencana Produksi (Edit Plan)
            </h1>
            <p class="text-sm text-slate-400 mt-0.5">
                Perbarui parameter alokasi mesin, shift, operator, atau target berat sebelum proses rajut berlangsung.
            </p>
        </div>

        <!-- Plan Number Badge -->
        <div class="p-3 px-4 rounded-xl bg-slate-900/80 border border-slate-800 text-right">
            <div class="text-[10px] font-mono uppercase tracking-wider text-slate-400">Nomor Plan:</div>
            <div class="text-base font-mono font-bold text-amber-300">
                {{ $productionPlan->plan_number }}
            </div>
            <div class="text-[11px] text-slate-500">Status Saat Ini: {{ $productionPlan->status_label }}</div>
        </div>
    </div>

    <!-- Collision Warning Banner (Reactive Alpine) -->
    <div 
        x-show="conflictDetected" 
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-cloak
        class="p-4 rounded-xl bg-red-950/40 border border-red-500/50 flex items-start gap-3 shadow-lg shadow-red-950/20"
    >
        <div class="p-2 rounded-lg bg-red-500/20 text-red-400 shrink-0">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
        </div>
        <div class="space-y-1">
            <h4 class="text-sm font-bold text-red-200">
                Peringatan Bentrok Jadwal Mesin (Collision Detected)!
            </h4>
            <p class="text-xs text-red-300" x-text="conflictMessage"></p>
            <p class="text-[11px] text-red-400/90 font-medium">
                Satu mesin tidak dapat dijadwalkan pada waktu/shift yang sama. Silakan sesuaikan pilihan mesin, shift, atau tanggal.
            </p>
        </div>
    </div>

    <!-- Form Body -->
    <form action="{{ route('production-plans.update', $productionPlan) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Left Column: Order & Item Selection (2 Cols) -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Section 1: Order Maklon & Item -->
                <div class="bg-slate-900/60 backdrop-blur-md rounded-2xl border border-slate-800/80 p-6 space-y-5">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-md bg-amber-500/20 text-amber-400 text-xs font-mono font-bold flex items-center justify-center">1</span>
                            <h2 class="text-base font-semibold text-white">Sumber Order & Kain</h2>
                        </div>
                        <span class="text-xs text-slate-400">Order Terkait</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Order Selection -->
                        <div class="md:col-span-2 space-y-1.5">
                            <label class="block text-xs font-medium text-slate-300">
                                Pilih Order Maklon <span class="text-rose-400">*</span>
                            </label>
                            <select 
                                name="order_id" 
                                x-model="orderId" 
                                @change="onOrderChange()"
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 transition-all"
                            >
                                <option value="">-- Pilih Order Pelanggan --</option>
                                @foreach($orders as $o)
                                    <option value="{{ $o->id }}">
                                        {{ $o->order_number }} — {{ $o->customer?->customer_name }} ({{ $o->status }})
                                    </option>
                                @endforeach
                            </select>
                            @error('order_id')
                                <p class="text-xs text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Order Item Selection -->
                        <div class="md:col-span-2 space-y-1.5">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-medium text-slate-300">
                                    Pilih Item Pesanan Kain <span class="text-rose-400">*</span>
                                </label>
                                <span x-show="isLoadingItems" class="text-[11px] text-amber-400 animate-pulse" x-cloak>
                                    Memuat rincian item...
                                </span>
                            </div>
                            <select 
                                name="order_item_id" 
                                x-model="orderItemId" 
                                @change="onOrderItemChange()"
                                required
                                :disabled="!orderId || isLoadingItems"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 disabled:opacity-50 transition-all"
                            >
                                <option value="">-- Pilih Item Kain --</option>
                                <template x-for="item in itemsList" :key="item.id">
                                    <option :value="item.id" x-text="`${item.item_number}: ${item.grammage_name} | Benang: ${item.yarn_name} | Target: ${item.target_kg} kg`"></option>
                                </template>
                            </select>
                            @error('order_item_id')
                                <p class="text-xs text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Section 2: Machine, Shift & Schedule -->
                <div class="bg-slate-900/60 backdrop-blur-md rounded-2xl border border-slate-800/80 p-6 space-y-5">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-md bg-amber-500/20 text-amber-400 text-xs font-mono font-bold flex items-center justify-center">2</span>
                            <h2 class="text-base font-semibold text-white">Jadwal & Alokasi Mesin</h2>
                        </div>
                        <span class="text-xs text-amber-400 font-medium">Validasi Anti-Bentrok Aktif</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <!-- Planned Date -->
                        <div class="space-y-1.5" @date-changed="plannedDate = $event.detail.isoDate">
                            <x-date-picker 
                                name="planned_date" 
                                id="planned_date" 
                                value="{{ old('planned_date', $productionPlan->planned_date?->format('Y-m-d')) }}" 
                                label="Tanggal Produksi" 
                                placeholder="DD/MM/YYYY" 
                                required 
                            />
                            @error('planned_date')
                                <p class="text-xs text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Machine Selection -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-medium text-slate-300">
                                Mesin Rajut <span class="text-rose-400">*</span>
                            </label>
                            <select 
                                name="machine_id" 
                                x-model="machineId" 
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 transition-all"
                            >
                                <option value="">-- Pilih Mesin --</option>
                                @foreach($machines as $m)
                                    <option value="{{ $m->id }}">
                                        {{ $m->machine_code }} ({{ $m->machine_name }} • Kap: {{ number_format($m->capacity_kg_day, 0) }} kg/hr)
                                    </option>
                                @endforeach
                            </select>
                            @error('machine_id')
                                <p class="text-xs text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Shift Selection -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-medium text-slate-300">
                                Shift Kerja <span class="text-rose-400">*</span>
                            </label>
                            <select 
                                name="shift_id" 
                                x-model="shiftId" 
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 transition-all"
                            >
                                <option value="">-- Pilih Shift --</option>
                                @foreach($shifts as $s)
                                    <option value="{{ $s->id }}">
                                        {{ $s->shift_name }} ({{ substr($s->start_time, 0, 5) }} - {{ substr($s->end_time, 0, 5) }})
                                    </option>
                                @endforeach
                            </select>
                            @error('shift_id')
                                <p class="text-xs text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Live Collision Status Bar -->
                    <div class="p-3 rounded-xl border transition-colors flex items-center justify-between text-xs"
                         :class="{
                             'bg-emerald-500/10 border-emerald-500/30 text-emerald-300': plannedDate && machineId && shiftId && !conflictDetected && !isCheckingConflict,
                             'bg-red-500/10 border-red-500/30 text-red-300': conflictDetected,
                             'bg-slate-950/60 border-slate-800 text-slate-400': !plannedDate || !machineId || !shiftId || isCheckingConflict
                         }">
                        <div class="flex items-center gap-2">
                            <template x-if="isCheckingConflict">
                                <span class="inline-block w-2.5 h-2.5 rounded-full bg-amber-400 animate-ping"></span>
                            </template>
                            <template x-if="!isCheckingConflict && conflictDetected">
                                <span class="inline-block w-2.5 h-2.5 rounded-full bg-red-500"></span>
                            </template>
                            <template x-if="!isCheckingConflict && !conflictDetected && plannedDate && machineId && shiftId">
                                <span class="inline-block w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                            </template>

                            <span x-text="
                                isCheckingConflict ? 'Memverifikasi ketersediaan mesin & shift...' :
                                (conflictDetected ? 'Status: Bentrok dengan Planning ' + conflictPlanNumber :
                                (plannedDate && machineId && shiftId ? 'Status: Mesin dan Shift Tersedia (Bebas Konflik)' : 'Pilih Tanggal, Mesin, dan Shift untuk verifikasi jadwal'))
                            "></span>
                        </div>

                        <span class="font-mono text-[11px] opacity-75">Anti-Collision Engine</span>
                    </div>
                </div>

                <!-- Section 3: Operator & Material Batch -->
                <div class="bg-slate-900/60 backdrop-blur-md rounded-2xl border border-slate-800/80 p-6 space-y-5">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-md bg-amber-500/20 text-amber-400 text-xs font-mono font-bold flex items-center justify-center">3</span>
                            <h2 class="text-base font-semibold text-white">Operator & Material Benang</h2>
                        </div>
                        <span class="text-xs text-slate-400">Alokasi Sumber Daya</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Operator Selection -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-medium text-slate-300">
                                Operator Rajut Penanggung Jawab
                            </label>
                            <select 
                                name="operator_id" 
                                x-model="operatorId"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 transition-all"
                            >
                                <option value="">-- Tanpa Operator (Dapat Ditentukan Nanti) --</option>
                                @foreach($operators as $op)
                                    <option value="{{ $op->id }}">
                                        {{ $op->employee_code }} — {{ $op->employee_name }} ({{ $op->position ?? 'Operator' }})
                                    </option>
                                @endforeach
                            </select>
                            @error('operator_id')
                                <p class="text-xs text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Yarn Batch Selection -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-medium text-slate-300 flex items-center justify-between">
                                <span>Lot Benang (Yarn Batch) yang Digunakan</span>
                                @if($productionPlan->order?->customer)
                                    <span class="text-[10px] px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-400 border border-amber-500/20 font-mono">
                                        Khusus: {{ $productionPlan->order->customer->customer_name }}
                                    </span>
                                @endif
                            </label>
                            <select 
                                name="yarn_batch_id" 
                                x-model="yarnBatchId"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 transition-all font-mono"
                            >
                                <option value="">-- Pilih Batch Benang Gudang (Opsional) --</option>
                                @foreach($yarnBatches as $yb)
                                    <option value="{{ $yb->id }}">
                                        {{ $yb->batch_number }} | {{ $yb->yarn?->yarn_name }} (Sisa: {{ number_format($yb->remaining_weight_kg, 1) }} kg)
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-[11px] text-slate-500">
                                Hanya menampilkan lot benang yang terdaftar milik perusahaan pemesan <strong>{{ $productionPlan->order?->customer?->customer_name }}</strong>.
                            </p>
                            @error('yarn_batch_id')
                                <p class="text-xs text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

            </div>

            <!-- Right Column: Target Weight & Execution (1 Col) -->
            <div class="space-y-6">
                
                <!-- Target Weight Card -->
                <div class="bg-slate-900/60 backdrop-blur-md rounded-2xl border border-slate-800/80 p-6 space-y-5">
                    <div class="flex items-center gap-2 border-b border-slate-800 pb-3">
                        <span class="w-6 h-6 rounded-md bg-amber-500/20 text-amber-400 text-xs font-mono font-bold flex items-center justify-center">4</span>
                        <h2 class="text-base font-semibold text-white">Target Berat Planning</h2>
                    </div>

                    <div class="space-y-4">
                        <div class="space-y-1.5">
                            <label class="block text-xs font-medium text-slate-300">
                                Target Berat Rencana (Planned Weight) <span class="text-rose-400">*</span>
                            </label>
                            <div class="relative">
                                <input 
                                    type="number" 
                                    step="0.01" 
                                    min="0.1" 
                                    name="planned_weight_kg" 
                                    x-model="plannedWeightKg" 
                                    required 
                                    class="w-full px-3.5 py-3 rounded-xl bg-slate-950 border border-slate-800 text-amber-300 text-xl font-bold font-mono focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 transition-all pr-12"
                                >
                                <span class="absolute right-4 top-1/2 -translate-y-1/2 font-mono font-bold text-slate-500 text-sm">
                                    KG
                                </span>
                            </div>
                            @error('planned_weight_kg')
                                <p class="text-xs text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Catatan Instruksi -->
                        <div class="space-y-1.5 pt-2">
                            <label class="block text-xs font-medium text-slate-300">
                                Catatan Khusus / Instruksi Produksi
                            </label>
                            <textarea 
                                name="notes" 
                                rows="4" 
                                x-model="notes"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 transition-all resize-none"
                            ></textarea>
                            @error('notes')
                                <p class="text-xs text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Submit & Actions -->
                <div class="bg-slate-900/60 backdrop-blur-md rounded-2xl border border-slate-800/80 p-6 space-y-4">
                    <div class="flex flex-col gap-3">
                        <button 
                            type="submit" 
                            :disabled="conflictDetected || isCheckingConflict || !orderId || !orderItemId || !machineId || !shiftId"
                            class="w-full py-3 px-4 rounded-xl font-semibold text-sm transition-all duration-200 flex items-center justify-center gap-2 shadow-lg"
                            :class="{
                                'bg-amber-500 hover:bg-amber-400 text-slate-950 shadow-amber-500/20 cursor-pointer': !conflictDetected && !isCheckingConflict && orderId && orderItemId && machineId && shiftId,
                                'bg-slate-800 text-slate-500 border border-slate-700 cursor-not-allowed': conflictDetected || isCheckingConflict || !orderId || !orderItemId || !machineId || !shiftId
                            }"
                        >
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span x-text="conflictDetected ? 'Jadwal Bentrok - Tidak Bisa Disimpan' : 'Simpan Perubahan Planning'"></span>
                        </button>

                        <a 
                            href="{{ route('production-plans.show', $productionPlan) }}" 
                            class="w-full py-2.5 px-4 rounded-xl bg-slate-950 border border-slate-800 hover:bg-slate-800 text-slate-400 hover:text-white text-xs font-semibold text-center transition-all"
                        >
                            Batalkan
                        </a>
                    </div>
                </div>

            </div>

        </div>
    </form>
</div>
@endsection
