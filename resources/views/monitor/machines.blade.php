@extends('layouts.app')

@section('title', 'Machine Monitor - SIMANIS')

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
                <span class="text-slate-300">Machine Monitor</span>
            </div>
            <h1 class="text-2xl font-extrabold text-white tracking-tight">
                Monitor Status &amp; Utilisasi Mesin Rajut
            </h1>
            <p class="text-xs text-slate-400 mt-1">
                Pantau kondisi real-time seluruh mesin, jadwal SPK hari ini, output harian, downtime aktif, dan kendala terbuka.
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ route('maintenance.index') }}" class="btn btn-secondary">
                Maintenance &amp; Downtime
            </a>
            <a href="{{ route('master.machines.index') }}" class="btn btn-orchid btn-shimmer">
                Master Mesin
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-800">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Mesin</span>
            <div class="mt-2 text-2xl font-black font-mono text-white">{{ $summary['total'] }} <span class="text-xs text-slate-400">unit</span></div>
        </div>
        <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-800">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Mesin Running</span>
            <div class="mt-2 text-2xl font-black font-mono text-emerald-400">{{ $summary['running'] }} <span class="text-xs text-slate-400">unit</span></div>
        </div>
        <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-800">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Maintenance</span>
            <div class="mt-2 text-2xl font-black font-mono text-amber-400">{{ $summary['maintenance'] }} <span class="text-xs text-slate-400">unit</span></div>
        </div>
        <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-800">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Mesin Down</span>
            <div class="mt-2 text-2xl font-black font-mono {{ $summary['down'] > 0 ? 'text-rose-400' : 'text-slate-300' }}">{{ $summary['down'] }} <span class="text-xs text-slate-400">unit</span></div>
        </div>
    </div>

    <!-- Machine Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach($machines as $m)
            @php
                $stat = strtoupper($m->status);
                $isDown = ($stat === 'DOWN') || ($m->active_downtimes > 0);
                $isMaint = ($stat === 'MAINTENANCE');
                $isInactive = ($stat === 'INACTIVE');
                $plansToday = $activePlansByMachine->get($m->id, collect());
            @endphp
            <div class="p-5 rounded-2xl bg-[#0B1325] border {{ $isDown ? 'border-rose-500/50' : ($isMaint ? 'border-amber-500/50' : 'border-slate-800') }} shadow-lg space-y-3">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="text-lg font-black font-mono text-teal-300">{{ $m->machine_code }}</div>
                        <div class="text-xs font-semibold text-white">{{ $m->machine_name }}</div>
                        <div class="text-[11px] text-slate-400">{{ $m->brand ?? '-' }} • Kap {{ number_format($m->capacity_kg_day, 0) }} kg/hr</div>
                    </div>
                    @if($isDown)
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-rose-500/20 text-rose-300 border border-rose-500/30">DOWN</span>
                    @elseif($isMaint)
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">MAINT</span>
                    @elseif($isInactive)
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-700/40 text-slate-400 border border-slate-700">INACTIVE</span>
                    @else
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">RUNNING</span>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-2 p-3 rounded-xl bg-slate-950/60 border border-slate-800 text-xs font-mono">
                    <div>
                        <span class="text-[10px] text-slate-400 block">Output Hari Ini</span>
                        <span class="font-bold text-teal-300">{{ number_format($m->today_kg, 1) }} kg</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 block">Total Roll</span>
                        <span class="font-bold text-white">{{ $m->today_rolls }} roll</span>
                    </div>
                </div>

                <div class="text-xs space-y-1">
                    <div class="flex items-center justify-between text-[11px]">
                        <span class="text-slate-400">SPK Hari Ini:</span>
                        <span class="font-mono font-bold text-slate-200">{{ $plansToday->count() }} SPK</span>
                    </div>
                    @if($m->open_issues > 0)
                        <div class="text-[11px] text-rose-400 font-semibold">
                            • {{ $m->open_issues }} kendala produksi terbuka
                        </div>
                    @endif
                    @if($m->next_maintenance)
                        <div class="text-[11px] text-slate-400 font-mono">
                            Jadwal Servis: {{ \Carbon\Carbon::parse($m->next_maintenance)->format('d/m/Y') }}
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
