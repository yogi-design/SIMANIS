@extends('layouts.app')

@section('title', 'Buat Order Baru - SIMANIS')

@section('content')
<div 
    x-data="{
        customerId: '{{ old('customer_id') }}',
        orderDate: '{{ old('order_date', date('Y-m-d')) }}',
        deadline: '{{ old('deadline') }}',
        notes: `{{ old('notes') }}`,
        statusAction: 'draft',
        includeYarnReceipt: {{ old('include_yarn_receipt') ? 'true' : 'false' }},
        yarnReceipts: [
            @if(old('yarn_receipts'))
                @foreach(old('yarn_receipts') as $yIdx => $oldYr)
                    {
                        id: {{ $yIdx }},
                        yarn_id: '{{ $oldYr['yarn_id'] ?? '' }}',
                        order_item_index: '{{ $oldYr['order_item_index'] ?? '' }}',
                        received_date: '{{ $oldYr['received_date'] ?? date('Y-m-d') }}',
                        received_weight_kg: '{{ $oldYr['received_weight_kg'] ?? '' }}',
                        document_number: `{{ $oldYr['document_number'] ?? '' }}`,
                        notes: `{{ $oldYr['notes'] ?? '' }}`
                    },
                @endforeach
            @else
                {
                    id: 0,
                    yarn_id: '',
                    order_item_index: '0',
                    received_date: '{{ date('Y-m-d') }}',
                    received_weight_kg: '',
                    document_number: '',
                    notes: ''
                }
            @endif
        ],
        addYarnReceipt() {
            const nextId = this.yarnReceipts.length > 0 ? Math.max(...this.yarnReceipts.map(r => r.id)) + 1 : 0;
            this.yarnReceipts.push({
                id: nextId,
                yarn_id: this.items[0]?.yarn_id || '',
                order_item_index: this.items.length === 1 ? '0' : '',
                received_date: this.orderDate || '{{ date('Y-m-d') }}',
                received_weight_kg: '',
                document_number: '',
                notes: ''
            });
        },
        removeYarnReceipt(index) {
            if (this.yarnReceipts.length > 1) {
                this.yarnReceipts.splice(index, 1);
            }
        },
        syncYarnFromItem(receiptIndex) {
            const receipt = this.yarnReceipts[receiptIndex];
            if (receipt && receipt.order_item_index !== '') {
                const linkedItem = this.items[parseInt(receipt.order_item_index)];
                if (linkedItem && linkedItem.yarn_id) {
                    receipt.yarn_id = linkedItem.yarn_id;
                }
            }
        },
        getTotalYarnReceivedKg() {
            if (!this.includeYarnReceipt) return 0;
            return this.yarnReceipts.reduce((sum, r) => sum + (parseFloat(r.received_weight_kg) || 0), 0);
        },
        tariffs: {{ Js::from($activeTariffs) }},
        items: [
            @if(old('items'))
                @foreach(old('items') as $idx => $oldItem)
                    {
                        id: {{ $idx }},
                        grammage_id: '{{ $oldItem['grammage_id'] ?? '' }}',
                        yarn_id: '{{ $oldItem['yarn_id'] ?? '' }}',
                        target_kg: '{{ $oldItem['target_kg'] ?? '' }}',
                        tariff_per_kg: '{{ $oldItem['tariff_per_kg'] ?? 0 }}',
                        tariff_id: '{{ $oldItem['tariff_id'] ?? '' }}',
                        notes: `{{ $oldItem['notes'] ?? '' }}`,
                        hasTariff: false
                    },
                @endforeach
            @else
                {
                    id: 0,
                    grammage_id: '',
                    yarn_id: '',
                    target_kg: '',
                    tariff_per_kg: 0,
                    tariff_id: '',
                    notes: '',
                    hasTariff: false
                }
            @endif
        ],
        addItem() {
            const nextId = this.items.length > 0 ? Math.max(...this.items.map(i => i.id)) + 1 : 0;
            this.items.push({
                id: nextId,
                grammage_id: '',
                yarn_id: '',
                target_kg: '',
                tariff_per_kg: 0,
                tariff_id: '',
                notes: '',
                hasTariff: false
            });
        },
        removeItem(index) {
            if (this.items.length > 1) {
                this.items.splice(index, 1);
            }
        },
        lookupTariff(itemIndex) {
            const item = this.items[itemIndex];
            if (!this.customerId || !item.grammage_id) {
                item.tariff_per_kg = 0;
                item.tariff_id = '';
                item.hasTariff = false;
                item.is_default = false;
                item.tariff_label = '';
                return;
            }

            // 1. Cari tarif khusus customer dari local activeTariffs
            const special = this.tariffs.find(t => 
                String(t.customer_id) === String(this.customerId) && 
                String(t.grammage_id) === String(item.grammage_id)
            );

            // 2. Jika tidak ada tarif khusus, fallback ke tarif default (customer_id is null/kosong)
            const defaultTariff = this.tariffs.find(t => 
                (!t.customer_id || t.customer_id === null) && 
                String(t.grammage_id) === String(item.grammage_id)
            );

            const found = special || defaultTariff;

            if (found) {
                item.tariff_per_kg = parseFloat(found.tariff_per_kg);
                item.tariff_id = found.id;
                item.hasTariff = true;
                item.is_default = !found.customer_id;
                item.tariff_label = found.customer_id ? '💎 Tarif Khusus Customer' : '⭐ Tarif Standar Default';
            } else {
                // Fallback AJAX lookup ke endpoint
                fetch(`{{ route('orders.lookup-tariff') }}?customer_id=${this.customerId}&grammage_id=${item.grammage_id}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            item.tariff_per_kg = data.tariff_per_kg;
                            item.tariff_id = data.tariff_id;
                            item.hasTariff = true;
                            item.is_default = data.is_default;
                            item.tariff_label = data.tariff_label;
                        } else {
                            item.tariff_per_kg = 0;
                            item.tariff_id = '';
                            item.hasTariff = false;
                            item.is_default = false;
                            item.tariff_label = '';
                        }
                    })
                    .catch(() => {
                        item.tariff_per_kg = 0;
                        item.tariff_id = '';
                        item.hasTariff = false;
                        item.is_default = false;
                        item.tariff_label = '';
                    });
            }
        },
        onCustomerChange() {
            // Re-evaluasi tarif seluruh item saat customer berganti
            this.items.forEach((_, idx) => this.lookupTariff(idx));
        },
        getTotalTargetKg() {
            return this.items.reduce((sum, item) => sum + (parseFloat(item.target_kg) || 0), 0);
        },
        getTotalEstimatedCost() {
            return this.items.reduce((sum, item) => {
                const kg = parseFloat(item.target_kg) || 0;
                const tariff = parseFloat(item.tariff_per_kg) || 0;
                return sum + (kg * tariff);
            }, 0);
        },
        formatNumber(num) {
            return new Intl.NumberFormat('id-ID').format(num);
        }
    }"
    x-init="items.forEach((_, idx) => lookupTariff(idx))"
    class="space-y-6 max-w-6xl mx-auto"
>
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('orders.index') }}" class="text-xs font-semibold text-slate-400 hover:text-teal-400 transition-colors flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Kembali ke Daftar Order
                </a>
                <span class="text-slate-600">•</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-teal-500/10 text-teal-400 border border-teal-500/20">
                    BARU
                </span>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight mt-1 flex items-center gap-2">
                <svg class="w-7 h-7 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                Buat Kontrak Order Maklon
            </h1>
            <p class="text-sm text-slate-400 mt-0.5">
                Registrasi pesanan maklon rajut baru, integrasi master tarif otomatis, dan alokasi item produksi.
            </p>
        </div>

        <!-- Prospective Order Number Badge -->
        <div class="p-3 px-4 rounded-xl bg-slate-900/80 border border-slate-800 text-right">
            <div class="text-[10px] font-mono uppercase tracking-wider text-slate-400">Nomor Order Terformat:</div>
            <div class="text-base font-mono font-bold text-teal-300">
                {{ $prospectiveOrderNumber }}
            </div>
            <div class="text-[9px] text-slate-400 font-mono">Format: ORD-YYYY-XXXXX</div>
        </div>
    </div>

    <!-- Error Validation Alert -->
    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-sm space-y-2">
            <div class="flex items-center gap-2 font-bold text-rose-400">
                <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                Periksa kembali input formulir berikut:
            </div>
            <ul class="list-disc list-inside text-xs space-y-1 text-rose-300/90 pl-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Order Form -->
    <form action="{{ route('orders.store') }}" method="POST" class="space-y-6">
        @csrf
        <input type="hidden" name="status_action" x-model="statusAction">

        <!-- Section 1: Customer & Schedule Info -->
        <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800/80 backdrop-blur-md space-y-4 shadow-xl">
            <div class="flex items-center gap-2 pb-3 border-b border-slate-800">
                <span class="w-2.5 h-2.5 rounded-full bg-teal-400"></span>
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-200">1. Data Pelanggan & Jadwal Order</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Customer Selection -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Customer Maklon <span class="text-rose-400">*</span>
                    </label>
                    <select 
                        name="customer_id" 
                        x-model="customerId" 
                        @change="onCustomerChange()"
                        required
                        class="w-full px-3.5 py-2.5 bg-slate-950/80 border border-slate-700 rounded-xl text-xs text-white focus:outline-none focus:border-teal-500 focus:ring-1 focus:ring-teal-500 transition-all font-medium"
                    >
                        <option value="">-- Pilih Customer --</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" {{ old('customer_id') == $c->id ? 'selected' : '' }}>
                                {{ $c->customer_name }} ({{ $c->customer_code }})
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-slate-400 mt-1">Tarif snapshot akan dicocokkan otomatis berdasarkan customer ini.</p>
                </div>

                <!-- Order Date -->
                <x-date-picker 
                    name="order_date" 
                    id="order_date" 
                    value="{{ old('order_date', date('Y-m-d')) }}" 
                    label="Tanggal Order" 
                    placeholder="DD/MM/YYYY" 
                    required 
                />

                <!-- Deadline -->
                <div>
                    <x-date-picker 
                        name="deadline" 
                        id="deadline" 
                        value="{{ old('deadline') }}" 
                        label="Target Deadline (Selesai)" 
                        placeholder="DD/MM/YYYY" 
                    />
                    <p class="text-[11px] text-slate-400 mt-1">Estimasi tanggal pengiriman kain jadi ke pelanggan.</p>
                </div>
            </div>

            <!-- Notes -->
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                    Catatan Khusus Kontrak Order
                </label>
                <textarea 
                    name="notes" 
                    rows="2" 
                    placeholder="Contoh: Permintaan kain grade A, benang dikirim bertahap oleh customer, toleransi susut..."
                    class="w-full px-3.5 py-2.5 bg-slate-950/80 border border-slate-700 rounded-xl text-xs text-white placeholder-slate-400 focus:outline-none focus:border-teal-500 focus:ring-1 focus:ring-teal-500 transition-all"
                >{{ old('notes') }}</textarea>
            </div>
        </div>

        <!-- Section 2: Order Items Repeater -->
        <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800/80 backdrop-blur-md space-y-4 shadow-xl">
            <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-cyan-400"></span>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-200">2. Rincian Item Order Kain & Snapshot Tarif</h2>
                </div>
                <button 
                    type="button" 
                    @click="addItem()"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-teal-500/10 hover:bg-teal-500/20 text-teal-300 border border-teal-500/30 text-xs font-semibold transition-all"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Tambah Item Kain
                </button>
            </div>

            <!-- Items Table / Repeater List -->
            <div class="space-y-3">
                <template x-for="(item, index) in items" :key="item.id">
                    <div class="p-4 rounded-xl bg-slate-950/60 border border-slate-800 hover:border-slate-700/80 transition-all space-y-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded bg-slate-800 text-teal-400 font-mono text-[11px] font-bold">
                                    Item #<span x-text="index + 1"></span>
                                </span>
                                <!-- Master Tariff Status Badge -->
                                <template x-if="item.hasTariff">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 text-[10px] font-mono">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                        Snapshot Master Tarif Aktif
                                    </span>
                                </template>
                                <template x-if="!item.hasTariff && item.grammage_id && customerId">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-amber-500/10 text-amber-400 border border-amber-500/20 text-[10px] font-mono">
                                        Tarif Master Tidak Ditemukan (Rp 0)
                                    </span>
                                </template>
                            </div>

                            <button 
                                type="button" 
                                @click="removeItem(index)"
                                x-show="items.length > 1"
                                class="p-1 rounded-lg text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 transition-colors"
                                title="Hapus Item Ini"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
                            <!-- Gramasi -->
                            <div class="lg:col-span-3">
                                <label class="block text-[11px] font-semibold uppercase text-slate-400 mb-1">
                                    Gramasi Kain <span class="text-rose-400">*</span>
                                </label>
                                <select 
                                    :name="`items[${index}][grammage_id]`" 
                                    x-model="item.grammage_id"
                                    @change="lookupTariff(index)"
                                    required
                                    class="w-full px-3 py-2 bg-slate-900 border border-slate-700 rounded-lg text-xs text-white focus:outline-none focus:border-teal-500 font-medium"
                                >
                                    <option value="">-- Pilih Gramasi --</option>
                                    @foreach($grammages as $g)
                                        <option value="{{ $g->id }}">
                                            {{ $g->value_gram }} gr ({{ $g->grammage_code }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Benang / Yarn (Optional) -->
                            <div class="lg:col-span-3">
                                <label class="block text-[11px] font-semibold uppercase text-slate-400 mb-1">
                                    Benang (Opsional)
                                </label>
                                <select 
                                    :name="`items[${index}][yarn_id]`" 
                                    x-model="item.yarn_id"
                                    class="w-full px-3 py-2 bg-slate-900 border border-slate-700 rounded-lg text-xs text-slate-300 focus:outline-none focus:border-teal-500 font-medium"
                                >
                                    <option value="">-- Sesuai Pasokan --</option>
                                    @foreach($yarns as $y)
                                        <option value="{{ $y->id }}">
                                            {{ $y->yarn_code }} - {{ $y->yarn_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Target Kg -->
                            <div class="lg:col-span-2">
                                <label class="block text-[11px] font-semibold uppercase text-slate-400 mb-1">
                                    Target (kg) <span class="text-rose-400">*</span>
                                </label>
                                <input 
                                    type="number" 
                                    step="0.001" 
                                    min="0.001"
                                    :name="`items[${index}][target_kg]`" 
                                    x-model="item.target_kg"
                                    placeholder="0.000"
                                    required
                                    class="w-full px-3 py-2 bg-slate-900 border border-slate-700 rounded-lg text-xs text-white focus:outline-none focus:border-teal-500 font-mono font-bold text-right"
                                >
                            </div>

                            <!-- Snapshot Tarif / kg (Readonly / Auto from Master) -->
                            <div class="lg:col-span-2">
                                <label class="block text-[11px] font-semibold uppercase text-slate-400 mb-1 flex items-center justify-between">
                                    <span>Tarif / kg</span>
                                    <span class="text-[9px] font-mono text-teal-400">Snapshot</span>
                                </label>
                                <div class="relative">
                                    <input 
                                        type="text" 
                                        readonly 
                                        :value="'Rp ' + formatNumber(item.tariff_per_kg)"
                                        class="w-full px-3 py-2 bg-slate-900/60 border border-slate-800 rounded-lg text-xs text-teal-300 font-mono font-bold text-right cursor-not-allowed"
                                    >
                                </div>
                                <div class="mt-1 flex items-center justify-end" x-show="item.hasTariff">
                                    <span 
                                        class="text-[10px] font-mono font-semibold"
                                        :class="item.is_default ? 'text-amber-400' : 'text-cyan-400'"
                                        x-text="item.is_default ? '⭐ Standar Default' : '💎 Khusus Customer'"
                                    ></span>
                                </div>
                                <div class="mt-1 flex items-center justify-end" x-show="!item.hasTariff && item.grammage_id && customerId">
                                    <span class="text-[10px] font-mono text-rose-400">⚠️ Tanpa tarif</span>
                                </div>
                            </div>

                            <!-- Estimasi Subtotal (Computed) -->
                            <div class="lg:col-span-2">
                                <label class="block text-[11px] font-semibold uppercase text-slate-400 mb-1 text-right">
                                    Subtotal Estimasi
                                </label>
                                <div class="px-3 py-2 bg-slate-900/40 border border-slate-800/80 rounded-lg text-xs font-mono font-bold text-white text-right">
                                    Rp <span x-text="formatNumber((parseFloat(item.target_kg) || 0) * (parseFloat(item.tariff_per_kg) || 0))"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Item Notes -->
                        <div>
                            <input 
                                type="text" 
                                :name="`items[${index}][notes]`" 
                                x-model="item.notes"
                                placeholder="Catatan spesifik item ini (misal: mesin M01, settingan kerapatan, dll)..." 
                                class="w-full px-3 py-1.5 bg-slate-900/40 border border-slate-800 rounded-lg text-xs text-slate-300 placeholder-slate-400 focus:outline-none focus:border-teal-500"
                            >
                        </div>
                    </div>
                </template>
            </div>

            <!-- Grand Totals Summary Footer -->
            <div class="mt-4 p-4 rounded-xl bg-slate-950 border border-slate-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 font-mono">
                <div class="flex items-center gap-4 text-xs text-slate-400">
                    <div>
                        Total Item: <span class="font-bold text-white" x-text="items.length"></span>
                    </div>
                    <div>•</div>
                    <div>
                        Total Target Produksi: 
                        <span class="font-bold text-teal-300 text-sm" x-text="formatNumber(getTotalTargetKg())"></span> kg
                    </div>
                </div>
                <div class="text-right">
                    <span class="text-xs text-slate-400 mr-2">Estimasi Total Kontrak Maklon:</span>
                    <span class="text-base font-bold text-white">
                        Rp <span x-text="formatNumber(getTotalEstimatedCost())"></span>
                    </span>
                </div>
            </div>
        </div>

        <!-- Section 3: Penerimaan Benang Bersamaan (Opsional) -->
        <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800/80 backdrop-blur-md space-y-4 shadow-xl">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-slate-800">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                    <div>
                        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-200">
                            3. Penerimaan Benang Bersamaan (Opsional)
                        </h2>
                        <p class="text-[11px] text-slate-400">
                            Aktifkan jika customer mengirim pasokan benang bersamaan saat pengajuan order maklon ini.
                        </p>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2.5 px-3.5 py-2 rounded-xl border cursor-pointer select-none transition-all"
                    :class="includeYarnReceipt ? 'bg-emerald-500/15 border-emerald-500/40 text-emerald-300' : 'bg-slate-950/60 border-slate-700 text-slate-300 hover:border-slate-600'">
                    <input 
                        type="checkbox" 
                        name="include_yarn_receipt" 
                        value="1" 
                        x-model="includeYarnReceipt"
                        class="w-4 h-4 rounded bg-slate-900 border-slate-600 text-emerald-500 focus:ring-emerald-500"
                    >
                    <span class="text-xs font-bold">Sekaligus Terima Benang</span>
                </label>
            </div>

            <div x-show="includeYarnReceipt" x-cloak class="space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 p-3 rounded-xl bg-emerald-950/30 border border-emerald-500/20 text-xs">
                    <div class="text-emerald-300">
                        Batch otomatis dimulai dari <strong class="font-mono">{{ $prospectiveBatchNumber ?? 'YB-' . date('Y') . '-00001' }}</strong> dan langsung tercatat ke Saldo & Mutasi Material.
                    </div>
                    <button 
                        type="button" 
                        @click="addYarnReceipt()"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-500/15 hover:bg-emerald-500/25 text-emerald-300 border border-emerald-500/30 text-xs font-semibold transition-all shrink-0"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Tambah Batch Benang
                    </button>
                </div>

                <div class="space-y-3">
                    <template x-for="(yr, yIdx) in yarnReceipts" :key="yr.id">
                        <div class="p-4 rounded-xl bg-slate-950/60 border border-slate-800 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="px-2 py-0.5 rounded bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 font-mono text-[11px] font-bold">
                                    Batch Benang #<span x-text="yIdx + 1"></span>
                                </span>
                                <button 
                                    type="button" 
                                    @click="removeYarnReceipt(yIdx)"
                                    x-show="yarnReceipts.length > 1"
                                    class="p-1 rounded-lg text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 transition-colors"
                                    title="Hapus Batch Ini"
                                >
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
                                <!-- Hubungkan ke Item Order -->
                                <div class="lg:col-span-3">
                                    <label class="block text-[11px] font-semibold uppercase text-slate-400 mb-1">
                                        Untuk Item Order
                                    </label>
                                    <select 
                                        :name="`yarn_receipts[${yIdx}][order_item_index]`"
                                        x-model="yr.order_item_index"
                                        @change="syncYarnFromItem(yIdx)"
                                        class="w-full px-3 py-2 bg-slate-900 border border-slate-700 rounded-lg text-xs text-slate-200 focus:outline-none focus:border-emerald-500"
                                    >
                                        <option value="">-- Umum (Semua Item Order) --</option>
                                        <template x-for="(it, iIdx) in items" :key="it.id">
                                            <option :value="String(iIdx)" x-text="`Item #${iIdx + 1} (${it.target_kg || 0} kg)`"></option>
                                        </template>
                                    </select>
                                </div>

                                <!-- Jenis Benang -->
                                <div class="lg:col-span-3">
                                    <label class="block text-[11px] font-semibold uppercase text-slate-400 mb-1">
                                        Jenis Benang <span class="text-rose-400">*</span>
                                    </label>
                                    <select 
                                        :name="`yarn_receipts[${yIdx}][yarn_id]`"
                                        x-model="yr.yarn_id"
                                        :required="includeYarnReceipt"
                                        class="w-full px-3 py-2 bg-slate-900 border border-slate-700 rounded-lg text-xs text-white focus:outline-none focus:border-emerald-500"
                                    >
                                        <option value="">-- Pilih Jenis Benang --</option>
                                        @foreach($yarns as $y)
                                            <option value="{{ $y->id }}">{{ $y->yarn_code }} - {{ $y->yarn_name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Tanggal Terima -->
                                <div class="lg:col-span-2">
                                    <label class="block text-[11px] font-semibold uppercase text-slate-400 mb-1">
                                        Tanggal Terima <span class="text-rose-400">*</span>
                                    </label>
                                    <input 
                                        type="date"
                                        :name="`yarn_receipts[${yIdx}][received_date]`"
                                        x-model="yr.received_date"
                                        :required="includeYarnReceipt"
                                        class="w-full px-3 py-2 bg-slate-900 border border-slate-700 rounded-lg text-xs text-white font-mono focus:outline-none focus:border-emerald-500"
                                    >
                                </div>

                                <!-- Berat Diterima -->
                                <div class="lg:col-span-2">
                                    <label class="block text-[11px] font-semibold uppercase text-slate-400 mb-1">
                                        Berat Terima (kg) <span class="text-rose-400">*</span>
                                    </label>
                                    <input 
                                        type="number"
                                        step="0.001"
                                        min="0.001"
                                        :name="`yarn_receipts[${yIdx}][received_weight_kg]`"
                                        x-model="yr.received_weight_kg"
                                        :required="includeYarnReceipt"
                                        placeholder="0.000"
                                        class="w-full px-3 py-2 bg-slate-900 border border-slate-700 rounded-lg text-xs text-emerald-300 font-mono font-bold text-right focus:outline-none focus:border-emerald-500"
                                    >
                                </div>

                                <!-- No. SJ Customer -->
                                <div class="lg:col-span-2">
                                    <label class="block text-[11px] font-semibold uppercase text-slate-400 mb-1">
                                        No. SJ Benang
                                    </label>
                                    <input 
                                        type="text"
                                        :name="`yarn_receipts[${yIdx}][document_number]`"
                                        x-model="yr.document_number"
                                        placeholder="SJ-CUST-..."
                                        class="w-full px-3 py-2 bg-slate-900 border border-slate-700 rounded-lg text-xs text-white font-mono focus:outline-none focus:border-emerald-500"
                                    >
                                </div>
                            </div>

                            <div>
                                <input 
                                    type="text"
                                    :name="`yarn_receipts[${yIdx}][notes]`"
                                    x-model="yr.notes"
                                    placeholder="Catatan penerimaan benang (kondisi cones, jumlah karung/dus, dll)..."
                                    class="w-full px-3 py-1.5 bg-slate-900/40 border border-slate-800 rounded-lg text-xs text-slate-300 placeholder-slate-400 focus:outline-none focus:border-emerald-500"
                                >
                            </div>
                        </div>
                    </template>
                </div>

                <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 flex items-center justify-between text-xs font-mono">
                    <span class="text-slate-400">Total Pasokan Benang Diterima Bersamaan:</span>
                    <span class="font-bold text-emerald-400 text-sm">
                        <span x-text="formatNumber(getTotalYarnReceivedKg())"></span> kg
                    </span>
                </div>
            </div>
        </div>

        <!-- Form Actions -->
        <div class="flex items-center justify-between pt-2">
            <a 
                href="{{ route('orders.index') }}" 
                class="btn btn-secondary"
            >
                Batal
            </a>

            <div class="flex items-center gap-3">
                <!-- Save as Draft -->
                <button 
                    type="submit" 
                    @click="statusAction = 'draft'"
                    class="btn btn-dark"
                >
                    <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                    </svg>
                    <span>Simpan sebagai DRAFT</span>
                </button>

                <!-- Save & Confirm -->
                <button 
                    type="submit" 
                    @click="statusAction = 'confirm'"
                    class="btn btn-orchid btn-shimmer"
                >
                    <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Simpan &amp; KONFIRMASI</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
