@extends('layouts.app')

@section('title', 'Input Roll Produksi (Operator) - SIMANIS')

@section('content')
<div 
    x-data="{
        planId: '{{ old('production_plan_id', $selectedPlanId) }}',
        weightKg: '{{ old('weight_kg', '') }}',
        productionDatetime: '{{ old('production_datetime', now()->format('Y-m-d\TH:i')) }}',
        operatorId: '{{ old('operator_id', $selectedPlan?->operator_id ?? '') }}',
        notes: `{{ old('notes', '') }}`,
        
        // Data Plan Terpilih
        planData: {
            plan_number: '{{ $selectedPlan?->plan_number ?? '-' }}',
            order_number: '{{ $selectedPlan?->order?->order_number ?? '-' }}',
            customer_name: '{{ $selectedPlan?->order?->customer?->customer_name ?? '-' }}',
            item_number: '{{ $selectedPlan?->orderItem?->item_number ?? '-' }}',
            grammage: '{{ ($selectedPlan?->orderItem?->grammage?->value_gram ?? 0) . ' gr' }}',
            yarn: '{{ $selectedPlan?->orderItem?->yarn?->yarn_name ?? 'Bebas' }}',
            machine: '{{ $selectedPlan?->machine ? ($selectedPlan->machine->machine_code . ' - ' . $selectedPlan->machine->machine_name) : '-' }}',
            shift: '{{ $selectedPlan?->shift ? ($selectedPlan->shift->shift_name . ' (' . substr($selectedPlan->shift->start_time, 0, 5) . ' - ' . substr($selectedPlan->shift->end_time, 0, 5) . ')') : '-' }}',
            operator: '{{ $selectedPlan?->operator?->employee_name ?? 'Belum Ditentukan' }}',
            yarn_batch: '{{ $selectedPlan?->yarnBatch ? ($selectedPlan->yarnBatch->batch_number . ' (' . number_format($selectedPlan->yarnBatch->remaining_weight_kg, 1) . ' kg sisa)') : 'Tanpa Lot Benang' }}',
            stats: {
                target_order_kg: {{ $planStats['target_order_kg'] ?? 0 }},
                production_actual_kg: {{ $planStats['production_actual_kg'] ?? 0 }},
                remaining_target_kg: {{ $planStats['remaining_target_kg'] ?? 0 }},
                progress_percent: {{ $planStats['progress_percent'] ?? 0 }},
                target_plan_kg: {{ $planStats['target_plan_kg'] ?? 0 }},
                plan_actual_kg: {{ $planStats['plan_actual_kg'] ?? 0 }},
                plan_rolls_count: {{ $planStats['plan_rolls_count'] ?? 0 }}
            }
        },
        
        isLoadingStats: false,

        onPlanChange() {
            if (!this.planId) return;
            this.isLoadingStats = true;
            fetch(`{{ url('production-rolls/plans') }}/${this.planId}/stats`)
                .then(res => res.json())
                .then(data => {
                    this.planData = data;
                    if (data.operator_id) {
                        this.operatorId = data.operator_id;
                    }
                    this.isLoadingStats = false;
                    this.focusWeight();
                })
                .catch(() => {
                    this.isLoadingStats = false;
                });
        },

        focusWeight() {
            this.$nextTick(() => {
                const input = document.getElementById('weight_input');
                if (input) {
                    input.focus();
                    input.select();
                }
            });
        },

        addWeight(amount) {
            let current = parseFloat(this.weightKg) || 0;
            this.weightKg = (current + amount).toFixed(2);
            this.focusWeight();
        },

        setWeight(amount) {
            this.weightKg = amount.toFixed(2);
            this.focusWeight();
        }
    }"
    x-init="focusWeight()"
    class="space-y-5 max-w-5xl mx-auto"
