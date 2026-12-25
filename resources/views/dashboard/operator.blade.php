@extends('layouts.app')

@section('title', 'Dashboard Operator - SIMANIS')

@section('content')
<div class="space-y-6">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-800/80">
        <div>
            <div class="flex items-center space-x-2 text-xs font-mono text-teal-400 mb-1">
                <span>SIMANIS</span>
                <span>/</span>
                <span>LANTAI PRODUKSI</span>
                <span>/</span>
                <span class="text-slate-300">OPERATOR PANEL</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                Dashboard Operasional Operator
            </h1>
            <p class="text-sm text-slate-400 mt-1">
                Pencatatan realisasi roll rajut, pemantauan mesin, dan pelaporan kendala produksi.
            </p>
        </div>

        <div class="flex items-center space-x-3">
            <a 
                href="{{ route('production-rolls.create') }}" 
                class="px-4 py-2 rounded-xl bg-gradient-to-r from-teal-500 to-emerald-500 hover:from-teal-400 hover:to-emerald-400 text-slate-950 font-black text-xs uppercase tracking-wider shadow-lg shadow-teal-500/20 transition-all flex items-center gap-2 transform hover:-translate-y-0.5 active:translate-y-0"
            >
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span>Input Roll Baru (Timbangan)</span>
            </a>
            <div class="px-3.5 py-1.5 rounded-xl bg-[#0B1325] border border-slate-800 text-xs font-mono text-teal-300 flex items-center space-x-2">
                <span class="w-2 h-2 rounded-full bg-teal-400 animate-pulse"></span>
                <span>ROLE: OPERATOR</span>
            </div>
        </div>
    </div>

    <!-- Quick Metrics Operator -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- Metric 1: SPK Produksi Aktif -->
        <div class="p-5 rounded-2xl bg-[#0B1325] border border-slate-800/80 shadow-lg">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-mono uppercase tracking-wider text-slate-400">Tugas SPK Aktif</span>
                <div class="w-8 h-8 rounded-lg bg-teal-500/10 text-teal-400 flex items-center justify-center border border-teal-500/20">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                </div>
            </div>
            <div class="text-2xl font-black font-mono text-white">{{ isset($activePlans) ? $activePlans->count() : 0 }} SPK</div>
            <div class="text-[11px] text-slate-400 mt-1 font-mono">Siap / Sedang Dikerjakan</div>
        </div>

        <!-- Metric 2: Roll Diinput Hari Ini -->
        <div class="p-5 rounded-2xl bg-[#0B1325] border border-slate-800/80 shadow-lg">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-mono uppercase tracking-wider text-slate-400">Roll Hari Ini</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center border border-emerald-500/20">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                </div>
            </div>
            <div class="text-2xl font-black font-mono text-white">{{ $todayRolls }} ROLL</div>
            <div class="text-[11px] text-slate-400 mt-1 font-mono">Output Riil Timbangan</div>
        </div>

        <!-- Metric 3: Status Mesin -->
        <div class="p-5 rounded-2xl bg-[#0B1325] border border-slate-800/80 shadow-lg">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-mono uppercase tracking-wider text-slate-400">Status Mesin Anda</span>
                <div class="w-8 h-8 rounded-lg bg-cyan-500/10 text-cyan-400 flex items-center justify-center border border-cyan-500/20">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                    </svg>
                </div>
            </div>
            <div class="text-2xl font-black font-mono text-white">{{ $runningMachines ?? $machines->count() }} / {{ $totalMachines ?? $machines->count() }} AKTIF</div>
            <div class="text-[11px] text-slate-400 mt-1 font-mono">
                @if(($downMachines ?? 0) > 0)
                    <span class="text-rose-400 font-bold">{{ $downMachines }} Mesin Down</span>
                @elseif(($maintenanceMachines ?? 0) > 0)
                    <span class="text-amber-400 font-bold">{{ $maintenanceMachines }} Maintenance</span>
                @else
                    Mesin Rajut Siap Operasi
                @endif
            </div>
        </div>
    </div>

    <!-- Machine Status Section for Operator (M01 - M08) -->
    <div class="p-6 rounded-2xl bg-[#0B1325] border border-slate-800/80 shadow-xl">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-800/60">
            <h2 class="text-sm font-bold font-mono uppercase tracking-wider text-white flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                <span>STATUS MESIN RAJUT (M01 - M08)</span>
            </h2>
            <span class="text-xs font-mono {{ ($downMachines ?? 0) > 0 ? 'text-rose-400' : 'text-emerald-400' }}">
                {{ $runningMachines ?? $machines->count() }} RUNNING • {{ $maintenanceMachines ?? 0 }} MAINT • {{ $downMachines ?? 0 }} DOWN
            </span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
            @foreach($machines as $machine)
                @php
                    $stat = strtoupper($machine->status ?? 'ACTIVE');
                    $isDown = $stat === 'DOWN' || (($machine->active_downtimes ?? 0) > 0);
                    $isMaint = $stat === 'MAINTENANCE';
                    $isInactive = $stat === 'INACTIVE';
                @endphp
                <div class="p-3 rounded-xl bg-slate-900/60 border {{ $isDown ? 'border-rose-500/50' : ($isMaint ? 'border-amber-500/50' : 'border-slate-800') }} text-center">
                    <div class="text-base font-black font-mono text-teal-300 mb-0.5">{{ $machine->machine_code }}</div>
                    <div class="text-[10px] text-slate-400 font-mono truncate">{{ $machine->brand ?? 'Knitting' }}</div>
                    @if($isDown)
                        <span class="inline-block mt-2 px-1.5 py-0.5 rounded text-[9px] font-mono bg-rose-950 text-rose-300 border border-rose-500/30">DOWN</span>
                    @elseif($isMaint)
                        <span class="inline-block mt-2 px-1.5 py-0.5 rounded text-[9px] font-mono bg-amber-950 text-amber-300 border border-amber-500/30">MAINT</span>
                    @elseif($isInactive)
                        <span class="inline-block mt-2 px-1.5 py-0.5 rounded text-[9px] font-mono bg-slate-800 text-slate-400 border border-slate-700">INACTIVE</span>
                    @else
                        <span class="inline-block mt-2 px-1.5 py-0.5 rounded text-[9px] font-mono bg-emerald-950 text-emerald-300 border border-emerald-500/30">RUNNING</span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <!-- Active SPK List for Quick Roll Input -->
    @if(isset($activePlans) && $activePlans->isNotEmpty())
        <div class="p-6 rounded-2xl bg-[#0B1325] border border-slate-800/80 shadow-xl space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-800/60">
                <h2 class="text-sm font-bold font-mono uppercase tracking-wider text-white">Daftar SPK Aktif (Klik untuk Input Roll)</h2>
                <a href="{{ route('production-rolls.index') }}" class="text-xs font-mono text-teal-400 hover:underline">Riwayat Roll &rarr;</a>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($activePlans as $plan)
                    <div class="p-4 rounded-xl bg-slate-900/60 border border-slate-800 flex flex-col justify-between gap-3">
                        <div>
                            <div class="flex items-center justify-between">
                                <span class="font-mono font-bold text-teal-300 text-xs">{{ $plan->plan_number }}</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-800 text-cyan-300">{{ $plan->machine?->machine_code }} • {{ $plan->shift?->shift_name }}</span>
                            </div>
                            <div class="text-xs font-bold text-white mt-1">{{ $plan->order?->order_number }} — {{ $plan->order?->customer?->customer_name }}</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">Gramasi: {{ $plan->orderItem?->grammage?->value_gram ?? '-' }} gr • Target: {{ number_format($plan->planned_weight_kg, 1) }} kg</div>
                        </div>
                        <a href="{{ route('production-rolls.create', ['plan_id' => $plan->id]) }}" class="btn btn-teal w-full text-center">
                            + Input Roll SPK Ini
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>
@endsection
