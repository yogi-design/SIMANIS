@extends('layouts.app')

@section('title', 'Edit Order ' . $order->order_number . ' - SIMANIS')

@section('content')
<div 
    x-data="{
        customerId: '{{ old('customer_id', $order->customer_id) }}',
        orderDate: '{{ old('order_date', $order->order_date?->format('Y-m-d')) }}',
        deadline: '{{ old('deadline', $order->deadline?->format('Y-m-d')) }}',
        notes: `{{ old('notes', $order->notes) }}`,
        statusAction: 'draft',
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
                @foreach($order->items as $idx => $it)
                    {
                        id: {{ $idx }},
                        grammage_id: '{{ $it->grammage_id }}',
                        yarn_id: '{{ $it->yarn_id }}',
                        target_kg: '{{ (float) $it->target_kg }}',
                        tariff_per_kg: '{{ (float) $it->tariff_per_kg }}',
                        tariff_id: '{{ $it->tariff_id }}',
                        notes: `{{ $it->notes }}`,
                        hasTariff: {{ $it->tariff_id ? 'true' : 'false' }}
                    },
                @endforeach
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
    class="space-y-6 max-w-6xl mx-auto"
>
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('orders.show', $order) }}" class="text-xs font-semibold text-slate-400 hover:text-teal-400 transition-colors flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Kembali ke Detail Order
                </a>
                <span class="text-slate-600">•</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20">
                    EDIT DRAFT
                </span>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight mt-1 flex items-center gap-2">
                <svg class="w-7 h-7 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                Edit Draft Order: {{ $order->order_number }}
            </h1>
            <p class="text-sm text-slate-400 mt-0.5">
                Perbarui data pelanggan, jadwal pengerjaan, dan alokasi item kain sebelum konfirmasi.
            </p>
        </div>

        <!-- Status Badge -->
        <div class="p-3 px-4 rounded-xl bg-slate-900/80 border border-slate-800 text-right">
            <div class="text-[10px] font-mono uppercase tracking-wider text-slate-400">Nomor Order:</div>
            <div class="text-base font-mono font-bold text-teal-300">
                {{ $order->order_number }}
            </div>
            <div class="text-[10px] text-slate-400 font-mono mt-0.5">Status: <span class="text-amber-400 font-bold">DRAFT</span></div>
        </div>
    </div>

    <!-- Error Alert -->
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

    <!-- Form -->
    <form action="{{ route('orders.update', $order) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="status_action" x-model="statusAction">

        <!-- Section 1: Customer & Schedule -->
        <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800/80 backdrop-blur-md space-y-4 shadow-xl">
            <div class="flex items-center gap-2 pb-3 border-b border-slate-800">
                <span class="w-2.5 h-2.5 rounded-full bg-teal-400"></span>
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-200">1. Data Pelanggan & Jadwal Order</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Customer -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Customer Maklon <span class="text-rose-400">*</span>
                    </label>
                    <select 
                        name="customer_id" 
                        x-model="customerId" 
                        @change="onCustomerChange()"
                        required
                        class="w-full px-3.5 py-2.5 bg-slate-950/80 border border-slate-700 rounded-xl text-xs text-white focus:outline-none focus:border-teal-500 focus:ring-1 focus:ring-teal-500 font-medium"
                    >
                        <option value="">-- Pilih Customer --</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}">
                                {{ $c->customer_name }} ({{ $c->customer_code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Order Date -->
                <x-date-picker 
                    name="order_date" 
                    id="order_date" 
                    value="{{ old('order_date', $order->order_date?->format('Y-m-d')) }}" 
                    label="Tanggal Order" 
                    placeholder="DD/MM/YYYY" 
                    required 
                />

                <!-- Deadline -->
                <div>
                    <x-date-picker 
                        name="deadline" 
                        id="deadline" 
                        value="{{ old('deadline', $order->deadline?->format('Y-m-d')) }}" 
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
                    placeholder="Catatan kontrak..."
                    class="w-full px-3.5 py-2.5 bg-slate-950/80 border border-slate-700 rounded-xl text-xs text-white placeholder-slate-400 focus:outline-none focus:border-teal-500"
                >{{ old('notes', $order->notes) }}</textarea>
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

            <!-- Items Repeater -->
            <div class="space-y-3">
                <template x-for="(item, index) in items" :key="item.id">
                    <div class="p-4 rounded-xl bg-slate-950/60 border border-slate-800 hover:border-slate-700/80 transition-all space-y-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded bg-slate-800 text-teal-400 font-mono text-[11px] font-bold">
                                    Item #<span x-text="index + 1"></span>
                                </span>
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

                            <!-- Benang -->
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

                            <!-- Snapshot Tarif -->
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

                            <!-- Subtotal -->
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
                                placeholder="Catatan spesifik item ini..." 
                                class="w-full px-3 py-1.5 bg-slate-900/40 border border-slate-800 rounded-lg text-xs text-slate-300 placeholder-slate-400 focus:outline-none focus:border-teal-500"
                            >
                        </div>
                    </div>
                </template>
            </div>

            <!-- Grand Totals Footer -->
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

        <!-- Form Actions -->
        <div class="flex items-center justify-between pt-2">
            <a 
                href="{{ route('orders.show', $order) }}" 
                class="btn btn-secondary"
            >
                Batal
            </a>

            <div class="flex items-center gap-3">
                <!-- Update as Draft -->
                <button 
                    type="submit" 
                    @click="statusAction = 'draft'"
                    class="btn btn-dark"
                >
                    <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                    </svg>
                    <span>Simpan Perubahan Draft</span>
                </button>

                <!-- Update & Confirm -->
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
