@extends('layouts.app')

@section('title', 'Penerimaan Benang Baru (Yarn Receipt) - SIMANIS')

@section('content')
<div 
    x-data="{
        customerId: '{{ old('customer_id', $selectedCustomerId) }}',
        orderId: '{{ old('order_id', $selectedOrderId) }}',
        orderItemId: '{{ old('order_item_id') }}',
        yarnId: '{{ old('yarn_id') }}',
        receivedDate: '{{ old('received_date', date('Y-m-d')) }}',
        receivedWeightKg: '{{ old('received_weight_kg') }}',
        documentNumber: `{{ old('document_number') }}`,
        notes: `{{ old('notes') }}`,
        ordersList: [],
        itemsList: [],
        isLoadingOrders: false,
        isLoadingItems: false,
        onCustomerChange() {
            this.orderId = '';
            this.orderItemId = '';
            this.ordersList = [];
            this.itemsList = [];
            if (!this.customerId) return;

            this.isLoadingOrders = true;
            fetch(`{{ url('material/customers') }}/${this.customerId}/orders`)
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
            this.orderItemId = '';
            this.itemsList = [];
            if (!this.orderId) return;

            this.isLoadingItems = true;
            fetch(`{{ url('material/orders') }}/${this.orderId}/items`)
                .then(res => res.json())
                .then(data => {
                    this.itemsList = data;
                    this.isLoadingItems = false;
                    // Jika item memiliki yarn_id, otomatis autofill
                    if (data.length === 1 && data[0].yarn_id) {
                        this.yarnId = data[0].yarn_id;
                        this.orderItemId = data[0].id;
                    }
                })
                .catch(() => {
                    this.isLoadingItems = false;
                });
        },
        onOrderItemChange() {
            const found = this.itemsList.find(i => String(i.id) === String(this.orderItemId));
            if (found && found.yarn_id) {
                this.yarnId = found.yarn_id;
            }
        }
    }"
    x-init="if (customerId) onCustomerChange()"
    class="space-y-6 max-w-4xl mx-auto"
