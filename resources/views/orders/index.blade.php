@extends('layouts.app')

@section('title', 'Order Management - SIMANIS')

@section('content')
<div x-data="{
    confirmModal: {
        show: false,
        actionUrl: '',
        orderNumber: ''
    },
    deleteModal: {
        show: false,
        actionUrl: '',
        orderNumber: ''
    },
    openConfirmModal(url, number) {
        this.confirmModal.actionUrl = url;
        this.confirmModal.orderNumber = number;
        this.confirmModal.show = true;
    },
    openDeleteModal(url, number) {
        this.deleteModal.actionUrl = url;
        this.deleteModal.orderNumber = number;
        this.deleteModal.show = true;
    }
}" class="space-y-6">

    <!-- Page Header & Action -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold font-mono tracking-wider bg-teal-500/10 text-teal-400 border border-teal-500/20 uppercase">
                    PHASE 4 : OPERATIONS
                </span>
                <span class="text-xs text-slate-500 font-mono">SIMANIS CONTROL</span>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight mt-1 flex items-center gap-2">
                <svg class="w-7 h-7 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                </svg>
                Order Management
            </h1>
            <p class="text-sm text-slate-400 mt-0.5">
                Pengelolaan kontrak maklon rajut, alokasi item produksi, snapshot tarif, dan pelacakan siklus hidup order.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a 
                href="{{ route('orders.create') }}" 
                class="btn btn-orchid btn-shimmer"
            >
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span>Buat Order Baru</span>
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
        <!-- Total Orders -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md relative overflow-hidden group hover:border-slate-700/80 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Order Maklon</span>
                <span class="p-2 rounded-xl bg-slate-800/80 text-teal-400 border border-slate-700/50">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold font-mono text-white">{{ number_format($stats['total']) }}</span>
                <span class="text-xs text-slate-400">Order Terdaftar</span>
            </div>
        </div>

        <!-- Draft Orders -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md relative overflow-hidden group hover:border-slate-700/80 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Draft Order</span>
                <span class="p-2 rounded-xl bg-slate-800/80 text-slate-400 border border-slate-700/50">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold font-mono text-slate-300">{{ number_format($stats['draft']) }}</span>
                <span class="text-xs text-slate-400">Perlu Konfirmasi</span>
            </div>
        </div>

        <!-- Active Operations -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md relative overflow-hidden group hover:border-slate-700/80 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Produksi Aktif</span>
                <span class="p-2 rounded-xl bg-cyan-500/10 text-cyan-400 border border-cyan-500/20">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold font-mono text-cyan-400">{{ number_format($stats['active']) }}</span>
                <span class="text-xs text-slate-400">Confirmed s/d Ready</span>
            </div>
        </div>

        <!-- Completed Orders -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md relative overflow-hidden group hover:border-slate-700/80 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Order Selesai</span>
                <span class="p-2 rounded-xl bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold font-mono text-emerald-400">{{ number_format($stats['completed']) }}</span>
                <span class="text-xs text-slate-400">Telah Diselesaikan</span>
            </div>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800/80 backdrop-blur-md">
        <form method="GET" action="{{ route('orders.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <!-- Search Query -->
            <div class="md:col-span-5 relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <input 
                    type="text" 
                    name="search" 
                    value="{{ request('search') }}"
                    placeholder="Cari Nomor Order, Customer, Catatan..." 
                    class="w-full pl-10 pr-4 py-2 bg-slate-950/60 border border-slate-800 rounded-xl text-xs text-white placeholder-slate-400 focus:outline-none focus:border-teal-500 focus:ring-1 focus:ring-teal-500 transition-all font-mono"
                >
            </div>

            <!-- Filter Customer -->
            <div class="md:col-span-3">
                <select 
                    name="customer_id" 
                    class="w-full px-3 py-2 bg-slate-950/60 border border-slate-800 rounded-xl text-xs text-slate-300 focus:outline-none focus:border-teal-500 focus:ring-1 focus:ring-teal-500 transition-all"
                >
                    <option value="">-- Semua Customer --</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" {{ request('customer_id') == $c->id ? 'selected' : '' }}>
                            {{ $c->customer_name }} ({{ $c->customer_code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Status -->
            <div class="md:col-span-2">
                <select 
                    name="status" 
                    class="w-full px-3 py-2 bg-slate-950/60 border border-slate-800 rounded-xl text-xs text-slate-300 focus:outline-none focus:border-teal-500 focus:ring-1 focus:ring-teal-500 transition-all"
                >
                    <option value="">-- Semua Status --</option>
                    @foreach($statuses as $code => $label)
                        <option value="{{ $code }}" {{ request('status') === $code ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Buttons -->
            <div class="md:col-span-2 flex items-center gap-2">
                <button 
                    type="submit" 
                    class="flex-1 px-3 py-2 bg-slate-800 hover:bg-slate-700 text-teal-300 border border-slate-700 hover:border-teal-500/40 rounded-xl text-xs font-semibold transition-all flex items-center justify-center gap-1.5"
                >
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                    Filter
                </button>
                @if(request()->hasAny(['search', 'customer_id', 'status']))
                    <a 
                        href="{{ route('orders.index') }}" 
                        class="p-2 bg-slate-800/60 hover:bg-slate-800 text-slate-400 hover:text-rose-400 rounded-xl border border-slate-800 transition-all"
                        title="Reset Filter"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Orders Data Table -->
    <div class="rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md overflow-hidden shadow-xl shadow-slate-950/20">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-800/80 bg-slate-950/40 text-[11px] font-mono uppercase tracking-wider text-slate-400">
                        <th class="py-3.5 px-4">Nomor Order</th>
                        <th class="py-3.5 px-4">Customer</th>
                        <th class="py-3.5 px-4">Tanggal & Deadline</th>
                        <th class="py-3.5 px-4 text-right">Target (kg)</th>
                        <th class="py-3.5 px-4 min-w-[140px]">Progres Produksi</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-center">Otorisasi</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50 text-xs">
                    @forelse($orders as $order)
                        <tr class="hover:bg-slate-800/30 transition-colors group">
                            <!-- Nomor Order -->
                            <td class="py-3.5 px-4">
                                <a 
                                    href="{{ route('orders.show', $order) }}" 
                                    class="font-mono font-bold text-teal-300 hover:text-teal-200 transition-colors flex items-center gap-1.5"
                                >
                                    <span>{{ $order->order_number }}</span>
                                    <svg class="w-3.5 h-3.5 opacity-0 group-hover:opacity-100 transition-opacity" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                    </svg>
                                </a>
                                <div class="text-[10px] text-slate-400 font-mono mt-0.5">
                                    {{ $order->items->count() }} item kain
                                </div>
                            </td>

                            <!-- Customer -->
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-white">{{ $order->customer?->customer_name }}</div>
                                <div class="text-[11px] font-mono text-slate-400 flex items-center gap-2">
                                    <span>{{ $order->customer?->customer_code }}</span>
                                    @if($order->customer?->phone)
                                        <span class="text-slate-400">• {{ $order->customer->phone }}</span>
                                    @endif
                                </div>
                            </td>

                            <!-- Tanggal & Deadline -->
                            <td class="py-3.5 px-4">
                                <div class="text-slate-300 flex items-center gap-1">
                                    <svg class="w-3 h-3 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <span>{{ $order->order_date?->format('d/m/Y') }}</span>
                                </div>
                                <div class="text-[11px] mt-0.5 flex items-center gap-1 {{ $order->deadline && $order->deadline->isPast() && $order->status !== 'COMPLETED' ? 'text-rose-400 font-semibold' : 'text-slate-400' }}">
                                    <span>DL: {{ $order->deadline ? $order->deadline->format('d/m/Y') : '-' }}</span>
                                    @if($order->deadline && $order->deadline->isPast() && $order->status !== 'COMPLETED')
                                        <span class="text-[9px] px-1 py-0.2 bg-rose-500/20 text-rose-300 rounded font-mono">OVERDUE</span>
                                    @endif
                                </div>
                            </td>

                            <!-- Target (kg) -->
                            <td class="py-3.5 px-4 text-right">
                                <div class="font-mono font-bold text-white text-sm">
                                    {{ number_format($order->total_target_kg, 1, ',', '.') }}
                                    <span class="text-[10px] font-normal text-slate-400">kg</span>
                                </div>
                                <div class="text-[10px] text-teal-400/80 font-mono mt-0.5">
                                    Rp {{ number_format($order->total_estimated_amount, 0, ',', '.') }}
                                </div>
                            </td>

                            <!-- Progres Produksi -->
                            <td class="py-3.5 px-4">
                                <div class="flex items-center justify-between text-[11px] font-mono mb-1">
                                    <span class="text-slate-400">{{ number_format($order->actual_production_kg, 1) }} / {{ number_format($order->total_target_kg, 1) }} kg</span>
                                    <span class="font-bold {{ $order->progress_percent >= 100 ? 'text-emerald-400' : 'text-teal-400' }}">{{ $order->progress_percent }}%</span>
                                </div>
                                <div class="w-full bg-slate-800 rounded-full h-1.5 overflow-hidden">
                                    <div 
                                        class="h-1.5 rounded-full transition-all duration-500 {{ $order->progress_percent >= 100 ? 'bg-gradient-to-r from-teal-500 to-emerald-400' : 'bg-teal-500' }}"
                                        style="width: {{ $order->progress_percent }}%"
                                    ></div>
                                </div>
                            </td>

                            <!-- Status -->
                            <td class="py-3.5 px-4 text-center">
                                @php $badge = $order->status_badge; @endphp
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold font-mono tracking-wider border {{ $badge['bg'] }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $badge['dot'] }}"></span>
                                    {{ $badge['label'] }}
                                </span>
                            </td>

                            <!-- Otorisasi / Approval -->
                            <td class="py-3.5 px-4 text-center">
                                @if($order->approved_at)
                                    <span class="inline-flex items-center gap-1 text-[11px] text-emerald-400 font-medium">
                                        <svg class="w-3.5 h-3.5 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                        </svg>
                                        <span>Approved</span>
                                    </span>
                                    <div class="text-[10px] text-slate-400 font-mono">
                                        {{ $order->approver?->username ?? 'System' }}
                                    </div>
                                @else
                                    <span class="text-[11px] text-slate-400 font-mono italic">
                                        Menunggu Approval
                                    </span>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="py-3.5 px-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <!-- Detail -->
                                    <a 
                                        href="{{ route('orders.show', $order) }}" 
                                        class="btn-icon btn-icon-teal p-1.5 rounded-lg bg-slate-800/80 text-slate-300 hover:text-teal-300 transition-colors"
                                        title="Lihat Detail Order"
                                    >
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </a>

                                    <!-- Edit Draft -->
                                    @if($order->canBeEdited())
                                        <a 
                                            href="{{ route('orders.edit', $order) }}" 
                                            class="btn-icon btn-icon-amber p-1.5 rounded-lg bg-slate-800/80 text-slate-300 hover:text-amber-300 transition-colors"
                                            title="Edit Draft Order"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </a>

                                        <!-- Quick Confirm Button -->
                                        <button 
                                            type="button"
                                            @click="openConfirmModal('{{ route('orders.confirm', $order) }}', '{{ $order->order_number }}')"
                                            class="btn-icon btn-icon-orchid p-1.5 rounded-lg bg-violet-500/10 hover:bg-violet-500/20 text-violet-400 hover:text-violet-300 border border-violet-500/20 transition-colors"
                                            title="Konfirmasi Order"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </button>
                                    @endif

                                    <!-- Delete (Only DRAFT) -->
                                    @if($order->canBeDeleted())
                                        <button 
                                            type="button"
                                            @click="openDeleteModal('{{ route('orders.destroy', $order) }}', '{{ $order->order_number }}')"
                                            class="btn-icon btn-icon-danger p-1.5 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 hover:text-rose-300 border border-rose-500/20 transition-colors"
                                            title="Hapus Order"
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
                            <td colspan="8" class="py-12 text-center">
                                <div class="max-w-sm mx-auto flex flex-col items-center">
                                    <div class="p-3 rounded-2xl bg-slate-800/80 border border-slate-700/50 text-slate-400 mb-3">
                                        <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                        </svg>
                                    </div>
                                    <h3 class="text-sm font-bold text-white">Belum Ada Order Ditemukan</h3>
                                    <p class="text-xs text-slate-400 mt-1 mb-4">
                                        Tidak ada pesanan maklon yang sesuai dengan filter pencarian saat ini.
                                    </p>
                                    <a 
                                        href="{{ route('orders.create') }}" 
                                        class="px-4 py-2 rounded-xl bg-teal-500/20 text-teal-300 border border-teal-500/40 text-xs font-semibold hover:bg-teal-500/30 transition-all"
                                    >
                                        + Buat Order Pertama
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($orders->hasPages())
            <div class="p-4 border-t border-slate-800/80 bg-slate-950/20">
                {{ $orders->links() }}
            </div>
        @endif
    </div>

    <!-- Confirm Modal -->
    <div 
        x-show="confirmModal.show" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
        <div 
            @click.away="confirmModal.show = false"
            class="w-full max-w-md p-6 rounded-2xl bg-slate-900 border border-slate-800 shadow-2xl space-y-4"
        >
            <div class="flex items-center gap-3">
                <div class="p-2.5 rounded-xl bg-blue-500/10 text-blue-400 border border-blue-500/20">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-white">Konfirmasi Order</h3>
                    <p class="text-xs text-slate-400">Ubah status dari DRAFT menjadi CONFIRMED</p>
                </div>
            </div>

            <p class="text-xs text-slate-300 leading-relaxed">
                Apakah Anda yakin ingin mengonfirmasi order <strong class="text-teal-400 font-mono" x-text="confirmModal.orderNumber"></strong>? Setelah dikonfirmasi, order akan dikunci dari pengeditan draft dan siap diproses ke perencanaan produksi.
            </p>

            <form :action="confirmModal.actionUrl" method="POST" class="flex items-center justify-end gap-2 pt-2">
                @csrf
                <button 
                    type="button" 
                    @click="confirmModal.show = false"
                    class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition-colors"
                >
                    Batal
                </button>
                <button 
                    type="submit" 
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold transition-colors shadow-lg shadow-blue-900/40"
                >
                    Ya, Konfirmasi Order
                </button>
            </form>
        </div>
    </div>

    <!-- Delete Modal -->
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
                    <h3 class="text-base font-bold text-white">Hapus Draft Order</h3>
                    <p class="text-xs text-slate-400">Tindakan ini tidak dapat dibatalkan</p>
                </div>
            </div>

            <p class="text-xs text-slate-300 leading-relaxed">
                Apakah Anda yakin ingin menghapus order <strong class="text-rose-400 font-mono" x-text="deleteModal.orderNumber"></strong>? Seluruh item yang ada di dalam order ini akan dihapus permanen.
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
                    class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold transition-colors shadow-lg shadow-rose-900/40"
                >
                    Hapus Permanen
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