>
    <!-- Operator High-Speed Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-slate-800">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded text-[10px] font-mono font-bold bg-teal-500/10 text-teal-400 border border-teal-500/20">
                    PHASE 7 : PRODUCTION ROLL
                </span>
                <span class="text-slate-500">•</span>
                <span class="text-xs text-slate-400 font-mono">LANTAI PRODUKSI RAJUT</span>
            </div>
            <h1 class="text-2xl font-black text-white tracking-tight mt-1 flex items-center gap-2">
                <svg class="w-7 h-7 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
                Input Timbangan Roll Rajut (High-Speed)
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">
                Pencatatan riil timbangan kain per roll. Order, Mesin, Shift & Operator otomatis terkunci dari Rencana Produksi (SPK).
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a 
                href="{{ route('production-rolls.index') }}" 
                class="px-3.5 py-2 rounded-xl bg-slate-900 border border-slate-800 hover:bg-slate-800 text-xs text-slate-300 font-semibold transition-all flex items-center gap-1.5"
            >
                <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                </svg>
                Riwayat Seluruh Roll
            </a>
        </div>
    </div>

    <!-- Success Notification & Last Generated Roll Badge -->
    @if(session('success') && session('last_roll_number'))
        <div class="p-4 rounded-2xl bg-gradient-to-r from-emerald-950/80 to-teal-950/60 border-2 border-emerald-500/60 shadow-xl shadow-emerald-950/30 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 animate-fade-in">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-400 border border-emerald-500/40 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-emerald-300">
                        Roll Berhasil Disimpan & Diberi Label!
                    </div>
                    <div class="flex items-baseline gap-2 mt-0.5">
                        <span class="text-xl font-black font-mono text-white tracking-wide">
                            {{ session('last_roll_number') }}
                        </span>
                        <span class="text-xs font-mono font-bold text-emerald-400">
                            ({{ session('last_roll_weight') }} KG)
                        </span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 self-end sm:self-center">
                <span class="px-3 py-1 rounded-lg bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 font-mono text-[11px] font-bold">
                    Siap Input Roll Berikutnya ↓
                </span>
            </div>
        </div>
    @endif

    <!-- 4 Live Production Monitoring Cards (Order Target, Actual, Remaining, Progress %) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <!-- Card 1: Target Order -->
        <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-md">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Target Order</span>
                <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
            </div>
            <div class="flex items-baseline gap-1 mt-2">
                <span class="text-2xl sm:text-3xl font-black font-mono text-white" x-text="Number(planData.stats.target_order_kg).toLocaleString('id-ID', {minimumFractionDigits: 1, maximumFractionDigits: 1})">
                    {{ number_format($planStats['target_order_kg'], 1, ',', '.') }}
                </span>
                <span class="text-xs font-bold text-slate-400">KG</span>
            </div>
            <div class="text-[10px] text-slate-500 mt-0.5 font-mono">
                Item #<span x-text="planData.item_number"></span>
            </div>
        </div>

        <!-- Card 2: Production Actual -->
        <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-md">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Realisasi Aktual</span>
                <span class="w-2 h-2 rounded-full bg-teal-400"></span>
            </div>
            <div class="flex items-baseline gap-1 mt-2">
                <span class="text-2xl sm:text-3xl font-black font-mono text-teal-300" x-text="Number(planData.stats.production_actual_kg).toLocaleString('id-ID', {minimumFractionDigits: 1, maximumFractionDigits: 1})">
                    {{ number_format($planStats['production_actual_kg'], 1, ',', '.') }}
                </span>
                <span class="text-xs font-bold text-slate-400">KG</span>
            </div>
            <div class="text-[10px] text-teal-400/80 mt-0.5 font-mono">
                Plan ini: <span x-text="Number(planData.stats.plan_actual_kg).toFixed(1)"></span> kg (<span x-text="planData.stats.plan_rolls_count"></span> roll)
            </div>
        </div>

        <!-- Card 3: Remaining Target -->
        <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-md">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Sisa Target</span>
                <span class="w-2 h-2 rounded-full" :class="planData.stats.remaining_target_kg <= 0 ? 'bg-emerald-400' : 'bg-amber-400'"></span>
            </div>
            <div class="flex items-baseline gap-1 mt-2">
                <span class="text-2xl sm:text-3xl font-black font-mono" :class="planData.stats.remaining_target_kg <= 0 ? 'text-emerald-400' : 'text-amber-400'" x-text="Number(planData.stats.remaining_target_kg).toLocaleString('id-ID', {minimumFractionDigits: 1, maximumFractionDigits: 1})">
                    {{ number_format($planStats['remaining_target_kg'], 1, ',', '.') }}
                </span>
                <span class="text-xs font-bold text-slate-400">KG</span>
            </div>
            <div class="text-[10px] text-slate-500 mt-0.5 font-mono">
                <span x-text="planData.stats.remaining_target_kg <= 0 ? 'Target Terpenuhi' : 'Menunggu Rajut'"></span>
            </div>
        </div>

        <!-- Card 4: Progress % -->
        <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-md">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Pencapaian</span>
                <span class="font-mono text-xs font-bold text-teal-400" x-text="planData.stats.progress_percent + '%'">
                    {{ $planStats['progress_percent'] }}%
                </span>
            </div>
            <div class="mt-3">
                <div class="w-full bg-slate-950 rounded-full h-3 border border-slate-800 overflow-hidden">
                    <div 
                        class="bg-gradient-to-r from-teal-500 to-emerald-400 h-full rounded-full transition-all duration-300"
                        :style="`width: ${Math.min(100, planData.stats.progress_percent)}%`"
                    ></div>
                </div>
            </div>
            <div class="flex justify-between items-center text-[10px] font-mono text-slate-400 mt-1.5">
                <span>0%</span>
                <span>100% TARGET</span>
            </div>
        </div>
    </div>

    <!-- Main High-Speed Input Form -->
    <form action="{{ route('production-rolls.store') }}" method="POST" class="space-y-5" @submit="isLoadingStats = true">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            
            <!-- Left Panel: SPK Plan Selector & Locked Details (5 cols) -->
            <div class="lg:col-span-5 space-y-4">
                
                <!-- Plan Selector Card -->
                <div class="p-5 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-md space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-2.5">
                        <label class="text-xs font-bold uppercase tracking-wider text-white flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                            1. Pilih Rencana Produksi (SPK) <span class="text-rose-400">*</span>
                        </label>
                        <span x-show="isLoadingStats" class="text-[10px] text-teal-400 animate-pulse font-mono" x-cloak>
                            Memuat...
                        </span>
                    </div>

                    <div class="space-y-2">
                        <select 
                            name="production_plan_id" 
                            x-model="planId" 
                            @change="onPlanChange()"
                            required
                            class="w-full px-3.5 py-3 rounded-xl bg-slate-950 border border-slate-700 hover:border-teal-500 text-white text-sm focus:outline-none focus:ring-2 focus:ring-teal-500/40 focus:border-teal-500 transition-all font-mono font-bold"
                        >
                            <option value="">-- PILIH SPK RENCANA PRODUKSI --</option>
                            @foreach($plans as $p)
                                <option value="{{ $p->id }}" {{ $selectedPlanId == $p->id ? 'selected' : '' }}>
                                    {{ $p->plan_number }} | Mesin {{ $p->machine?->machine_code }} | Shift {{ $p->shift?->shift_name }} ({{ $p->order?->customer?->customer_name }})
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-slate-400">
                            Operator terikat pada SPK. Order, mesin, dan shift otomatis terkunci dari sistem.
                        </p>
                        @error('production_plan_id')
                            <p class="text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Read-Only Plan Context Display -->
                    <div class="p-3.5 rounded-xl bg-slate-950/80 border border-slate-800/80 space-y-2 text-xs">
                        <div class="flex justify-between items-start py-1 border-b border-slate-900">
                            <span class="text-slate-400">Order & Customer:</span>
                            <span class="font-bold text-white text-right">
                                <span x-text="planData.order_number"></span> — <span class="text-teal-300" x-text="planData.customer_name"></span>
                            </span>
                        </div>
                        <div class="flex justify-between items-start py-1 border-b border-slate-900">
                            <span class="text-slate-400">Kain / Gramasi:</span>
                            <span class="font-semibold text-slate-200 text-right">
                                Item #<span x-text="planData.item_number"></span> (<span x-text="planData.grammage"></span>)
                            </span>
                        </div>
                        <div class="flex justify-between items-start py-1 border-b border-slate-900">
                            <span class="text-slate-400">Mesin Rajut:</span>
                            <span class="font-mono font-bold text-amber-300" x-text="planData.machine"></span>
                        </div>
                        <div class="flex justify-between items-start py-1 border-b border-slate-900">
                            <span class="text-slate-400">Shift Kerja:</span>
                            <span class="font-medium text-slate-300" x-text="planData.shift"></span>
                        </div>
                        <div class="flex justify-between items-start py-1 border-b border-slate-900">
                            <span class="text-slate-400">Lot Benang (Batch):</span>
                            <span class="font-mono text-cyan-300" x-text="planData.yarn_batch"></span>
                        </div>
                        <div class="flex justify-between items-start py-1">
                            <span class="text-slate-400">Operator Bertugas:</span>
                            <span class="font-bold text-white" x-text="planData.operator"></span>
                        </div>
                    </div>
                </div>

                <!-- Fallback Operator Selection (if plan has no operator) -->
                <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800 text-xs space-y-2">
                    <label class="block font-semibold text-slate-300">
                        Operator Mesin Penimbang
                    </label>
                    <select 
                        name="operator_id" 
                        x-model="operatorId"
                        class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:outline-none focus:ring-1 focus:ring-teal-500"
                    >
                        <option value="">-- Sesuai Rencana Produksi / Otomatis Akun --</option>
                        @foreach($operators as $op)
                            <option value="{{ $op->id }}">
                                {{ $op->employee_code }} — {{ $op->employee_name }} ({{ $op->position ?? 'Operator' }})
                            </option>
                        @endforeach
                    </select>
                </div>

            </div>

            <!-- Right Panel: High-Speed Scale Input (7 cols) -->
            <div class="lg:col-span-7 space-y-4">
                
                <div class="p-6 rounded-2xl bg-slate-900/90 border-2 border-teal-500/40 shadow-2xl shadow-teal-950/30 space-y-5">
                    
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                        <div class="flex items-center gap-2">
                            <span class="w-7 h-7 rounded-lg bg-teal-500/20 text-teal-400 font-black text-sm flex items-center justify-center font-mono">2</span>
                            <h2 class="text-base font-bold text-white uppercase tracking-wider">Timbangan Roll (KG)</h2>
                        </div>
                        <span class="text-xs font-mono text-emerald-400 font-bold bg-emerald-950/60 border border-emerald-500/30 px-2.5 py-1 rounded-lg">
                            Wajib > 0 KG
                        </span>
                    </div>

                    <!-- Big Touchable Weight Input Field -->
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider">
                            Masukkan Berat Hasil Timbangan <span class="text-rose-400">*</span>
                        </label>
                        <div class="relative">
                            <input 
                                type="number" 
                                id="weight_input"
                                name="weight_kg" 
                                step="0.01" 
                                min="0.01" 
                                x-model="weightKg" 
                                required
                                autofocus
                                placeholder="0.00"
                                class="w-full h-20 px-5 text-4xl sm:text-5xl font-black font-mono text-emerald-300 bg-slate-950 border-2 border-slate-700 focus:border-teal-400 rounded-2xl focus:outline-none focus:ring-4 focus:ring-teal-500/20 transition-all pr-20 text-right tracking-tight placeholder-slate-800 shadow-inner"
                            >
                            <span class="absolute right-5 top-1/2 -translate-y-1/2 text-base sm:text-lg font-black font-mono text-slate-500 pointer-events-none">
                                KG
                            </span>
                        </div>
                        @error('weight_kg')
                            <p class="text-xs text-rose-400 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Quick Preset Helper Buttons for Mobile / Touchpad -->
                    <div class="space-y-2">
                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Preset Cepat Bobot Roll:</span>
                        <div class="grid grid-cols-4 gap-2">
                            <button 
                                type="button" 
                                @click="setWeight(20.0)"
                                class="py-2.5 rounded-xl bg-slate-950 border border-slate-800 hover:border-teal-500 text-teal-300 text-xs sm:text-sm font-mono font-bold transition-all hover:bg-slate-800"
                            >
                                20.0 kg
                            </button>
                            <button 
                                type="button" 
                                @click="setWeight(24.5)"
                                class="py-2.5 rounded-xl bg-slate-950 border border-slate-800 hover:border-teal-500 text-teal-300 text-xs sm:text-sm font-mono font-bold transition-all hover:bg-slate-800"
                            >
                                24.5 kg
                            </button>
                            <button 
                                type="button" 
                                @click="setWeight(25.0)"
                                class="py-2.5 rounded-xl bg-slate-950 border border-slate-800 hover:border-teal-500 text-teal-300 text-xs sm:text-sm font-mono font-bold transition-all hover:bg-slate-800"
                            >
                                25.0 kg
                            </button>
                            <button 
                                type="button" 
                                @click="setWeight(28.0)"
                                class="py-2.5 rounded-xl bg-slate-950 border border-slate-800 hover:border-teal-500 text-teal-300 text-xs sm:text-sm font-mono font-bold transition-all hover:bg-slate-800"
                            >
                                28.0 kg
                            </button>
                        </div>
                        <div class="grid grid-cols-4 gap-2 pt-1">
                            <button 
                                type="button" 
                                @click="addWeight(0.5)"
                                class="py-2 rounded-lg bg-slate-900 border border-slate-800 text-slate-300 text-xs font-mono transition-all hover:bg-slate-800"
                            >
                                +0.5 kg
                            </button>
                            <button 
                                type="button" 
                                @click="addWeight(1.0)"
                                class="py-2 rounded-lg bg-slate-900 border border-slate-800 text-slate-300 text-xs font-mono transition-all hover:bg-slate-800"
                            >
                                +1.0 kg
                            </button>
                            <button 
                                type="button" 
                                @click="addWeight(2.0)"
                                class="py-2 rounded-lg bg-slate-900 border border-slate-800 text-slate-300 text-xs font-mono transition-all hover:bg-slate-800"
                            >
                                +2.0 kg
                            </button>
                            <button 
                                type="button" 
                                @click="weightKg = ''; focusWeight()"
                                class="py-2 rounded-lg bg-rose-950/40 border border-rose-800/60 text-rose-300 text-xs font-mono transition-all hover:bg-rose-900/50"
                            >
                                Reset C
                            </button>
                        </div>
                    </div>

                    <!-- Production Date & Time & Notes -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <div class="space-y-1">
                            <label class="block text-[11px] font-semibold text-slate-400">
                                Waktu Penimbangan <span class="text-rose-400">*</span>
                            </label>
                            <input 
                                type="datetime-local" 
                                name="production_datetime" 
                                x-model="productionDatetime"
                                required
                                class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-mono focus:outline-none focus:ring-1 focus:ring-teal-500"
                            >
                        </div>
                        <div class="space-y-1">
                            <label class="block text-[11px] font-semibold text-slate-400">
                                Catatan Roll (Opsional)
                            </label>
                            <input 
                                type="text" 
                                name="notes" 
                                x-model="notes"
                                placeholder="Contoh: Sambungan benang, jarum aman..."
                                class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs focus:outline-none focus:ring-1 focus:ring-teal-500"
                            >
                        </div>
                    </div>

                    <!-- Big Touch Save Button -->
                    <div class="pt-3">
                        <button 
                            type="submit" 
                            :disabled="!planId || !weightKg || parseFloat(weightKg) <= 0"
                            class="w-full h-16 rounded-2xl font-black text-base uppercase tracking-wider transition-all duration-200 flex items-center justify-center gap-3 shadow-2xl"
                            :class="{
                                'bg-gradient-to-r from-teal-500 to-emerald-500 hover:from-teal-400 hover:to-emerald-400 text-slate-950 shadow-teal-500/25 cursor-pointer transform hover:-translate-y-0.5 active:translate-y-0': planId && weightKg && parseFloat(weightKg) > 0,
                                'bg-slate-800 text-slate-500 border border-slate-700 cursor-not-allowed': !planId || !weightKg || parseFloat(weightKg) <= 0
                            }"
                        >
                            <svg class="w-6 h-6 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                            </svg>
                            <span>SIMPAN ROLL PRODUKSI (ENTER)</span>
                        </button>
                    </div>

                </div>

            </div>

        </div>
    </form>

    <!-- Recent 5 Rolls Today (Lantai Produksi Live Feed) -->
    @if($recentRolls->isNotEmpty())
        <div class="p-5 rounded-2xl bg-slate-900/60 border border-slate-800/80 space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-300 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    5 Roll Terakhir yang Diinput Hari Ini
                </h3>
                <span class="text-[11px] font-mono text-slate-500">Live Feedback</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                @foreach($recentRolls as $r)
                    <div class="p-3 rounded-xl bg-slate-950/70 border border-slate-800/70 space-y-1">
                        <div class="flex items-center justify-between text-[11px] font-mono">
                            <span class="font-bold text-teal-300">{{ $r->roll_number }}</span>
                            <span class="px-1.5 py-0.2 rounded text-[9px] font-bold {{ $r->status_badge_classes }}">
                                {{ $r->status }}
                            </span>
                        </div>
                        <div class="flex items-baseline justify-between pt-1">
                            <span class="text-lg font-black font-mono text-white">
                                {{ number_format($r->weight_kg, 2) }} <span class="text-[10px] text-slate-400 font-normal">kg</span>
                            </span>
                            <span class="text-[10px] text-slate-400 font-mono">
                                {{ $r->machine?->machine_code }}
                            </span>
                        </div>
                        <div class="text-[10px] text-slate-500 font-mono truncate">
                            {{ $r->production_datetime?->format('H:i:s') }} • {{ $r->operator?->employee_name ?? 'Operator' }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>
@endsection
