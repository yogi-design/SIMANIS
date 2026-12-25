@extends('layouts.app')

@section('title', 'Production Monitor - SIMANIS')

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-800/80">
        <div>
            <div class="flex items-center gap-2 text-xs font-mono text-teal-400 mb-1">
                <span>SIMANIS</span>
                <span>/</span>
                <span>CONTROL CENTER</span>
                <span>/</span>
                <span class="text-slate-300">Production Monitor</span>
            </div>
            <h1 class="text-2xl font-extrabold text-white tracking-tight flex items-center gap-2.5">
                <span>Production Monitor (Live Hari Ini)</span>
                <span class="text-[11px] px-2.5 py-0.5 rounded-full bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 font-mono font-semibold flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    LIVE
                </span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">
                Pemantauan output rajut hari ini, SPK yang sedang berjalan, progres order aktif, dan daftar roll terbaru.
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ route('production-plans.create') }}" class="btn btn-secondary">
                + Buat SPK / Planning
            </a>
            <a href="{{ route('production-rolls.create') }}" class="btn btn-orchid btn-shimmer">
                + Input Roll Baru
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-800 shadow-md">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Output Hari Ini</span>
            <div class="mt-2 text-2xl font-black font-mono text-teal-400">
                {{ number_format($todayKg, 1, ',', '.') }} <span class="text-xs text-slate-400">kg</span>
            </div>
            <div class="text-[11px] text-slate-400 mt-1 font-mono">{{ $todayRolls }} roll ditimbang hari ini</div>
        </div>

        <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-800 shadow-md">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">SPK Aktif / Terjadwal</span>
            <div class="mt-2 text-2xl font-black font-mono text-white">
                {{ $activePlans->count() }} <span class="text-xs text-slate-400">SPK</span>
            </div>
            <div class="text-[11px] text-slate-400 mt-1 font-mono">PLANNED &amp; IN PROGRESS</div>
        </div>

        <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-800 shadow-md">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Order Berjalan</span>
            <div class="mt-2 text-2xl font-black font-mono text-cyan-400">
                {{ $activeOrders->count() }} <span class="text-xs text-slate-400">Order</span>
            </div>
            <div class="text-[11px] text-slate-400 mt-1 font-mono">Confirmed s/d Ready to Ship</div>
        </div>

        <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-800 shadow-md">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Shift Aktif Hari Ini</span>
            <div class="mt-2 space-y-1">
                @foreach($shiftSummary as $sh)
                    <div class="flex items-center justify-between text-xs font-mono">
                        <span class="text-slate-300">{{ $sh->shift_name }}</span>
                        <span class="font-bold text-teal-300">{{ number_format($sh->total_kg, 1) }} kg ({{ $sh->rolls_count }})</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Active Plans & Active Orders -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- SPK Aktif -->
        <div class="p-5 rounded-2xl bg-[#0B1325] border border-slate-800 shadow-lg space-y-4">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <h2 class="text-sm font-bold text-white uppercase tracking-wider">SPK Rencana Produksi Aktif</h2>
                <a href="{{ route('production-plans.index') }}" class="text-xs font-mono text-teal-400 hover:underline">Kelola Planning &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-800 text-[11px] font-mono text-slate-400 uppercase">
                            <th class="py-2 px-3">Plan / Mesin</th>
                            <th class="py-2 px-3">Order &amp; Customer</th>
                            <th class="py-2 px-3 text-right">Target</th>
                            <th class="py-2 px-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60 font-mono">
                        @forelse($activePlans as $plan)
                            <tr class="hover:bg-slate-800/30">
                                <td class="py-2.5 px-3">
                                    <a href="{{ route('production-plans.show', $plan) }}" class="font-bold text-teal-300 hover:underline">{{ $plan->plan_number }}</a>
                                    <div class="text-[10px] text-slate-400">{{ $plan->machine?->machine_code }} • {{ $plan->shift?->shift_name }}</div>
                                </td>
                                <td class="py-2.5 px-3 font-sans">
                                    <div class="font-semibold text-white">{{ $plan->order?->order_number }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $plan->order?->customer?->customer_name }}</div>
                                </td>
                                <td class="py-2.5 px-3 text-right text-slate-200 font-bold">
                                    {{ number_format($plan->planned_weight_kg, 1) }} kg
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-800 text-cyan-300 border border-slate-700">{{ $plan->status }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-slate-500 font-sans">Tidak ada SPK aktif saat ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Progres Order Aktif -->
        <div class="p-5 rounded-2xl bg-[#0B1325] border border-slate-800 shadow-lg space-y-4">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <h2 class="text-sm font-bold text-white uppercase tracking-wider">Progres Order Maklon Aktif</h2>
                <a href="{{ route('orders.index') }}" class="text-xs font-mono text-teal-400 hover:underline">Lihat Order &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-800 text-[11px] font-mono text-slate-400 uppercase">
                            <th class="py-2 px-3">Order</th>
                            <th class="py-2 px-3">Customer</th>
                            <th class="py-2 px-3 text-right">Realisasi / Target</th>
                            <th class="py-2 px-3 text-center">Progres</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60 font-mono">
                        @forelse($activeOrders as $ord)
                            <tr class="hover:bg-slate-800/30">
                                <td class="py-2.5 px-3">
                                    <a href="{{ route('orders.show', $ord) }}" class="font-bold text-teal-300 hover:underline">{{ $ord->order_number }}</a>
                                    <div class="text-[10px] text-slate-400">DL: {{ $ord->deadline ? $ord->deadline->format('d/m/Y') : '-' }}</div>
                                </td>
                                <td class="py-2.5 px-3 font-sans text-white">{{ $ord->customer?->customer_name }}</td>
                                <td class="py-2.5 px-3 text-right text-slate-300">
                                    {{ number_format($ord->actual_production_kg, 1) }} / {{ number_format($ord->total_target_kg, 1) }} kg
                                </td>
                                <td class="py-2.5 px-3 text-center font-bold text-emerald-400">{{ $ord->progress_percent }}%</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-slate-500 font-sans">Belum ada order aktif.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 15 Roll Terbaru -->
    <div class="p-5 rounded-2xl bg-[#0B1325] border border-slate-800 shadow-lg space-y-4">
        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
            <h2 class="text-sm font-bold text-white uppercase tracking-wider">15 Roll Produksi Terbaru</h2>
            <a href="{{ route('production-rolls.index') }}" class="text-xs font-mono text-teal-400 hover:underline">Riwayat Lengkap &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-800 text-[11px] font-mono text-slate-400 uppercase">
                        <th class="py-2.5 px-3">Nomor Roll</th>
                        <th class="py-2.5 px-3">Waktu</th>
                        <th class="py-2.5 px-3">Mesin &amp; Shift</th>
                        <th class="py-2.5 px-3">Order &amp; Customer</th>
                        <th class="py-2.5 px-3">Operator</th>
                        <th class="py-2.5 px-3 text-right">Berat (kg)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-mono">
                    @forelse($recentRolls as $roll)
                        <tr class="hover:bg-slate-800/30">
                            <td class="py-2.5 px-3 font-bold">
                                <a href="{{ route('production-rolls.show', $roll) }}" class="text-teal-300 hover:underline">{{ $roll->roll_number }}</a>
                            </td>
                            <td class="py-2.5 px-3 text-slate-300">{{ $roll->production_datetime?->format('d/m/Y H:i') }}</td>
                            <td class="py-2.5 px-3 text-white">{{ $roll->machine?->machine_code }} • {{ $roll->shift?->shift_name }}</td>
                            <td class="py-2.5 px-3 font-sans text-slate-200">{{ $roll->order?->order_number }} — {{ $roll->order?->customer?->customer_name }}</td>
                            <td class="py-2.5 px-3 font-sans text-slate-300">{{ $roll->operator?->employee_name ?? '-' }}</td>
                            <td class="py-2.5 px-3 text-right font-bold text-emerald-400">{{ number_format($roll->weight_kg, 2, ',', '.') }} kg</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-slate-500 font-sans">Belum ada roll produksi tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
