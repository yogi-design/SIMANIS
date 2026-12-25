@extends('layouts.app')

@section('title', 'Buat Surat Jalan Pengiriman - SIMANIS')

@section('content')
<div 
    x-data="{
        customerId: '{{ old('customer_id', $selectedCustomerId ?? '') }}',
        orderId: '{{ old('order_id', $selectedOrderId ?? '') }}',
        deliveryDate: '{{ old('delivery_date', date('Y-m-d')) }}',
        vehicleNumber: '{{ old('vehicle_number', '') }}',
        driverName: '{{ old('driver_name', '') }}',
        status: '{{ old('status', 'DRAFT') }}',
        notes: `{{ old('notes', '') }}`,
        
        ordersList: @js($orders->map(fn($o) => ['id' => $o->id, 'order_number' => $o->order_number, 'order_date' => $o->order_date?->format('d/m/Y') ?? '-', 'status' => $o->status])),
        rollsList: @js($eligibleRolls->map(fn($r) => [
            'id' => $r->id,
            'roll_number' => $r->roll_number,
            'weight_kg' => (float) $r->weight_kg,
            'grammage' => ($r->orderItem?->grammage?->value_gram ?? 0) . ' gr',
            'yarn' => $r->orderItem?->yarn?->yarn_name ?? '-',
            'machine' => $r->machine?->machine_code ?? '-',
            'shift' => $r->shift?->shift_name ?? '-',
            'qc_result' => $r->latestQc?->result ?? 'PASS',
        ])),
        selectedRolls: @js(array_map('intval', old('rolls', []))),

        isLoadingOrders: false,
        isLoadingRolls: false,

        onCustomerChange() {
            this.orderId = '';
            this.ordersList = [];
            this.rollsList = [];
            this.selectedRolls = [];

            if (!this.customerId) return;

            this.isLoadingOrders = true;
            fetch(`{{ url('deliveries/customers') }}/${this.customerId}/orders`)
                .then(res => res.json())
                .then(data => {
                    this.ordersList = data;
                    this.isLoadingOrders = false;
                })
                .catch(() => {
                    this.isLoadingOrders = false;
                });
        },

        onOrderChange() {
            this.rollsList = [];
            this.selectedRolls = [];

            if (!this.orderId) return;

            this.isLoadingRolls = true;
            fetch(`{{ url('deliveries/orders') }}/${this.orderId}/eligible-rolls`)
                .then(res => res.json())
                .then(data => {
                    this.rollsList = data;
                    this.isLoadingRolls = false;
                })
                .catch(() => {
                    this.isLoadingRolls = false;
                });
        },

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
        }
    }"
    class="space-y-6 max-w-6xl mx-auto"
