@extends('layouts.app')

@section('title', 'Machine Maintenance & Downtime - SIMANIS')

@section('content')
<div 
    x-data="{
        showScheduleModal: false,
        showDowntimeModal: false,
        showIssueModal: false,
        
        // Resolve Downtime Modal state
        showResolveDowntimeModal: false,
        activeDowntimeId: null,
        activeDowntimeMachine: '',
        activeDowntimeStart: '',

        openResolveDowntime(id, machine, start) {
            this.activeDowntimeId = id;
            this.activeDowntimeMachine = machine;
            this.activeDowntimeStart = start;
            this.showResolveDowntimeModal = true;
        },

        // Complete Maintenance Modal state
        showCompleteMaintenanceModal: false,
        activeMaintenanceId: null,
        activeMaintenanceMachine: '',

        openCompleteMaintenance(id, machine) {
            this.activeMaintenanceId = id;
            this.activeMaintenanceMachine = machine;
            this.showCompleteMaintenanceModal = true;
        }
    }"
    class="space-y-6"
>

    <!-- Header & Action Buttons -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold font-mono tracking-wider bg-teal-500/10 text-teal-400 border border-teal-500/20 uppercase">
                    PHASE 11 : PEMELIHARAAN & KESEHATAN MESIN
                </span>
                <span class="text-xs text-slate-500 font-mono">ASSET RELIABILITY</span>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight mt-1 flex items-center gap-2">
                <svg class="w-7 h-7 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                Machine Maintenance & Downtime
            </h1>
            <p class="text-sm text-slate-400 mt-0.5">
                Monitoring keandalan mesin rajut, pencegahan breakdown, pelacakan downtime, dan penanganan kendala teknis produksi.
            </p>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center flex-wrap gap-2.5">
            <button 
                type="button" 
                @click="showScheduleModal = true"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-gradient-to-r from-teal-500 to-emerald-600 hover:from-teal-400 hover:to-emerald-500 text-slate-950 font-bold text-xs uppercase tracking-wider shadow-lg shadow-teal-950/40 transition-all transform hover:-translate-y-0.5"
            >
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                + Jadwal Perawatan
            </button>

            <button 
                type="button" 
                @click="showDowntimeModal = true"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-rose-500/15 hover:bg-rose-500/25 text-rose-300 border border-rose-500/30 font-bold text-xs uppercase tracking-wider transition-all"
            >
                <svg class="w-4 h-4 stroke-[2]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                + Catat Downtime
            </button>

            <button 
                type="button" 
                @click="showIssueModal = true"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-500/15 hover:bg-amber-500/25 text-amber-300 border border-amber-500/30 font-bold text-xs uppercase tracking-wider transition-all"
            >
                <svg class="w-4 h-4 stroke-[2]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                + Lapor Kendala
            </button>
        </div>
    </div>

    <!-- Feedback Alerts -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs flex items-center gap-2">
            <svg class="w-5 h-5 shrink-0 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-300 text-xs flex items-center gap-2">
            <svg class="w-5 h-5 shrink-0 text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- WARNING BANNER: Maintenance Mendekati Jadwal / Overdue -->
    @if($approachingMaintenances->count() > 0)
        <div class="p-4 rounded-2xl bg-gradient-to-r from-amber-950/50 via-slate-900 to-amber-950/30 border border-amber-500/40 text-amber-200 text-xs shadow-lg space-y-2">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="p-1.5 rounded-lg bg-amber-500/20 text-amber-400">
                        <svg class="w-5 h-5 animate-bounce" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </span>
                    <div>
                        <span class="font-bold font-mono tracking-wider text-amber-300 uppercase">
                            PERINGATAN JADWAL PERAWATAN MESIN
                        </span>
                        <p class="text-[11px] text-amber-300/80 mt-0.5">
                            Terdapat <strong>{{ $approachingMaintenances->count() }} mesin</strong> yang mendekati jadwal jatuh tempo pemeliharaan (<span class="text-rose-400 font-semibold">{{ $overdueCount }} terlambat</span>, <span class="text-amber-400">{{ $approachingCount }} dalam 7 hari</span>).
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 pt-1">
                @foreach($approachingMaintenances as $wm)
                    <div class="p-2.5 rounded-xl bg-slate-950/70 border {{ $wm->isOverdue() ? 'border-rose-500/50 bg-rose-950/20' : 'border-amber-500/30' }} flex items-center justify-between">
                        <div>
                            <span class="font-mono font-bold text-white text-xs">{{ $wm->machine?->machine_code }}</span>
                            <span class="text-slate-400 text-[11px]">({{ $wm->machine?->machine_name }})</span>
                            <div class="text-[10px] text-slate-400 font-mono mt-0.5">
                                Jatuh Tempo: <span class="{{ $wm->isOverdue() ? 'text-rose-400 font-bold' : 'text-amber-400' }}">{{ $wm->next_maintenance_date?->format('d/m/Y') }}</span>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold uppercase {{ $wm->isOverdue() ? 'bg-rose-500/20 text-rose-300 border border-rose-500/30' : 'bg-amber-500/20 text-amber-300 border border-amber-500/30' }}">
                            {{ $wm->isOverdue() ? 'OVERDUE' : 'SEGERA' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 4 CORE DASHBOARD MAINTENANCE CARDS -->
    <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        
        <!-- 1. Last Maintenance -->
        <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-md space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Last Maintenance</span>
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
            </div>
            @if($lastMaintenance)
                <div class="space-y-0.5">
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-lg font-bold font-mono text-emerald-400">{{ $lastMaintenance->machine?->machine_code }}</span>
                        <span class="text-xs text-slate-300">{{ $lastMaintenance->maintenance_date?->format('d/m/Y') }}</span>
                    </div>
                    <div class="text-[11px] text-slate-400 truncate">
                        {{ $lastMaintenance->maintenance_type }} — {{ $lastMaintenance->technician ?? 'Teknisi' }}
                    </div>
                </div>
            @else
                <div class="text-sm text-slate-500 font-mono py-1">Belum ada data</div>
            @endif
        </div>

        <!-- 2. Next Maintenance -->
        <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-md space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Next Maintenance</span>
                <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
            </div>
            @if($nextMaintenance)
                <div class="space-y-0.5">
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-lg font-bold font-mono text-cyan-300">{{ $nextMaintenance->machine?->machine_code }}</span>
                        <span class="text-xs text-slate-300">{{ $nextMaintenance->next_maintenance_date?->format('d/m/Y') }}</span>
                    </div>
                    <div class="text-[11px] font-mono text-slate-400 truncate">
                        {{ now()->startOfDay()->diffInDays($nextMaintenance->next_maintenance_date->startOfDay(), false) }} hari lagi ({{ $nextMaintenance->maintenance_type ?? 'Servis' }})
                    </div>
                </div>
            @else
                <div class="text-sm text-slate-500 font-mono py-1">Semua mesin aman</div>
            @endif
        </div>

        <!-- 3. Downtime Today -->
        <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-md space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Downtime Today</span>
                <span class="w-2 h-2 rounded-full {{ $downtimeTodayMinutes > 0 ? 'bg-rose-500 animate-ping' : 'bg-slate-500' }}"></span>
            </div>
            <div class="flex items-baseline gap-1.5">
                <span class="text-2xl font-bold font-mono {{ $downtimeTodayMinutes > 0 ? 'text-rose-400' : 'text-slate-300' }}">
                    @if($downtimeTodayMinutes < 60)
                        {{ $downtimeTodayMinutes }}
                    @else
                        {{ floor($downtimeTodayMinutes / 60) }}j {{ $downtimeTodayMinutes % 60 }}m
                    @endif
                </span>
                <span class="text-xs text-slate-400">{{ $downtimeTodayMinutes < 60 ? 'menit' : '' }}</span>
            </div>
            <div class="text-[10px] text-slate-500 font-mono">
                {{ $todayDowntimes->count() }} kejadian hari ini
            </div>
        </div>

        <!-- 4. Downtime This Month -->
        <div class="p-4 rounded-2xl bg-slate-900/70 border border-slate-800 backdrop-blur-md space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Downtime This Month</span>
                <span class="w-2 h-2 rounded-full bg-amber-400"></span>
            </div>
            <div class="flex items-baseline gap-1.5">
                <span class="text-2xl font-bold font-mono text-amber-400">
                    @if($downtimeMonthMinutes < 60)
                        {{ $downtimeMonthMinutes }}
                    @else
                        {{ floor($downtimeMonthMinutes / 60) }}j {{ $downtimeMonthMinutes % 60 }}m
                    @endif
                </span>
                <span class="text-xs text-slate-400">{{ $downtimeMonthMinutes < 60 ? 'menit' : '' }}</span>
            </div>
            <div class="text-[10px] text-slate-500 font-mono">
                Bulan {{ now()->translatedFormat('F Y') }}
            </div>
        </div>

    </div>

    <!-- MACHINE STATUS CONTROL CENTER OVERVIEW -->
    <div class="p-5 rounded-2xl bg-slate-900/80 border border-slate-800 backdrop-blur-md space-y-4">
        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
            <div>
                <h2 class="text-sm font-semibold text-white">Status Operasional Mesin (Live Machine Status)</h2>
                <p class="text-xs text-slate-400">Status: RUNNING (hijau), MAINTENANCE (kuning), DOWN (merah), INACTIVE (abu-abu)</p>
            </div>
            <div class="flex items-center gap-3 text-xs font-mono">
                <span class="flex items-center gap-1.5 text-emerald-400">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span> RUNNING
                </span>
                <span class="flex items-center gap-1.5 text-amber-400">
                    <span class="w-2 h-2 rounded-full bg-amber-400"></span> MAINTENANCE
                </span>
                <span class="flex items-center gap-1.5 text-rose-400">
                    <span class="w-2 h-2 rounded-full bg-rose-400"></span> DOWN
                </span>
                <span class="flex items-center gap-1.5 text-slate-400">
                    <span class="w-2 h-2 rounded-full bg-slate-500"></span> INACTIVE
                </span>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2.5">
            @foreach($machines as $m)
                @php 
                    $stat = strtoupper($m->status);
                    $isDown = $stat === 'DOWN';
                    $isMaint = $stat === 'MAINTENANCE';
                    $isRunning = in_array($stat, ['RUNNING', 'ACTIVE']);
                @endphp
                <div class="p-3 rounded-xl border transition-all text-center space-y-1.5 {{ $m->status_badge_classes }}">
                    <div class="flex items-center justify-between">
                        <span class="font-mono font-bold text-xs">{{ $m->machine_code }}</span>
                        <span class="w-2 h-2 rounded-full {{ $isDown ? 'bg-rose-500 animate-ping' : ($isMaint ? 'bg-amber-400' : ($isRunning ? 'bg-emerald-400' : 'bg-slate-500')) }}"></span>
                    </div>
                    <div class="text-[10px] font-mono uppercase font-bold tracking-wider">
                        {{ $m->status }}
                    </div>
                    <div class="text-[9px] text-slate-400 truncate">
                        {{ $m->brand ?? '-' }}
                    </div>

                    <!-- Quick Status Selector -->
                    <form action="{{ route('maintenance.machines.update-status', $m) }}" method="POST" class="pt-1">
                        @csrf
                        @method('PATCH')
                        <select 
                            name="status" 
                            onchange="this.form.submit()" 
                            class="w-full bg-slate-950/80 border border-slate-700 rounded text-[9px] px-1 py-0.5 text-slate-300 font-mono focus:outline-none"
                        >
                            <option value="RUNNING" {{ $isRunning ? 'selected' : '' }}>RUNNING</option>
                            <option value="MAINTENANCE" {{ $isMaint ? 'selected' : '' }}>MAINTENANCE</option>
                            <option value="DOWN" {{ $isDown ? 'selected' : '' }}>DOWN</option>
                            <option value="INACTIVE" {{ $stat === 'INACTIVE' ? 'selected' : '' }}>INACTIVE</option>
                        </select>
                    </form>
                </div>
            @endforeach
        </div>
    </div>

    <!-- TABS BAR & CONTENT -->
    <div class="bg-slate-900/80 backdrop-blur-md rounded-2xl border border-slate-800/90 overflow-hidden shadow-xl">
        
        <!-- Tab Headers -->
        <div class="flex items-center gap-1 border-b border-slate-800 p-3 bg-slate-950/60 overflow-x-auto">
            <a 
                href="{{ route('maintenance.index', ['tab' => 'schedule', 'machine_id' => $machineFilter]) }}" 
                class="px-4 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all {{ $currentTab === 'schedule' ? 'bg-teal-500/15 text-teal-300 border border-teal-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }}"
            >
                🗓️ Maintenance Schedule ({{ $schedules->total() }})
            </a>

            <a 
                href="{{ route('maintenance.index', ['tab' => 'history', 'machine_id' => $machineFilter]) }}" 
                class="px-4 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all {{ $currentTab === 'history' ? 'bg-teal-500/15 text-teal-300 border border-teal-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }}"
            >
                📜 Maintenance History ({{ $histories->total() }})
            </a>

            <a 
                href="{{ route('maintenance.index', ['tab' => 'downtime', 'machine_id' => $machineFilter]) }}" 
                class="px-4 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all {{ $currentTab === 'downtime' ? 'bg-rose-500/15 text-rose-300 border border-rose-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }}"
            >
                ⏱️ Downtime Tracking ({{ $downtimes->total() }})
            </a>

            <a 
                href="{{ route('maintenance.index', ['tab' => 'issues', 'machine_id' => $machineFilter]) }}" 
                class="px-4 py-2 rounded-xl text-xs font-semibold tracking-wide transition-all {{ $currentTab === 'issues' ? 'bg-amber-500/15 text-amber-300 border border-amber-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50' }}"
            >
                ⚠️ Production Issues ({{ $issues->total() }})
            </a>
        </div>

        <!-- Filter Bar by Machine -->
        <div class="p-3 bg-slate-950/30 border-b border-slate-800/80 flex items-center justify-between gap-3 text-xs">
            <form method="GET" action="{{ route('maintenance.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="tab" value="{{ $currentTab }}">
                <span class="text-slate-400 text-xs">Filter Mesin:</span>
                <select 
                    name="machine_id" 
                    onchange="this.form.submit()" 
                    class="bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1 text-xs text-white focus:outline-none"
                >
                    <option value="">Semua Mesin</option>
                    @foreach($machines as $mc)
                        <option value="{{ $mc->id }}" {{ $machineFilter == $mc->id ? 'selected' : '' }}>
                            {{ $mc->machine_code }} - {{ $mc->machine_name }}
                        </option>
                    @endforeach
                </select>
                @if($machineFilter)
                    <a href="{{ route('maintenance.index', ['tab' => $currentTab]) }}" class="text-slate-400 hover:text-white text-xs">Reset</a>
                @endif
            </form>
        </div>

        <!-- TAB 1: MAINTENANCE SCHEDULE -->
        @if($currentTab === 'schedule')
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-slate-800 bg-slate-950/40 font-mono text-[11px] text-slate-400 uppercase">
                            <th class="py-3 px-4">Mesin</th>
                            <th class="py-3 px-4">Tgl Rencana</th>
                            <th class="py-3 px-4">Jenis Perawatan</th>
                            <th class="py-3 px-4">Deskripsi / Uraian</th>
                            <th class="py-3 px-4">Teknisi</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60 text-slate-300">
                        @forelse($schedules as $sch)
                            <tr class="hover:bg-slate-800/30 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-white">
                                    {{ $sch->machine?->machine_code }}
                                    <div class="text-[10px] text-slate-400 font-sans">{{ $sch->machine?->machine_name }}</div>
                                </td>
                                <td class="py-3 px-4 font-mono text-cyan-300">
                                    {{ $sch->maintenance_date?->format('d/m/Y') }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-800 border border-slate-700">
                                        {{ $sch->maintenance_type }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-slate-300">
                                    {{ $sch->description ?? '-' }}
                                </td>
                                <td class="py-3 px-4 text-slate-300">
                                    {{ $sch->technician ?? 'Tim Internal' }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold font-mono border {{ $sch->status_badge_classes }}">
                                        {{ $sch->status_label }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-1.5">
                                        @if($sch->status === 'SCHEDULED')
                                            <form action="{{ route('maintenance.update-status', $sch) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="IN_PROGRESS">
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-amber-500/20 text-amber-300 hover:bg-amber-500/30 text-[10px] font-bold" title="Mulai Pengerjaan">
                                                    Mulai Kerjakan
                                                </button>
                                            </form>
                                        @endif

                                        <button 
                                            type="button" 
                                            @click="openCompleteMaintenance({{ $sch->id }}, '{{ $sch->machine?->machine_code }}')" 
                                            class="px-2.5 py-1 rounded-lg bg-emerald-500/20 text-emerald-300 hover:bg-emerald-500/30 text-[10px] font-bold"
                                        >
                                            Tandai Selesai
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-500">
                                    Tidak ada jadwal perawatan yang aktif. Klik <strong class="text-teal-400">+ Jadwal Perawatan</strong> untuk membuat baru.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($schedules->hasPages())
                <div class="p-3 border-t border-slate-800">{{ $schedules->links() }}</div>
            @endif
        @endif

        <!-- TAB 2: MAINTENANCE HISTORY -->
        @if($currentTab === 'history')
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-slate-800 bg-slate-950/40 font-mono text-[11px] text-slate-400 uppercase">
                            <th class="py-3 px-4">Mesin</th>
                            <th class="py-3 px-4">Tgl Servis</th>
                            <th class="py-3 px-4">Jenis Perawatan</th>
                            <th class="py-3 px-4">Uraian / Tindakan</th>
                            <th class="py-3 px-4">Teknisi</th>
                            <th class="py-3 px-4 text-right">Biaya (Rp)</th>
                            <th class="py-3 px-4">Next Schedule</th>
                            <th class="py-3 px-4 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60 text-slate-300">
                        @forelse($histories as $his)
                            <tr class="hover:bg-slate-800/30 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-white">
                                    {{ $his->machine?->machine_code }}
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-300">
                                    {{ $his->maintenance_date?->format('d/m/Y') }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-800 border border-slate-700">
                                        {{ $his->maintenance_type }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-slate-300">
                                    {{ $his->description ?? '-' }}
                                </td>
                                <td class="py-3 px-4 text-slate-300">
                                    {{ $his->technician ?? '-' }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono text-emerald-400">
                                    Rp {{ number_format($his->cost, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 font-mono text-cyan-300">
                                    {{ $his->next_maintenance_date?->format('d/m/Y') ?? '-' }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold font-mono border {{ $his->status_badge_classes }}">
                                        {{ $his->status_label }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center text-slate-500">
                                    Belum ada riwayat perawatan yang tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($histories->hasPages())
                <div class="p-3 border-t border-slate-800">{{ $histories->links() }}</div>
            @endif
        @endif

        <!-- TAB 3: DOWNTIME TRACKING -->
        @if($currentTab === 'downtime')
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-slate-800 bg-slate-950/40 font-mono text-[11px] text-slate-400 uppercase">
                            <th class="py-3 px-4">Mesin</th>
                            <th class="py-3 px-4">Mulai Berhenti</th>
                            <th class="py-3 px-4">Selesai / Pulih</th>
                            <th class="py-3 px-4 text-center">Durasi</th>
                            <th class="py-3 px-4">Penyebab / Alasan</th>
                            <th class="py-3 px-4">Tindakan Penanganan</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60 text-slate-300">
                        @forelse($downtimes as $dt)
                            <tr class="hover:bg-slate-800/30 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-white">
                                    {{ $dt->machine?->machine_code }}
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-300">
                                    {{ $dt->start_datetime?->format('d/m/Y H:i') }}
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-300">
                                    {{ $dt->end_datetime?->format('d/m/Y H:i') ?? '-' }}
                                </td>
                                <td class="py-3 px-4 text-center font-mono font-bold {{ $dt->status === 'OPEN' ? 'text-rose-400' : 'text-slate-300' }}">
                                    {{ $dt->formatted_duration }}
                                </td>
                                <td class="py-3 px-4 font-medium text-white">
                                    {{ $dt->reason }}
                                </td>
                                <td class="py-3 px-4 text-slate-300">
                                    {{ $dt->action_taken ?? '-' }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold font-mono border {{ $dt->status_badge_classes }}">
                                        @if($dt->status === 'OPEN')
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-400 inline-block animate-ping mr-1"></span>
                                        @endif
                                        {{ $dt->status_label }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($dt->status === 'OPEN')
                                        <button 
                                            type="button" 
                                            @click="openResolveDowntime({{ $dt->id }}, '{{ $dt->machine?->machine_code }}', '{{ $dt->start_datetime?->format('Y-m-d\TH:i') }}')"
                                            class="px-2.5 py-1 rounded-lg bg-emerald-500/20 text-emerald-300 hover:bg-emerald-500/30 text-[10px] font-bold"
                                        >
                                            Selesaikan Downtime
                                        </button>
                                    @else
                                        <span class="text-slate-500 text-[10px]">Terselesaikan</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center text-slate-500">
                                    Tidak ada catatan kejadian downtime. Mesin beroperasi lancar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($downtimes->hasPages())
                <div class="p-3 border-t border-slate-800">{{ $downtimes->links() }}</div>
            @endif
        @endif

        <!-- TAB 4: PRODUCTION ISSUES -->
        @if($currentTab === 'issues')
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-slate-800 bg-slate-950/40 font-mono text-[11px] text-slate-400 uppercase">
                            <th class="py-3 px-4">Tgl & Mesin</th>
                            <th class="py-3 px-4">Jenis Kendala</th>
                            <th class="py-3 px-4 text-center">Severity</th>
                            <th class="py-3 px-4">Deskripsi Masalah</th>
                            <th class="py-3 px-4">Tindakan Perbaikan</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60 text-slate-300">
                        @forelse($issues as $iss)
                            <tr class="hover:bg-slate-800/30 transition-colors">
                                <td class="py-3 px-4 font-mono">
                                    <div class="font-bold text-white">{{ $iss->machine?->machine_code ?? 'Semua Mesin' }}</div>
                                    <div class="text-[10px] text-slate-500">{{ $iss->issue_date?->format('d/m/Y H:i') }}</div>
                                </td>
                                <td class="py-3 px-4 font-semibold text-white">
                                    {{ $iss->issue_type }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold uppercase border {{ $iss->severity_badge_classes }}">
                                        {{ $iss->severity_label }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-slate-300">
                                    {{ $iss->description ?? '-' }}
                                </td>
                                <td class="py-3 px-4 text-slate-300">
                                    {{ $iss->action_taken ?? 'Menunggu penanganan' }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold border {{ $iss->status_badge_classes }}">
                                        {{ $iss->status_label }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($iss->status === 'OPEN' || $iss->status === 'INVESTIGATING')
                                        <form action="{{ route('maintenance.issues.resolve', $iss) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="RESOLVED">
                                            <button 
                                                type="submit" 
                                                class="px-2.5 py-1 rounded-lg bg-emerald-500/20 text-emerald-300 hover:bg-emerald-500/30 text-[10px] font-bold"
                                                onclick="const act = prompt('Masukkan tindakan perbaikan:'); if (!act) return false; this.form.action_taken.value = act;"
                                            >
                                                Selesaikan
                                            </button>
                                            <input type="hidden" name="action_taken" value="Telah diperbaiki teknisi">
                                        </form>
                                    @else
                                        <span class="text-slate-500 text-[10px]">Terselesaikan</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-500">
                                    Belum ada kendala produksi yang dilaporkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($issues->hasPages())
                <div class="p-3 border-t border-slate-800">{{ $issues->links() }}</div>
            @endif
        @endif

    </div>

    <!-- MODAL 1: JADWAL PERAWATAN BARU -->
    <div 
        x-show="showScheduleModal" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
        <div 
            @click.away="showScheduleModal = false" 
            class="bg-slate-900 border border-slate-800 rounded-2xl max-w-lg w-full p-6 space-y-4 shadow-2xl"
        >
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <h3 class="text-base font-bold text-white flex items-center gap-2">
                    <span>🗓️</span> Jadwalkan Perawatan Mesin
                </h3>
                <button type="button" @click="showScheduleModal = false" class="text-slate-400 hover:text-white">✕</button>
            </div>

            <form action="{{ route('maintenance.store') }}" method="POST" class="space-y-4">
                @csrf

                <div class="space-y-1.5">
                    <label class="block text-xs font-medium text-slate-300">Pilih Mesin <span class="text-rose-400">*</span></label>
                    <select name="machine_id" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-teal-500" required>
                        <option value="">-- Pilih Mesin --</option>
                        @foreach($machines as $m)
                            <option value="{{ $m->id }}">{{ $m->machine_code }} - {{ $m->machine_name }} ({{ $m->status }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <x-date-picker 
                        name="maintenance_date" 
                        value="{{ date('Y-m-d') }}" 
                        label="Tanggal Servis" 
                        placeholder="DD/MM/YYYY" 
                        required 
                    />

                    <div class="space-y-1.5">
                        <label class="block text-xs font-medium text-slate-300">Jenis Perawatan <span class="text-rose-400">*</span></label>
                        <select name="maintenance_type" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-teal-500 font-mono" required>
                            <option value="PREVENTIVE">PREVENTIVE (Pencegahan Rutin)</option>
                            <option value="CORRECTIVE">CORRECTIVE (Perbaikan Kerusakan)</option>
                            <option value="OVERHAUL">OVERHAUL (Turun Mesin Total)</option>
                            <option value="RUTIN">RUTIN (Ganti Oli/Jarum/Pembersihan)</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-medium text-slate-300">Nama Teknisi / Vendor</label>
                        <input type="text" name="technician" placeholder="Contoh: Pak Yayan (Mekanik)" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-teal-500">
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-medium text-slate-300">Biaya / Estimasi (Rp)</label>
                        <input type="number" step="0.01" name="cost" value="0" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-teal-500 font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <x-date-picker 
                        name="next_maintenance_date" 
                        label="Next Schedule (Jadwal Lanjutan)" 
                        placeholder="DD/MM/YYYY" 
                    />

                    <div class="space-y-1.5">
                        <label class="block text-xs font-medium text-slate-300">Status Catatan <span class="text-rose-400">*</span></label>
                        <select name="status" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-teal-500 font-mono" required>
                            <option value="SCHEDULED">SCHEDULED (Terjadwal)</option>
                            <option value="IN_PROGRESS">IN_PROGRESS (Sedang Dikerjakan)</option>
                            <option value="COMPLETED">COMPLETED (Langsung Selesai)</option>
                        </select>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-medium text-slate-300">Deskripsi / Catatan Perawatan</label>
                    <textarea name="description" rows="2" placeholder="Detail bagian mesin yang diservis, sparepart yang diganti..." class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-teal-500"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-800">
                    <button type="button" @click="showScheduleModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-teal-500 text-slate-950 font-bold text-xs uppercase tracking-wider">Simpan Jadwal</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: CATAT KEJADIAN DOWNTIME -->
    <div 
        x-show="showDowntimeModal" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
        <div 
            @click.away="showDowntimeModal = false" 
            class="bg-slate-900 border border-slate-800 rounded-2xl max-w-lg w-full p-6 space-y-4 shadow-2xl"
        >
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <h3 class="text-base font-bold text-rose-400 flex items-center gap-2">
                    <span>⏱️</span> Catat Kejadian Downtime Mesin
                </h3>
                <button type="button" @click="showDowntimeModal = false" class="text-slate-400 hover:text-white">✕</button>
            </div>

            <form action="{{ route('maintenance.downtimes.store') }}" method="POST" class="space-y-4">
                @csrf

                <div class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-300 text-xs">
                    Pencatatan downtime akan otomatis mengubah status mesin menjadi <strong class="text-white font-mono">DOWN</strong> hingga masalah terselesaikan.
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-medium text-slate-300">Pilih Mesin yang Berhenti <span class="text-rose-400">*</span></label>
                    <select name="machine_id" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-rose-500" required>
                        <option value="">-- Pilih Mesin --</option>
                        @foreach($machines as $m)
                            <option value="{{ $m->id }}">{{ $m->machine_code }} - {{ $m->machine_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-medium text-slate-300">Waktu Mulai Berhenti <span class="text-rose-400">*</span></label>
                        <input type="datetime-local" name="start_datetime" value="{{ now()->format('Y-m-d\TH:i') }}" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-rose-500 font-mono" required>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-medium text-slate-300">Waktu Selesai (Opsional)</label>
                        <input type="datetime-local" name="end_datetime" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-rose-500 font-mono">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-medium text-slate-300">Alasan / Penyebab Berhenti <span class="text-rose-400">*</span></label>
                    <input type="text" name="reason" placeholder="Contoh: Jarum patah massal / Listrik padam / Dinamo panas" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-rose-500" required>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-medium text-slate-300">Tindakan Penanganan yang Dilakukan</label>
                    <textarea name="action_taken" rows="2" placeholder="Ganti jarum slot 14-16, setel tegangan benang..." class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-rose-500"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-800">
                    <button type="button" @click="showDowntimeModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-rose-500 text-slate-950 font-bold text-xs uppercase tracking-wider">Simpan Downtime</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 3: LAPOR KENDALA PRODUKSI -->
    <div 
        x-show="showIssueModal" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
        <div 
            @click.away="showIssueModal = false" 
            class="bg-slate-900 border border-slate-800 rounded-2xl max-w-lg w-full p-6 space-y-4 shadow-2xl"
        >
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <h3 class="text-base font-bold text-amber-400 flex items-center gap-2">
                    <span>⚠️</span> Laporkan Kendala Teknis Produksi
                </h3>
                <button type="button" @click="showIssueModal = false" class="text-slate-400 hover:text-white">✕</button>
            </div>

            <form action="{{ route('maintenance.issues.store') }}" method="POST" class="space-y-4">
                @csrf

                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-medium text-slate-300">Mesin Terkait</label>
                        <select name="machine_id" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-amber-500">
                            <option value="">-- Umum / Semua --</option>
                            @foreach($machines as $m)
                                <option value="{{ $m->id }}">{{ $m->machine_code }} - {{ $m->machine_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-medium text-slate-300">Tingkat Keparahan <span class="text-rose-400">*</span></label>
                        <select name="severity" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-amber-500 font-mono" required>
                            <option value="LOW">LOW (Rendah)</option>
                            <option value="MEDIUM" selected>MEDIUM (Sedang)</option>
                            <option value="HIGH">HIGH (Tinggi)</option>
                            <option value="CRITICAL">CRITICAL (Kritis / Hentikan)</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-medium text-slate-300">Waktu Kejadian <span class="text-rose-400">*</span></label>
                        <input type="datetime-local" name="issue_date" value="{{ now()->format('Y-m-d\TH:i') }}" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-amber-500 font-mono" required>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-medium text-slate-300">Jenis Kendala <span class="text-rose-400">*</span></label>
                        <input type="text" name="issue_type" placeholder="Contoh: Garis jarum berulang / Oli menetes" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-amber-500" required>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-medium text-slate-300">Uraian Masalah</label>
                    <textarea name="description" rows="2" placeholder="Deskripsi kronologi kendala kain atau setting mesin..." class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-amber-500"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-800">
                    <button type="button" @click="showIssueModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 text-slate-950 font-bold text-xs uppercase tracking-wider">Catat Kendala</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 4: SELESAIKAN DOWNTIME -->
    <div 
        x-show="showResolveDowntimeModal" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
        <div 
            @click.away="showResolveDowntimeModal = false" 
            class="bg-slate-900 border border-slate-800 rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl"
        >
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <h3 class="text-base font-bold text-emerald-400">
                    Pemulihan Mesin <span x-text="activeDowntimeMachine"></span>
                </h3>
                <button type="button" @click="showResolveDowntimeModal = false" class="text-slate-400 hover:text-white">✕</button>
            </div>

            <form :action="`{{ url('maintenance/downtimes') }}/${activeDowntimeId}/resolve`" method="POST" class="space-y-4">
                @csrf
                @method('PATCH')

                <div class="space-y-1.5">
                    <label class="block text-xs font-medium text-slate-300">Waktu Selesai Pemulihan <span class="text-rose-400">*</span></label>
                    <input type="datetime-local" name="end_datetime" value="{{ now()->format('Y-m-d\TH:i') }}" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-emerald-500 font-mono" required>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-medium text-slate-300">Tindakan Penanganan yang Telah Selesai <span class="text-rose-400">*</span></label>
                    <textarea name="action_taken" rows="3" placeholder="Sebutkan langkah perbaikan yang telah dilakukan teknisi/operator..." class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-emerald-500" required></textarea>
                </div>

                <div class="p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 text-xs">
                    Setelah disimpan, status mesin akan otomatis kembali ke <strong class="text-white font-mono">RUNNING</strong>.
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-800">
                    <button type="button" @click="showResolveDowntimeModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 text-slate-950 font-bold text-xs uppercase tracking-wider">Konfirmasi Pulih</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 5: SELESAIKAN MAINTENANCE -->
    <div 
        x-show="showCompleteMaintenanceModal" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
        <div 
            @click.away="showCompleteMaintenanceModal = false" 
            class="bg-slate-900 border border-slate-800 rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl"
        >
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <h3 class="text-base font-bold text-emerald-400">
                    Selesaikan Servis Mesin <span x-text="activeMaintenanceMachine"></span>
                </h3>
                <button type="button" @click="showCompleteMaintenanceModal = false" class="text-slate-400 hover:text-white">✕</button>
            </div>

            <form :action="`{{ url('maintenance') }}/${activeMaintenanceId}/status`" method="POST" class="space-y-4">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="COMPLETED">

                <div class="space-y-1.5">
                    <label class="block text-xs font-medium text-slate-300">Nama Teknisi / Pelaksana</label>
                    <input type="text" name="technician" placeholder="Nama teknisi pelaksana" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-emerald-500">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-medium text-slate-300">Biaya Akhir (Rp)</label>
                        <input type="number" step="0.01" name="cost" value="0" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-emerald-500 font-mono">
                    </div>

                    <x-date-picker 
                        name="next_maintenance_date" 
                        value="{{ now()->addMonth()->format('Y-m-d') }}" 
                        label="Jadwal Perawatan Berikutnya" 
                        placeholder="DD/MM/YYYY" 
                    />
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-800">
                    <button type="button" @click="showCompleteMaintenanceModal = false" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-success btn-shimmer">Tandai Selesai</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