>
    <!-- Header -->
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
                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-teal-500/10 text-teal-400 border border-teal-500/20">
                    RECEIPT
                </span>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight mt-1 flex items-center gap-2">
                <svg class="w-7 h-7 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                Penerimaan Benang Baru (Yarn Receipt)
            </h1>
            <p class="text-sm text-slate-400 mt-0.5">
                Registrasi pasokan benang dari customer, pembuatan nomor batch otomatis, dan inisialisasi saldo stok material.
            </p>
        </div>

        <!-- Prospective Batch Number Badge -->
        <div class="p-3 px-4 rounded-xl bg-slate-900/80 border border-slate-800 text-right">
            <div class="text-[10px] font-mono uppercase tracking-wider text-slate-400">Nomor Batch Terformat:</div>
            <div class="text-base font-mono font-bold text-teal-300">
                {{ $prospectiveBatchNumber }}
            </div>
            <div class="text-[9px] text-slate-400 font-mono">Format: YB-YYYY-XXXXX</div>
        </div>
    </div>

    <!-- Error Validation Alert -->
    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-sm space-y-2">
            <div class="flex items-center gap-2 font-bold text-rose-400">
                <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                Periksa kembali input formulir penerimaan benang:
            </div>
            <ul class="list-disc list-inside text-xs space-y-1 text-rose-300/90 pl-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Receipt Form -->
    <form action="{{ route('material.batches.store') }}" method="POST" class="space-y-6">
        @csrf

        <!-- Section 1: Customer & Order Allocation -->
        <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800/80 backdrop-blur-md space-y-4 shadow-xl">
            <div class="flex items-center gap-2 pb-3 border-b border-slate-800">
                <span class="w-2.5 h-2.5 rounded-full bg-teal-400"></span>
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-200">1. Pengirim & Alokasi Order Maklon</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Customer Selection -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Customer Pengirim <span class="text-rose-400">*</span>
                    </label>
                    <select 
                        name="customer_id" 
                        x-model="customerId" 
                        @change="onCustomerChange()"
                        required
                        class="w-full px-3.5 py-2.5 bg-slate-950/80 border border-slate-700 rounded-xl text-xs text-white focus:outline-none focus:border-teal-500 font-medium"
                    >
                        <option value="">-- Pilih Customer --</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" {{ (old('customer_id', $selectedCustomerId) == $c->id) ? 'selected' : '' }}>
                                {{ $c->customer_name }} ({{ $c->customer_code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Order Selection (Optional) -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5 flex items-center justify-between">
                        <span>Alokasi Order (Opsional)</span>
                        <span x-show="isLoadingOrders" class="text-[10px] text-teal-400 font-mono">Memuat...</span>
                    </label>
                    <select 
                        name="order_id" 
                        x-model="orderId" 
                        @change="onOrderChange()"
                        class="w-full px-3.5 py-2.5 bg-slate-950/80 border border-slate-700 rounded-xl text-xs text-white focus:outline-none focus:border-teal-500 font-medium"
                    >
                        <option value="">-- Pasokan Bebas / Tanpa Order --</option>
                        <template x-for="ord in ordersList" :key="ord.id">
                            <option :value="ord.id" x-text="`${ord.order_number} (${ord.status})`"></option>
                        </template>
                    </select>
                </div>

                <!-- Order Item Selection (Optional) -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5 flex items-center justify-between">
                        <span>Item Order Spesifik</span>
                        <span x-show="isLoadingItems" class="text-[10px] text-teal-400 font-mono">Memuat...</span>
                    </label>
                    <select 
                        name="order_item_id" 
                        x-model="orderItemId" 
                        @change="onOrderItemChange()"
                        class="w-full px-3.5 py-2.5 bg-slate-950/80 border border-slate-700 rounded-xl text-xs text-white focus:outline-none focus:border-teal-500 font-medium"
                    >
                        <option value="">-- Semua Item / Umum --</option>
                        <template x-for="it in itemsList" :key="it.id">
                            <option :value="it.id" x-text="`Item #${it.item_number}: ${it.grammage_name} (Target: ${it.target_kg} kg)`"></option>
                        </template>
                    </select>
                </div>
            </div>
        </div>

        <!-- Section 2: Yarn Specification & Weight -->
        <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800/80 backdrop-blur-md space-y-4 shadow-xl">
            <div class="flex items-center gap-2 pb-3 border-b border-slate-800">
                <span class="w-2.5 h-2.5 rounded-full bg-cyan-400"></span>
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-200">2. Spesifikasi Benang & Timbangan Penerimaan</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Master Benang -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Jenis Master Benang <span class="text-rose-400">*</span>
                    </label>
                    <select 
                        name="yarn_id" 
                        x-model="yarnId" 
                        required
                        class="w-full px-3.5 py-2.5 bg-slate-950/80 border border-slate-700 rounded-xl text-xs text-white focus:outline-none focus:border-teal-500 font-medium"
                    >
                        <option value="">-- Pilih Jenis Benang --</option>
                        @foreach($yarns as $y)
                            <option value="{{ $y->id }}" {{ old('yarn_id') == $y->id ? 'selected' : '' }}>
                                {{ $y->yarn_code }} - {{ $y->yarn_name }} ({{ $y->brand ?: 'No Brand' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Tanggal Terima -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Tanggal Penerimaan <span class="text-rose-400">*</span>
                    </label>
                    <input 
                        type="date" 
                        name="received_date" 
                        x-model="receivedDate"
                        required
                        class="w-full px-3.5 py-2.5 bg-slate-950/80 border border-slate-700 rounded-xl text-xs text-white focus:outline-none focus:border-teal-500 font-mono"
                    >
                </div>

                <!-- Berat Penerimaan (kg) -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Berat Terima / Timbangan (kg) <span class="text-rose-400">*</span>
                    </label>
                    <input 
                        type="number" 
                        step="0.001" 
                        min="0.001"
                        name="received_weight_kg" 
                        x-model="receivedWeightKg"
                        placeholder="Contoh: 1250.750"
                        required
                        class="w-full px-3.5 py-2.5 bg-slate-950/80 border border-slate-700 rounded-xl text-xs text-white focus:outline-none focus:border-teal-500 font-mono font-bold text-right"
                    >
                    <p class="text-[11px] text-slate-400 mt-1">Saldo awal Remaining Weight akan diset sama dengan Received Weight.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                <!-- No Surat Jalan / Dokumen -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        No. Surat Jalan / Dokumen Pengiriman
                    </label>
                    <input 
                        type="text" 
                        name="document_number" 
                        x-model="documentNumber"
                        placeholder="Contoh: SJ-2026/089/EXT"
                        class="w-full px-3.5 py-2.5 bg-slate-950/80 border border-slate-700 rounded-xl text-xs text-white font-mono placeholder-slate-400 focus:outline-none focus:border-teal-500"
                    >
                </div>

                <!-- Catatan -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Catatan Fisik / Kemasan Benang
                    </label>
                    <input 
                        type="text" 
                        name="notes" 
                        x-model="notes"
                        placeholder="Contoh: 50 karton @ 25kg, kondisi benang kering & bersih, palet kayu..."
                        class="w-full px-3.5 py-2.5 bg-slate-950/80 border border-slate-700 rounded-xl text-xs text-white placeholder-slate-400 focus:outline-none focus:border-teal-500"
                    >
                </div>
            </div>
        </div>

        <!-- Form Actions -->
        <div class="flex items-center justify-between pt-2">
            <a 
                href="{{ route('material.batches.index') }}" 
                class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition-colors"
            >
                Batal
            </a>

            <button 
                type="submit" 
                class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-teal-500 to-emerald-600 hover:from-teal-400 hover:to-emerald-500 text-slate-950 text-xs font-bold uppercase tracking-wider transition-all shadow-lg shadow-teal-950/50 flex items-center gap-2"
            >
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
                Simpan & Daftarkan Batch
            </button>
        </div>
    </form>
</div>
@endsection
