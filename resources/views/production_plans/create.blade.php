@extends('layouts.app')

@section('title', 'Buat Rencana Produksi Baru - SIMANIS')

@section('content')
<div 
    x-data="{
        customerId: '{{ old('customer_id', $selectedCustomerId ?? '') }}',
        orderId: '{{ old('order_id', $selectedOrderId) }}',
        orderItemId: '{{ old('order_item_id') }}',
        machineId: '{{ old('machine_id') }}',
        shiftId: '{{ old('shift_id') }}',
        operatorId: '{{ old('operator_id') }}',
        yarnBatchId: '{{ old('yarn_batch_id') }}',
        plannedDate: '{{ old('planned_date', $selectedDate) }}',
        plannedWeightKg: '{{ old('planned_weight_kg') }}',
        notes: `{{ old('notes') }}`,

        // Data master untuk reactive client-side filtering per perusahaan
        allOrders: {{ Js::from($orders->map(fn($o) => [
            'id' => $o->id,
            'order_number' => $o->order_number,
            'customer_id' => $o->customer_id,
            'customer_name' => $o->customer?->customer_name ?? '-',
            'status' => $o->status,
            'total_target_kg' => (float) $o->total_target_kg,
        ])) }},

        allYarnBatches: {{ Js::from($yarnBatches->map(fn($yb) => [
            'id' => $yb->id,
            'batch_number' => $yb->batch_number,
            'customer_id' => $yb->customer_id,
            'customer_name' => $yb->customer?->customer_name ?? '-',
            'yarn_name' => $yb->yarn?->yarn_name ?? '-',
            'remaining_weight_kg' => (float) $yb->remaining_weight_kg,
        ])) }},

        itemsList: [],
        selectedItem: null,
        isLoadingItems: false,

        // Konflik Jadwal
        isCheckingConflict: false,
        conflictDetected: false,
        conflictMessage: '',
        conflictPlanNumber: '',

        formatNumber(num) {
            return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(num || 0);
        },

        get filteredOrders() {
            if (!this.customerId) {
                return this.allOrders;
            }
            return this.allOrders.filter(o => String(o.customer_id) === String(this.customerId));
        },

        get filteredYarnBatches() {
            if (!this.customerId) {
                return this.allYarnBatches;
            }
            // HANYA menampilkan lot benang milik perusahaan (customer) yang mengorder kain
            return this.allYarnBatches.filter(b => String(b.customer_id) === String(this.customerId));
        },

        get selectedCustomerName() {
            if (!this.customerId) return '';
            const ord = this.allOrders.find(o => String(o.customer_id) === String(this.customerId));
            if (ord) return ord.customer_name;
            const yb = this.allYarnBatches.find(b => String(b.customer_id) === String(this.customerId));
            return yb ? yb.customer_name : '';
        },

        onCustomerChange() {
            // Jika order saat ini bukan milik customer terpilih, reset pemilihan order
            if (this.orderId) {
                const currOrder = this.allOrders.find(o => String(o.id) === String(this.orderId));
                if (currOrder && this.customerId && String(currOrder.customer_id) !== String(this.customerId)) {
                    this.orderId = '';
                    this.orderItemId = '';
                    this.selectedItem = null;
                    this.itemsList = [];
                }
            }
            // Reset yarnBatchId jika batch terpilih bukan milik customer terpilih
            if (this.yarnBatchId) {
                const currBatch = this.allYarnBatches.find(b => String(b.id) === String(this.yarnBatchId));
                if (currBatch && this.customerId && String(currBatch.customer_id) !== String(this.customerId)) {
                    this.yarnBatchId = '';
                }
            }
        },

        onOrderChange() {
            this.orderItemId = '';
            this.selectedItem = null;
            this.itemsList = [];
            if (!this.orderId) return;

            // Otomatis sinkronkan customerId sesuai perusahaan pemesan order
            const selectedOrder = this.allOrders.find(o => String(o.id) === String(this.orderId));
            if (selectedOrder && selectedOrder.customer_id) {
                this.customerId = String(selectedOrder.customer_id);
            }

            // Validasi apakah yarnBatchId saat ini masih sesuai dengan customer
            if (this.yarnBatchId) {
                const currBatch = this.allYarnBatches.find(b => String(b.id) === String(this.yarnBatchId));
                if (currBatch && this.customerId && String(currBatch.customer_id) !== String(this.customerId)) {
                    this.yarnBatchId = '';
                }
            }

            this.isLoadingItems = true;
            fetch(`{{ url('production-plans/orders') }}/${this.orderId}/items`)
                .then(res => res.json())
                .then(data => {
                    this.itemsList = data;
                    this.isLoadingItems = false;
                    // Auto-select if single item
                    if (data.length === 1) {
                        this.orderItemId = String(data[0].id);
                        this.onOrderItemChange();
                    }
                })
                .catch(() => {
                    this.isLoadingItems = false;
                });
        },

        onOrderItemChange() {
            this.selectedItem = this.itemsList.find(i => String(i.id) === String(this.orderItemId)) || null;
            if (this.selectedItem && (!this.plannedWeightKg || this.plannedWeightKg == 0)) {
                this.plannedWeightKg = this.selectedItem.remaining_to_plan_kg > 0 
                    ? this.selectedItem.remaining_to_plan_kg 
                    : this.selectedItem.target_kg;
            }
        },

        setRemainingWeight() {
            if (this.selectedItem) {
                this.plannedWeightKg = this.selectedItem.remaining_to_plan_kg;
            }
        },

        checkScheduleConflict() {
            if (!this.plannedDate || !this.machineId || !this.shiftId) {
                this.conflictDetected = false;
                this.conflictMessage = '';
                this.conflictPlanNumber = '';
                return;
            }

            this.isCheckingConflict = true;
            const url = `{{ route('production-plans.check-conflict') }}?date=${this.plannedDate}&machine_id=${this.machineId}&shift_id=${this.shiftId}`;
            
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
                <a href="{{ route('production-plans.index') }}" class="text-xs font-semibold text-slate-400 hover:text-teal-400 transition-colors flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Kembali ke Jadwal Produksi
                </a>
                <span class="text-slate-600">•</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20">
                    PHASE 6: PLANNING
                </span>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight mt-1 flex items-center gap-2">
                <svg class="w-7 h-7 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                Buat Rencana Produksi (Production Plan)
            </h1>
            <p class="text-sm text-slate-400 mt-0.5">
                Alokasikan pesanan maklon yang telah dikonfirmasi ke mesin rajut, shift kerja, operator, dan lot benang (yarn batch).
            </p>
        </div>

        <!-- Prospective Plan Number Badge -->
        <div class="p-3 px-4 rounded-xl bg-slate-900/80 border border-slate-800 text-right">
            <div class="text-[10px] font-mono uppercase tracking-wider text-slate-400">Nomor Plan Otomatis:</div>
            <div class="text-base font-mono font-bold text-teal-300">
                {{ $prospectivePlanNumber }}
            </div>
            <div class="text-[11px] text-slate-500">Format: PLN-YYYY-XXXXX</div>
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
                Aturan SIMANIS: Satu mesin tidak diperbolehkan memiliki dua planning pada tanggal dan shift yang sama. Silakan ganti mesin, shift, atau tanggal sebelum menyimpan.
            </p>
        </div>
    </div>

    <!-- Form Body -->
    <form action="{{ route('production-plans.store') }}" method="POST" class="space-y-6">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Left Column: Order & Item Selection (2 Cols) -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Section 1: Order Maklon & Item -->
                <div class="bg-slate-900/60 backdrop-blur-md rounded-2xl border border-slate-800/80 p-6 space-y-5">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-md bg-teal-500/20 text-teal-400 text-xs font-mono font-bold flex items-center justify-center">1</span>
                            <h2 class="text-base font-semibold text-white">Sumber Order & Kain</h2>
                        </div>
                        <span class="text-xs text-slate-400">Order Terkonfirmasi (Confirmed / Planned)</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Customer / Company Selection -->
                        <div class="md:col-span-2 space-y-1.5">
                            <label class="block text-xs font-medium text-slate-300 flex items-center justify-between">
                                <span class="flex items-center gap-1.5">
                                    <span>🏢 Perusahaan Pemesan (Customer)</span>
                                    <span class="text-[10px] text-teal-400 font-mono">(Filter Khusus)</span>
                                </span>
                                <template x-if="customerId">
                                    <button 
                                        type="button" 
                                        @click="customerId = ''; onCustomerChange()"
                                        class="text-[10px] text-rose-400 hover:text-rose-300 underline font-mono cursor-pointer"
                                    >
                                        Reset Filter Perusahaan
                                    </button>
                                </template>
                            </label>
                            <select 
                                name="customer_id" 
                                x-model="customerId" 
                                @change="onCustomerChange()"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 transition-all font-medium"
                            >
                                <option value="">-- Semua Perusahaan (Tampilkan Semua Order) --</option>
                                @foreach($customersWithOrders as $c)
                                    <option value="{{ $c->id }}">
                                        {{ $c->customer_name }} ({{ $c->customer_code }})
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-[11px] text-slate-500" x-show="!customerId">
                                Pilih perusahaan untuk menyaring order dan lot benang hanya milik perusahaan tersebut.
                            </p>
                            <p class="text-[11px] text-teal-400/90 font-medium" x-show="customerId" x-cloak>
                                ✨ Menampilkan order dan stok benang khusus milik <strong><span x-text="selectedCustomerName"></span></strong>.
                            </p>
                        </div>

                        <!-- Order Selection -->
                        <div class="md:col-span-2 space-y-1.5">
                            <label class="block text-xs font-medium text-slate-300 flex items-center justify-between">
                                <span>Pilih Order Maklon <span class="text-rose-400">*</span></span>
                                <span class="text-[10px] text-slate-400 font-mono" x-text="`(${filteredOrders.length} Order Tersedia)`"></span>
                            </label>
                            <select 
                                name="order_id" 
                                x-model="orderId" 
                                @change="onOrderChange()"
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 transition-all font-medium"
                            >
                                <option value="">-- Pilih Order Pelanggan --</option>
                                <template x-for="o in filteredOrders" :key="o.id">
                                    <option :value="o.id" x-text="`${o.order_number} — ${o.customer_name} (${o.status} • ${formatNumber(o.total_target_kg)} kg)`"></option>
                                </template>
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
                                <span x-show="isLoadingItems" class="text-[11px] text-teal-400 animate-pulse" x-cloak>
                                    Memuat rincian item...
                                </span>
                            </div>
                            <select 
                                name="order_item_id" 
                                x-model="orderItemId" 
                                @change="onOrderItemChange()"
                                required
                                :disabled="!orderId || isLoadingItems"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 disabled:opacity-50 transition-all"
                            >
                                <option value="">-- Pilih Item Kain --</option>
                                <template x-for="item in itemsList" :key="item.id">
                                    <option :value="item.id" x-text="`${item.item_number}: ${item.grammage_name} | Benang: ${item.yarn_name} | Target: ${item.target_kg} kg (Sisa: ${item.remaining_to_plan_kg} kg)`"></option>
                                </template>
                            </select>
                            @error('order_item_id')
                                <p class="text-xs text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Item Detail Cards (Dynamic Preview) -->
                    <div x-show="selectedItem" x-cloak class="p-4 rounded-xl bg-slate-950/60 border border-slate-800/80 space-y-3">
                        <div class="text-xs font-semibold text-teal-400 uppercase tracking-wider flex items-center justify-between">
                            <span>Informasi Spesifikasi Item</span>
                            <button 
                                type="button" 
                                @click="setRemainingWeight()" 
                                class="text-[11px] font-mono text-cyan-400 hover:underline cursor-pointer normal-case"
                            >
                                Set Target = Sisa Belum Terencana (<span x-text="selectedItem ? selectedItem.remaining_to_plan_kg : 0"></span> kg)
                            </button>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                            <div class="p-2.5 rounded-lg bg-slate-900 border border-slate-800/60">
                                <span class="text-slate-400 block text-[10px]">Gramasi</span>
                                <span class="font-bold text-white" x-text="selectedItem ? selectedItem.grammage_name : '-'"></span>
                            </div>
                            <div class="p-2.5 rounded-lg bg-slate-900 border border-slate-800/60">
                                <span class="text-slate-400 block text-[10px]">Spesifikasi Benang</span>
                                <span class="font-medium text-slate-200" x-text="selectedItem ? selectedItem.yarn_name : '-'"></span>
                            </div>
                            <div class="p-2.5 rounded-lg bg-slate-900 border border-slate-800/60">
                                <span class="text-slate-400 block text-[10px]">Target Total Order</span>
                                <span class="font-bold text-teal-300 font-mono" x-text="selectedItem ? selectedItem.target_kg + ' kg' : '0 kg'"></span>
                            </div>
                            <div class="p-2.5 rounded-lg bg-slate-900 border border-slate-800/60">
                                <span class="text-slate-400 block text-[10px]">Sisa Belum Dijadwalkan</span>
                                <span class="font-bold text-amber-400 font-mono" x-text="selectedItem ? selectedItem.remaining_to_plan_kg + ' kg' : '0 kg'"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Machine, Shift & Schedule -->
                <div class="bg-slate-900/60 backdrop-blur-md rounded-2xl border border-slate-800/80 p-6 space-y-5">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-md bg-teal-500/20 text-teal-400 text-xs font-mono font-bold flex items-center justify-center">2</span>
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
                                value="{{ old('planned_date', $selectedDate) }}" 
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
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 transition-all"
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
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 transition-all"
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
                                <span class="inline-block w-2.5 h-2.5 rounded-full bg-cyan-400 animate-ping"></span>
                            </template>
                            <template x-if="!isCheckingConflict && conflictDetected">
                                <span class="inline-block w-2.5 h-2.5 rounded-full bg-red-500"></span>
                            </template>
                            <template x-if="!isCheckingConflict && !conflictDetected && plannedDate && machineId && shiftId">
                                <span class="inline-block w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                            </template>
                            <template x-if="!plannedDate || !machineId || !shiftId">
                                <span class="inline-block w-2.5 h-2.5 rounded-full bg-slate-600"></span>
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
                            <span class="w-6 h-6 rounded-md bg-teal-500/20 text-teal-400 text-xs font-mono font-bold flex items-center justify-center">3</span>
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
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 transition-all"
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

                        <!-- Yarn Batch Selection (Filtered sesuai customer yang order) -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-medium text-slate-300 flex items-center justify-between">
                                <span>Lot Benang (Yarn Batch) yang Digunakan</span>
                                <template x-if="customerId">
                                    <span class="text-[10px] px-2 py-0.5 rounded-full bg-teal-500/10 text-teal-400 border border-teal-500/20 font-mono">
                                        Khusus: <span x-text="selectedCustomerName"></span>
                                    </span>
                                </template>
                            </label>
                            <select 
                                name="yarn_batch_id" 
                                x-model="yarnBatchId"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 transition-all font-mono"
                            >
                                <option value="">-- Pilih Batch Benang Gudang (Opsional) --</option>
                                <template x-for="yb in filteredYarnBatches" :key="yb.id">
                                    <option :value="yb.id" x-text="`${yb.batch_number} | ${yb.yarn_name} (Sisa: ${formatNumber(yb.remaining_weight_kg)} kg)`"></option>
                                </template>
                            </select>

                            <template x-if="customerId && filteredYarnBatches.length > 0">
                                <p class="text-[11px] text-teal-400/90 font-medium flex items-center gap-1.5 mt-1">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                    </svg>
                                    <span>Tersedia <strong x-text="filteredYarnBatches.length"></strong> lot benang aktif milik perusahaan <strong><span x-text="selectedCustomerName"></span></strong>.</span>
                                </p>
                            </template>
                            <template x-if="customerId && filteredYarnBatches.length === 0">
                                <p class="text-[11px] text-amber-400 font-medium flex items-center gap-1.5 mt-1">
                                    <span>⚠️ Belum ada stok lot benang aktif di gudang untuk perusahaan <strong><span x-text="selectedCustomerName"></span></strong>. Penerimaan benang dapat diinput melalui menu Material > Penerimaan Benang.</span>
                                </p>
                            </template>
                            <template x-if="!customerId">
                                <p class="text-[11px] text-slate-500">
                                    Pilih Perusahaan atau Order terlebih dahulu untuk memfilter lot benang milik pemesan.
                                </p>
                            </template>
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
                        <span class="w-6 h-6 rounded-md bg-teal-500/20 text-teal-400 text-xs font-mono font-bold flex items-center justify-center">4</span>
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
                                    placeholder="Contoh: 250.00"
                                    class="w-full px-3.5 py-3 rounded-xl bg-slate-950 border border-slate-800 text-teal-300 text-xl font-bold font-mono focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 transition-all pr-12"
                                >
                                <span class="absolute right-4 top-1/2 -translate-y-1/2 font-mono font-bold text-slate-500 text-sm">
                                    KG
                                </span>
                            </div>
                            @error('planned_weight_kg')
                                <p class="text-xs text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Quick Helper Buttons -->
                        <div class="space-y-2">
                            <span class="text-[11px] text-slate-400 block font-medium">Preset Cepat:</span>
                            <div class="grid grid-cols-3 gap-2">
                                <button 
                                    type="button" 
                                    @click="plannedWeightKg = 100" 
                                    class="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-800 hover:border-slate-700 text-slate-300 text-xs font-mono transition-all text-center"
                                >
                                    100 kg
                                </button>
                                <button 
                                    type="button" 
                                    @click="plannedWeightKg = 250" 
                                    class="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-800 hover:border-slate-700 text-slate-300 text-xs font-mono transition-all text-center"
                                >
                                    250 kg
                                </button>
                                <button 
                                    type="button" 
                                    @click="plannedWeightKg = 500" 
                                    class="px-2.5 py-1.5 rounded-lg bg-slate-950 border border-slate-800 hover:border-slate-700 text-slate-300 text-xs font-mono transition-all text-center"
                                >
                                    500 kg
                                </button>
                            </div>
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
                                placeholder="Contoh: Settingan jarum 24 gauge, pastikan tegangan benang stabil, target selesai dalam 1 shift..."
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 transition-all resize-none"
                            ></textarea>
                            @error('notes')
                                <p class="text-xs text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Workflow Notice & Actions -->
                <div class="bg-slate-900/60 backdrop-blur-md rounded-2xl border border-slate-800/80 p-6 space-y-4">
                    <div class="space-y-2 text-xs text-slate-400">
                        <div class="flex items-center gap-2 text-white font-semibold">
                            <svg class="w-4 h-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Otomasi Status Workflow:
                        </div>
                        <p class="leading-relaxed">
                            Menyimpan form ini akan menghasilkan status awal <strong class="text-amber-300">PLANNED</strong>. Jika order berstatus <strong class="text-cyan-300">CONFIRMED</strong>, sistem otomatis memajukan status order menjadi <strong class="text-amber-300">PLANNED</strong>.
                        </p>
                    </div>

                    <div class="pt-2 flex flex-col gap-3">
                        <button 
                            type="submit" 
                            :disabled="conflictDetected || isCheckingConflict || !orderId || !orderItemId || !machineId || !shiftId"
                            class="w-full py-3 px-4 rounded-xl font-semibold text-sm transition-all duration-200 flex items-center justify-center gap-2 shadow-lg"
                            :class="{
                                'bg-teal-500 hover:bg-teal-400 text-slate-950 shadow-teal-500/20 cursor-pointer': !conflictDetected && !isCheckingConflict && orderId && orderItemId && machineId && shiftId,
                                'bg-slate-800 text-slate-500 border border-slate-700 cursor-not-allowed': conflictDetected || isCheckingConflict || !orderId || !orderItemId || !machineId || !shiftId
                            }"
                        >
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                            </svg>
                            <span x-text="conflictDetected ? 'Jadwal Bentrok - Tidak Bisa Disimpan' : 'Simpan Rencana Produksi'"></span>
                        </button>

                        <a 
                            href="{{ route('production-plans.index') }}" 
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