>
    <!-- Header Navigation -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('deliveries.index') }}" class="text-xs font-semibold text-slate-400 hover:text-teal-400 transition-colors flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Kembali ke Daftar Surat Jalan
                </a>
                <span class="text-slate-600">•</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-teal-500/10 text-teal-400 border border-teal-500/20">
                    LOGISTIK / SURAT JALAN
                </span>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight mt-1 flex items-center gap-2">
                <svg class="w-7 h-7 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 4H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-2m-4-1v8m0 0l3-3m-3 3L9 8m-5 5h2.586a1 1 0 01.707.293l2.414 2.414a1 1 0 00.707.293h3.172a1 1 0 00.707-.293l2.414-2.414a1 1 0 01.707-.293H20" />
                </svg>
                Buat Surat Jalan Baru
            </h1>
            <p class="text-sm text-slate-400 mt-0.5">
                Satu Surat Jalan hanya untuk satu Order. Hanya roll kain dengan hasil <strong class="text-emerald-400">QC PASS</strong> yang dapat dikirimkan.
            </p>
        </div>

        <!-- Prospective SJ Number Badge -->
        <div class="px-4 py-2.5 rounded-2xl bg-slate-900/90 border border-teal-500/30 text-right">
            <span class="text-[10px] uppercase font-mono tracking-wider text-slate-400 block">Nomor Surat Jalan Baru:</span>
            <span class="text-lg font-mono font-bold text-teal-400 tracking-wider">{{ $prospectiveDeliveryNumber }}</span>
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
            <div class="font-bold">Mohon perbaiki kesalahan pengisian berikut:</div>
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Main Delivery Form -->
    <form action="{{ route('deliveries.store') }}" method="POST" class="space-y-6">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- Left Col: Form Metadata (1 Col) -->
            <div class="space-y-6">
                <!-- Delivery Info Card -->
                <div class="p-6 rounded-2xl bg-slate-900/80 border border-slate-800 backdrop-blur-md space-y-4">
                    <div class="flex items-center gap-2 border-b border-slate-800 pb-3">
                        <span class="w-6 h-6 rounded-md bg-teal-500/20 text-teal-400 text-xs font-mono font-bold flex items-center justify-center">1</span>
                        <h2 class="text-sm font-semibold text-white">Informasi Pengiriman</h2>
                    </div>

                    <!-- Customer Picker -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-medium text-slate-300">
                            Pelanggan (Customer) <span class="text-rose-400">*</span>
                        </label>
                        <select 
                            name="customer_id" 
                            x-model="customerId" 
                            @change="onCustomerChange()"
                            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-teal-500 transition-colors"
                            required
                        >
                            <option value="">-- Pilih Customer --</option>
                            @foreach($customers as $cust)
                                <option value="{{ $cust->id }}" {{ old('customer_id', $selectedCustomerId) == $cust->id ? 'selected' : '' }}>
                                    {{ $cust->customer_name }} ({{ $cust->customer_code }})
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[10px] text-slate-500 font-mono">Pilih customer untuk memuat daftar order aktif</p>
                    </div>

                    <!-- Order Picker (Filtered by Customer) -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-medium text-slate-300">
                                Pesanan (Order) <span class="text-rose-400">*</span>
                            </label>
                            <span x-show="isLoadingOrders" class="text-[10px] text-teal-400 font-mono flex items-center gap-1">
                                <svg class="w-3 h-3 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                Memuat order...
                            </span>
                        </div>
                        <select 
                            name="order_id" 
                            x-model="orderId" 
                            @change="onOrderChange()"
                            :disabled="!customerId || isLoadingOrders"
                            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-teal-500 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                            required
                        >
                            <option value="">-- Pilih Order --</option>
                            <template x-for="ord in ordersList" :key="ord.id">
                                <option :value="ord.id" x-text="`${ord.order_number} (${ord.order_date}) - [${ord.status}]`"></option>
                            </template>
                        </select>
                        <p class="text-[10px] text-amber-400/90 font-mono">1 Surat Jalan hanya untuk 1 Order</p>
                    </div>

                    <!-- Tanggal Pengiriman -->
                    <x-date-picker 
                        name="delivery_date" 
                        value="{{ old('delivery_date', date('Y-m-d')) }}" 
                        label="Tanggal Pengiriman" 
                        placeholder="DD/MM/YYYY" 
                        required 
                    />

                    <!-- Armada / Kendaraan -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-medium text-slate-300">
                            Nomor Kendaraan (Plat Nomor)
                        </label>
                        <input 
                            type="text" 
                            name="vehicle_number" 
                            x-model="vehicleNumber" 
                            placeholder="Contoh: B 9821 TDF / Truk Box 01"
                            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-teal-500 transition-colors uppercase font-mono"
                        >
                    </div>

                    <!-- Pengemudi / Driver -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-medium text-slate-300">
                            Nama Driver / Pengemudi
                        </label>
                        <input 
                            type="text" 
                            name="driver_name" 
                            x-model="driverName" 
                            placeholder="Contoh: Joko Supriyanto"
                            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-teal-500 transition-colors"
                        >
                    </div>

                    <!-- Status Surat Jalan -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-medium text-slate-300">
                            Status Dokumen Awal
                        </label>
                        <select 
                            name="status" 
                            x-model="status" 
                            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-teal-500 transition-colors font-mono"
                        >
                            <option value="DRAFT">DRAFT (Penyusunan Roll)</option>
                            <option value="READY">READY (Siap Diberangkatkan)</option>
                        </select>
                        <p class="text-[10px] text-slate-500 font-mono">DRAFT masih dapat diedit, READY siap diantar ke customer</p>
                    </div>

                    <!-- Catatan Tambahan -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-medium text-slate-300">Catatan Pengiriman</label>
                        <textarea 
                            name="notes" 
                            x-model="notes" 
                            rows="2" 
                            placeholder="Catatan khusus, instruksi pengiriman, dsb..."
                            class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-teal-500 transition-colors"
                        ></textarea>
                    </div>

                </div>

                <!-- Live Delivery Summary Card -->
                <div class="p-5 rounded-2xl bg-gradient-to-br from-slate-900 to-slate-950 border border-teal-500/30 shadow-xl space-y-3">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-2">
                        <span class="text-[11px] font-mono uppercase tracking-wider text-teal-400 font-bold">Ringkasan Muatan</span>
                        <span class="text-xs text-slate-400 font-mono">Live Counter</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 pt-1">
                        <div class="p-3 rounded-xl bg-slate-950/70 border border-slate-800">
                            <span class="text-[10px] uppercase font-mono text-slate-400 block">Total Roll Dipilih</span>
                            <div class="mt-1 flex items-baseline gap-1">
                                <span class="text-xl font-bold font-mono text-white" x-text="selectedRolls.length">0</span>
                                <span class="text-xs text-slate-400">roll</span>
                            </div>
                        </div>

                        <div class="p-3 rounded-xl bg-slate-950/70 border border-slate-800">
                            <span class="text-[10px] uppercase font-mono text-slate-400 block">Total Berat (Kg)</span>
                            <div class="mt-1 flex items-baseline gap-1">
                                <span class="text-xl font-bold font-mono text-emerald-400" x-text="getTotalWeight()">0.00</span>
                                <span class="text-xs text-slate-400">kg</span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button 
                            type="submit" 
                            :disabled="selectedRolls.length === 0 || !orderId"
                            class="btn btn-orchid btn-shimmer w-full py-3 text-xs uppercase tracking-wider disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Simpan &amp; Terbitkan Surat Jalan</span>
                        </button>
                        <p class="text-[10px] text-center text-slate-500 font-mono mt-2">
                            Pilih minimal 1 roll kain berstatus QC PASS
                        </p>
                    </div>
                </div>

            </div>

            <!-- Right Col: Roll Selection (2 Cols) -->
            <div class="lg:col-span-2 space-y-4">
                <div class="p-6 rounded-2xl bg-slate-900/80 border border-slate-800 backdrop-blur-md space-y-4">
                    
                    <!-- Table Header & Select All -->
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-800 pb-4">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-md bg-teal-500/20 text-teal-400 text-xs font-mono font-bold flex items-center justify-center">2</span>
                            <div>
                                <h2 class="text-sm font-semibold text-white">Daftar Roll Siap Kirim (QC PASS)</h2>
                                <p class="text-xs text-slate-400">Hanya roll dengan hasil inspeksi PASS yang dapat dipilih</p>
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

                    <!-- Loading State -->
                    <div x-show="isLoadingRolls" class="py-16 text-center text-slate-400 space-y-3">
                        <svg class="w-8 h-8 mx-auto text-teal-400 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                        <p class="text-xs font-mono">Memeriksa ketersediaan roll dengan status QC PASS...</p>
                    </div>

                    <!-- Empty State: No Order Selected -->
                    <div x-show="!orderId && !isLoadingRolls" class="py-16 text-center text-slate-500 space-y-2">
                        <svg class="w-12 h-12 mx-auto text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                        </svg>
                        <p class="text-sm font-medium text-slate-400">Silakan Pilih Pelanggan & Pesanan (Order)</p>
                        <p class="text-xs text-slate-500 max-w-sm mx-auto">
                            Daftar roll kain berstatus QC PASS untuk pesanan tersebut akan ditampilkan secara otomatis di sini.
                        </p>
                    </div>

                    <!-- Empty State: Order Has No QC PASS Rolls -->
                    <div x-show="orderId && !isLoadingRolls && rollsList.length === 0" class="py-16 text-center text-slate-500 space-y-2">
                        <svg class="w-12 h-12 mx-auto text-amber-500/60" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <p class="text-sm font-semibold text-amber-400">Tidak Ada Roll Siap Kirim</p>
                        <p class="text-xs text-slate-400 max-w-md mx-auto">
                            Seluruh roll kain pada order ini belum dilakukan inspeksi QC, berstatus <strong class="text-amber-400">HOLD/REJECT/REWORK</strong>, atau sudah teralokasi pada Surat Jalan lain.
                        </p>
                    </div>

                    <!-- Rolls Table -->
                    <div x-show="orderId && !isLoadingRolls && rollsList.length > 0" class="overflow-x-auto rounded-xl border border-slate-800">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="bg-slate-950/70 border-b border-slate-800 font-mono text-[11px] text-slate-400 uppercase tracking-wider">
                                    <th class="py-3 px-3 text-center w-12">Pilih</th>
                                    <th class="py-3 px-3">Nomor Roll</th>
                                    <th class="py-3 px-3">Spesifikasi Kain</th>
                                    <th class="py-3 px-3">Mesin / Shift</th>
                                    <th class="py-3 px-3 text-center">Hasil QC</th>
                                    <th class="py-3 px-3 text-right">Berat (Kg)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60 text-slate-300">
                                <template x-for="roll in rollsList" :key="roll.id">
                                    <tr 
                                        @click="toggleRoll(roll.id)" 
                                        class="cursor-pointer transition-colors"
                                        :class="isRollSelected(roll.id) ? 'bg-teal-500/10 hover:bg-teal-500/15' : 'hover:bg-slate-800/40'"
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

                                        <!-- Roll Number -->
                                        <td class="py-2.5 px-3">
                                            <span class="font-mono font-bold text-white" x-text="roll.roll_number"></span>
                                        </td>

                                        <!-- Spesifikasi -->
                                        <td class="py-2.5 px-3">
                                            <div class="text-slate-200" x-text="roll.grammage"></div>
                                            <div class="text-[10px] text-slate-400" x-text="roll.yarn"></div>
                                        </td>

                                        <!-- Mesin & Shift -->
                                        <td class="py-2.5 px-3 font-mono text-slate-400">
                                            <span class="text-teal-400" x-text="roll.machine"></span> / 
                                            <span x-text="roll.shift"></span>
                                        </td>

                                        <!-- Status QC -->
                                        <td class="py-2.5 px-3 text-center">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold font-mono bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                                                ✓ PASS
                                            </span>
                                        </td>

                                        <!-- Berat Kg -->
                                        <td class="py-2.5 px-3 text-right">
                                            <span class="font-mono font-bold text-emerald-400" x-text="parseFloat(roll.weight_kg).toFixed(2)"></span>
                                            <span class="text-[10px] text-slate-500">kg</span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot>
                                <tr class="bg-slate-950/80 border-t border-slate-800 font-mono text-xs">
                                    <td colspan="5" class="py-3 px-3 text-right font-bold text-slate-300 uppercase">
                                        Total Terpilih (<span x-text="selectedRolls.length"></span> Roll):
                                    </td>
                                    <td class="py-3 px-3 text-right font-bold text-emerald-400 text-sm">
                                        <span x-text="getTotalWeight()">0.00</span> kg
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
