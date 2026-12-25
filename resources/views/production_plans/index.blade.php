@extends('layouts.app')

@section('title', 'Production Planning - SIMANIS')

@section('content')
<div x-data="{
    deleteModal: {
        show: false,
        actionUrl: '',
        planNumber: ''
    },
    openDeleteModal(url, number) {
        this.deleteModal.actionUrl = url;
        this.deleteModal.planNumber = number;
        this.deleteModal.show = true;
    }
}" class="space-y-6">

    <!-- Header & Action -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold font-mono tracking-wider bg-teal-500/10 text-teal-400 border border-teal-500/20 uppercase">
                    PHASE 6 : PRODUCTION PLANNING
                </span>
                <span class="text-xs text-slate-500 font-mono">SIMANIS CONTROL</span>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight mt-1 flex items-center gap-2">
                <svg class="w-7 h-7 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                Production Planning & Scheduling
            </h1>
            <p class="text-sm text-slate-400 mt-0.5">
                Penjadwalan mesin rajut, alokasi shift & operator, penugasan batch benang, dan pencegahan bentrok kapasitas.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a 
                href="{{ route('production-plans.create') }}" 
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-teal-500 to-emerald-600 hover:from-teal-400 hover:to-emerald-500 text-slate-950 font-bold text-xs uppercase tracking-wider shadow-lg shadow-teal-950/50 transition-all duration-150 transform hover:-translate-y-0.5 active:translate-y-0"
            >
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                Buat Planning Baru
            </a>
        </div>
    </div>

    <!-- Flash Notifications -->
    @if(session('success'))
        <div class="flex items-center gap-3 p-4 rounded-xl bg-teal-500/10 border border-teal-500/30 text-teal-300 text-sm">
            <svg class="w-5 h-5 text-teal-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div class="flex-1 font-medium">{{ session('success') }}</div>
        </div>
    @endif

    @if(session('error'))
        <div class="flex items-center gap-3 p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-sm">
            <svg class="w-5 h-5 text-rose-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div class="flex-1 font-medium">{{ session('error') }}</div>
        </div>
    @endif

    <!-- Control Center Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Planning -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md relative overflow-hidden group hover:border-slate-700/80 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Rencana Produksi</span>
                <span class="p-2 rounded-xl bg-slate-800/80 text-teal-400 border border-slate-700/50">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold font-mono text-white">{{ number_format($stats['total_plans']) }}</span>
                <span class="text-xs text-slate-400">Plan Terdaftar</span>
            </div>
        </div>

        <!-- Terjadwal (Planned) -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md relative overflow-hidden group hover:border-slate-700/80 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Terjadwal (Planned)</span>
                <span class="p-2 rounded-xl bg-amber-500/10 text-amber-400 border border-amber-500/20">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold font-mono text-amber-400">{{ number_format($stats['planned_count']) }}</span>
                <span class="text-xs text-slate-400">Menunggu Eksekusi</span>
            </div>
        </div>

        <!-- In Progress -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md relative overflow-hidden group hover:border-slate-700/80 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Sedang Berjalan</span>
                <span class="p-2 rounded-xl bg-cyan-500/10 text-cyan-400 border border-cyan-500/20">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold font-mono text-cyan-400">{{ number_format($stats['in_progress_count']) }}</span>
                <span class="text-xs text-slate-400">Dalam Pengerjaan</span>
            </div>
        </div>

        <!-- Total Planned Weight (kg) -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md relative overflow-hidden group hover:border-slate-700/80 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Planned Weight</span>
                <span class="p-2 rounded-xl bg-teal-500/10 text-teal-400 border border-teal-500/20">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5 font-mono">
                <span class="text-2xl font-bold text-teal-300">{{ number_format($stats['total_planned_weight_kg'], 1, ',', '.') }}</span>
                <span class="text-xs text-slate-400">kg</span>
            </div>
        </div>
    </div>

    <!-- Quick Date Selector Bar (Melihat Planning per Tanggal) -->
    <div class="p-3 rounded-2xl bg-slate-900/60 border border-slate-800/80 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <span class="text-xs font-bold font-mono uppercase text-slate-400">Filter Jadwal:</span>
            <a 
                href="{{ route('production-plans.index', array_merge(request()->except('date'), ['date' => date('Y-m-d')])) }}" 
                class="px-3 py-1 rounded-lg text-xs font-semibold transition-all {{ request('date') === date('Y-m-d') ? 'bg-teal-500 text-slate-950 font-bold' : 'bg-slate-800 hover:bg-slate-700 text-slate-300' }}"
            >
                Hari Ini ({{ date('d/m') }})
            </a>
            <a 
                href="{{ route('production-plans.index', array_merge(request()->except('date'), ['date' => date('Y-m-d', strtotime('+1 day'))])) }}" 
                class="px-3 py-1 rounded-lg text-xs font-semibold transition-all {{ request('date') === date('Y-m-d', strtotime('+1 day')) ? 'bg-teal-500 text-slate-950 font-bold' : 'bg-slate-800 hover:bg-slate-700 text-slate-300' }}"
            >
                Besok ({{ date('d/m', strtotime('+1 day')) }})
            </a>
            @if(request()->filled('date'))
                <a 
                    href="{{ route('production-plans.index', request()->except('date')) }}" 
                    class="px-2.5 py-1 rounded-lg text-xs font-mono text-rose-400 bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/20"
                >
                    Tampilkan Semua Tanggal ✕
                </a>
            @endif
        </div>

        <div class="text-xs font-mono text-slate-400">
            @if(request()->filled('date'))
                Menampilkan Jadwal Tanggal: <strong class="text-teal-300">{{ date('d F Y', strtotime(request('date'))) }}</strong>
            @else
                Menampilkan seluruh arsip jadwal produksi
            @endif
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800/80 backdrop-blur-md">
        <form method="GET" action="{{ route('production-plans.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <!-- Search Query -->
            <div class="md:col-span-3 relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <input 
                    type="text" 
                    name="search" 
                    value="{{ request('search') }}"
                    placeholder="Cari Plan, Order, Mesin, Customer..." 
                    class="w-full pl-10 pr-4 py-2 bg-slate-950/60 border border-slate-800 rounded-xl text-xs text-white placeholder-slate-400 focus:outline-none focus:border-teal-500 font-mono"
                >
            </div>

            <!-- Tanggal -->
            <div class="md:col-span-2">
                <x-date-picker 
                    name="date" 
                    value="{{ request('date') }}" 
                    placeholder="DD/MM/YYYY" 
                />
            </div>

            <!-- Mesin -->
            <div class="md:col-span-2">
                <select 
                    name="machine_id" 
                    class="w-full px-3 py-2 bg-slate-950/60 border border-slate-800 rounded-xl text-xs text-slate-300 focus:outline-none focus:border-teal-500 font-medium"
                >
                    <option value="">-- Semua Mesin --</option>
                    @foreach($machines as $m)
                        <option value="{{ $m->id }}" {{ request('machine_id') == $m->id ? 'selected' : '' }}>
                            {{ $m->machine_code }} ({{ $m->machine_name }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Shift -->
            <div class="md:col-span-2">
                <select 
                    name="shift_id" 
                    class="w-full px-3 py-2 bg-slate-950/60 border border-slate-800 rounded-xl text-xs text-slate-300 focus:outline-none focus:border-teal-500 font-medium"
                >
                    <option value="">-- Semua Shift --</option>
                    @foreach($shifts as $s)
                        <option value="{{ $s->id }}" {{ request('shift_id') == $s->id ? 'selected' : '' }}>
                            {{ $s->shift_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Status -->
            <div class="md:col-span-2">
                <select 
                    name="status" 
                    class="w-full px-3 py-2 bg-slate-950/60 border border-slate-800 rounded-xl text-xs text-slate-300 focus:outline-none focus:border-teal-500 font-medium"
                >
                    <option value="">-- Semua Status --</option>
                    @foreach($statuses as $stKey => $stLabel)
                        <option value="{{ $stKey }}" {{ request('status') === $stKey ? 'selected' : '' }}>
                            {{ $stKey }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Buttons -->
            <div class="md:col-span-1 flex items-center gap-1.5">
                <button 
                    type="submit" 
                    class="w-full px-3 py-2 bg-slate-800 hover:bg-slate-700 text-teal-300 border border-slate-700 hover:border-teal-500/40 rounded-xl text-xs font-semibold transition-all flex items-center justify-center"
                    title="Terapkan Filter"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                </button>
            </div>
        </form>
    </div>

    <!-- Production Plans Table -->
    <div class="rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md overflow-hidden shadow-xl shadow-slate-950/20">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-800/80 bg-slate-950/40 text-[11px] font-mono uppercase tracking-wider text-slate-400">
                        <th class="py-3.5 px-4">Nomor Plan</th>
                        <th class="py-3.5 px-4">Jadwal & Shift</th>
                        <th class="py-3.5 px-4">Mesin Rajut</th>
                        <th class="py-3.5 px-4">Order Maklon & Item</th>
                        <th class="py-3.5 px-4 text-right">Rencana (kg)</th>
                        <th class="py-3.5 px-4">Batch Benang</th>
                        <th class="py-3.5 px-4">Operator</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50 text-xs">
                    @forelse($plans as $plan)
                        <tr class="hover:bg-slate-800/30 transition-colors group">
                            <!-- Nomor Plan -->
                            <td class="py-3.5 px-4">
                                <a 
                                    href="{{ route('production-plans.show', $plan) }}" 
                                    class="font-mono font-bold text-teal-300 hover:text-teal-200 transition-colors flex items-center gap-1.5"
                                >
                                    <span>{{ $plan->plan_number }}</span>
                                    <svg class="w-3.5 h-3.5 opacity-0 group-hover:opacity-100 transition-opacity" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                    </svg>
                                </a>
                                <div class="text-[10px] text-slate-400 font-mono mt-0.5">
                                    Dibuat: {{ $plan->created_at->format('d/m H:i') }}
                                </div>
                            </td>

                            <!-- Jadwal & Shift -->
                            <td class="py-3.5 px-4 font-mono">
                                <div class="font-bold text-white">{{ $plan->planned_date?->format('d/m/Y') }}</div>
                                <div class="text-[10px] text-amber-400 mt-0.5 flex items-center gap-1">
                                    <span>{{ $plan->shift?->shift_name }}</span>
                                    @if($plan->shift?->start_time)
                                        <span class="text-slate-400">({{ $plan->shift->start_time }} - {{ $plan->shift->end_time }})</span>
                                    @endif
                                </div>
                            </td>

                            <!-- Mesin Rajut -->
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-teal-400 font-mono">{{ $plan->machine?->machine_code }}</div>
                                <div class="text-[11px] text-slate-300">{{ $plan->machine?->machine_name }}</div>
                                <div class="text-[10px] text-slate-400">{{ $plan->machine?->location ?: 'Lantai 1' }}</div>
                            </td>

                            <!-- Order & Item Kain -->
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-white">
                                    <a href="{{ route('orders.show', $plan->order_id) }}" class="text-teal-300 hover:underline font-mono">
                                        {{ $plan->order?->order_number }}
                                    </a>
                                </div>
                                <div class="text-[11px] text-slate-400">
                                    {{ $plan->order?->customer?->customer_name }}
                                </div>
                                <div class="text-[10px] font-mono text-slate-400 mt-0.5">
                                    Item #{{ $plan->orderItem?->item_number }} • Gramasi: {{ $plan->orderItem?->grammage?->value_gram }} gr
                                </div>
                            </td>

                            <!-- Rencana Berat (kg) -->
                            <td class="py-3.5 px-4 text-right font-mono">
                                <div class="font-bold text-white text-sm">
                                    {{ number_format($plan->planned_weight_kg, 2, ',', '.') }} kg
                                </div>
                                @if($plan->actual_production_kg > 0)
                                    <div class="text-[10px] text-cyan-400">
                                        Aktual: {{ number_format($plan->actual_production_kg, 1) }} kg ({{ $plan->progress_percent }}%)
                                    </div>
                                @endif
                            </td>

                            <!-- Batch Benang -->
                            <td class="py-3.5 px-4 font-mono">
                                @if($plan->yarnBatch)
                                    <a href="{{ route('material.batches.show', $plan->yarn_batch_id) }}" class="text-slate-200 hover:text-teal-300 font-semibold">
                                        {{ $plan->yarnBatch->batch_number }}
                                    </a>
                                    <div class="text-[10px] text-slate-400">
                                        Sisa: {{ number_format($plan->yarnBatch->remaining_weight_kg, 1) }} kg
                                    </div>
                                @else
                                    <span class="text-slate-500 italic">Belum Diisi</span>
                                @endif
                            </td>

                            <!-- Operator -->
                            <td class="py-3.5 px-4">
                                @if($plan->operator)
                                    <div class="font-semibold text-slate-200">{{ $plan->operator->employee_name }}</div>
                                    <div class="text-[10px] font-mono text-slate-400">{{ $plan->operator->employee_code }}</div>
                                @else
                                    <span class="text-slate-500 italic">Operator Bebas</span>
                                @endif
                            </td>

                            <!-- Status -->
                            <td class="py-3.5 px-4 text-center">
                                @php $badge = $plan->status_badge; @endphp
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold font-mono tracking-wider border {{ $badge['bg'] }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $badge['dot'] }}"></span>
                                    {{ $badge['label'] }}
                                </span>
                            </td>

                            <!-- Aksi -->
                            <td class="py-3.5 px-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <!-- View Detail -->
                                    <a 
                                        href="{{ route('production-plans.show', $plan) }}" 
                                        class="p-1.5 rounded-lg bg-slate-800/80 hover:bg-slate-700 text-slate-300 hover:text-teal-300 transition-colors"
                                        title="Lihat Detail Planning"
                                    >
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </a>

                                    <!-- Edit (Only before production starts) -->
                                    @if($plan->canBeEdited())
                                        <a 
                                            href="{{ route('production-plans.edit', $plan) }}" 
                                            class="p-1.5 rounded-lg bg-slate-800/80 hover:bg-slate-700 text-slate-300 hover:text-amber-300 transition-colors"
                                            title="Ubah Rencana Produksi"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </a>
                                    @endif

                                    <!-- Delete -->
                                    @if($plan->canBeDeleted())
                                        <button 
                                            type="button" 
                                            @click="openDeleteModal('{{ route('production-plans.destroy', $plan) }}', '{{ $plan->plan_number }}')"
                                            class="p-1.5 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 hover:text-rose-300 border border-rose-500/20 transition-colors"
                                            title="Hapus Planning"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center">
                                <div class="max-w-sm mx-auto flex flex-col items-center">
                                    <div class="p-3 rounded-2xl bg-slate-800/80 border border-slate-700/50 text-slate-400 mb-3">
                                        <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                    </div>
                                    <h3 class="text-sm font-bold text-white">Belum Ada Rencana Produksi</h3>
                                    <p class="text-xs text-slate-400 mt-1 mb-4">
                                        Tidak ada jadwal produksi rajut yang sesuai dengan filter tanggal atau kriteria pencarian.
                                    </p>
                                    <a 
                                        href="{{ route('production-plans.create') }}" 
                                        class="px-4 py-2 rounded-xl bg-teal-500/20 text-teal-300 border border-teal-500/40 text-xs font-semibold hover:bg-teal-500/30 transition-all"
                                    >
                                        + Jadwalkan Planning Pertama
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($plans->hasPages())
            <div class="p-4 border-t border-slate-800/80 bg-slate-950/20">
                {{ $plans->links() }}
            </div>
        @endif
    </div>

    <!-- Delete Confirmation Modal -->
    <div 
        x-show="deleteModal.show" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
        <div 
            @click.away="deleteModal.show = false"
            class="w-full max-w-md p-6 rounded-2xl bg-slate-900 border border-slate-800 shadow-2xl space-y-4"
        >
            <div class="flex items-center gap-3">
                <div class="p-2.5 rounded-xl bg-rose-500/10 text-rose-400 border border-rose-500/20">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-white">Hapus Rencana Produksi</h3>
                    <p class="text-xs text-slate-400 font-mono" x-text="deleteModal.planNumber"></p>
                </div>
            </div>

            <p class="text-xs text-slate-300 leading-relaxed">
                Apakah Anda yakin ingin membatalkan dan menghapus rencana produksi ini? Tindakan ini hanya dapat dilakukan jika belum ada rekaman roll produksi yang diproses.
            </p>

            <form :action="deleteModal.actionUrl" method="POST" class="flex items-center justify-end gap-2 pt-2">
                @csrf
                @method('DELETE')
                <button 
                    type="button" 
                    @click="deleteModal.show = false"
                    class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition-colors"
                >
                    Batal
                </button>
                <button 
                    type="submit" 
                    class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold transition-colors shadow-lg shadow-rose-900/40"
                >
                    Hapus Planning
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
