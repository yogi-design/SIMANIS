@extends('layouts.app')

@section('title', 'Security & Audit Logs - SIMANIS')

@section('content')
<div class="space-y-6" x-data="{ selectedLog: null, modalOpen: false }">

    <!-- Header & Title -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold font-mono tracking-wider bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 uppercase">
                    PHASE 13 : SECURITY & AUDIT
                </span>
                <span class="text-xs text-slate-500 font-mono">AUDIT TRAIL & LOGS</span>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight mt-1 flex items-center gap-2">
                <svg class="w-7 h-7 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                Audit Log & Jejak Keamanan Sistem
            </h1>
            <p class="text-sm text-slate-400 mt-0.5">
                Pencatatan real-time seluruh aktivitas operasional, autentikasi, serta perubahan data kritis dengan perlindungan sanitasi kredensial.
            </p>
        </div>

        <div class="flex items-center gap-2 text-xs font-mono text-slate-400 bg-slate-900/80 px-3 py-2 rounded-xl border border-slate-800">
            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
            Role Enforcement: <span class="text-emerald-400 font-bold uppercase">{{ Auth::user()->role?->role_code ?? 'ACTIVE' }}</span>
        </div>
    </div>

    <!-- Metric Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <!-- 1. Total Aktivitas -->
        <div class="p-4 rounded-2xl border border-slate-800 bg-slate-900/60 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Log Aktivitas</span>
                <span class="p-1.5 rounded-lg bg-indigo-500/10 text-indigo-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-bold font-mono text-white">{{ number_format($stats['total_logs']) }}</span>
                <span class="text-xs text-slate-400">Aksi</span>
            </div>
            <div class="text-[10px] text-slate-500 mt-1 font-mono">Terekam sejak sistem aktif</div>
        </div>

        <!-- 2. Aktivitas Hari Ini -->
        <div class="p-4 rounded-2xl border border-slate-800 bg-slate-900/60 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Aktivitas Hari Ini</span>
                <span class="p-1.5 rounded-lg bg-emerald-500/10 text-emerald-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-bold font-mono text-emerald-400">{{ number_format($stats['today_activities']) }}</span>
                <span class="text-xs text-slate-400">Event</span>
            </div>
            <div class="text-[10px] text-slate-500 mt-1 font-mono">{{ now()->translatedFormat('d F Y') }}</div>
        </div>

        <!-- 3. Perubahan Kritis -->
        <div class="p-4 rounded-2xl border border-slate-800 bg-slate-900/60 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Perubahan Kritis</span>
                <span class="p-1.5 rounded-lg bg-amber-500/10 text-amber-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-bold font-mono text-amber-400">{{ number_format($stats['total_critical']) }}</span>
                <span class="text-xs text-slate-400">Mutasi</span>
            </div>
            <div class="text-[10px] text-slate-500 mt-1 font-mono">Roll, QC, SJ, Kontrabon</div>
        </div>

        <!-- 4. Total Sesi Login -->
        <div class="p-4 rounded-2xl border border-slate-800 bg-slate-900/60 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Sesi Login Pengguna</span>
                <span class="p-1.5 rounded-lg bg-teal-500/10 text-teal-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-2xl font-bold font-mono text-teal-400">{{ number_format($stats['total_logins']) }}</span>
                <span class="text-xs text-slate-400">Kali</span>
            </div>
            <div class="text-[10px] text-slate-500 mt-1 font-mono">Keamanan password terenkripsi</div>
        </div>
    </div>

    <!-- Filters & Search Toolbar -->
    <div class="p-4 rounded-2xl border border-slate-800 bg-slate-900/70 shadow-sm">
        <form method="GET" action="{{ route('audit-logs.index') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-12 gap-3 items-end">
            <!-- Aksi Filter -->
            <div class="md:col-span-3">
                <label class="block text-[11px] font-semibold uppercase text-slate-400 mb-1">Aksi Aktivitas</label>
                <select name="action" class="w-full bg-slate-950 border border-slate-700/80 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-indigo-500">
                    <option value="">Semua Aksi (All Actions)</option>
                    @foreach($availableActions as $act)
                        <option value="{{ $act }}" {{ $actionFilter === $act ? 'selected' : '' }}>{{ $act }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Pengguna Filter -->
            <div class="md:col-span-3">
                <label class="block text-[11px] font-semibold uppercase text-slate-400 mb-1">Pengguna (User)</label>
                <select name="user_id" class="w-full bg-slate-950 border border-slate-700/80 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-indigo-500">
                    <option value="">Semua Pengguna (All Users)</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ (string)$userFilter === (string)$u->id ? 'selected' : '' }}>
                            {{ $u->username }} ({{ $u->role?->role_code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Tanggal Dari -->
            <div class="md:col-span-2">
                <x-date-picker 
                    name="date_from" 
                    value="{{ $dateFrom }}" 
                    label="Dari Tanggal" 
                    placeholder="DD/MM/YYYY" 
                />
            </div>

            <!-- Tanggal Sampai -->
            <div class="md:col-span-2">
                <x-date-picker 
                    name="date_to" 
                    value="{{ $dateTo }}" 
                    label="Sampai Tanggal" 
                    placeholder="DD/MM/YYYY" 
                />
            </div>

            <!-- Tombol Filter & Reset -->
            <div class="md:col-span-2 flex items-end gap-2">
                <button type="submit" class="btn btn-orchid btn-shimmer w-full h-[38px]">
                    Filter
                </button>
                @if($actionFilter || $userFilter || $dateFrom || $dateTo || $search)
                    <a href="{{ route('audit-logs.index') }}" class="btn btn-dark h-[38px] px-3" title="Reset Filter">
                        ✕
                    </a>
                @endif
            </div>

            <!-- Search Keyword -->
            <div class="md:col-span-12 mt-1">
                <div class="relative">
                    <input 
                        type="text" 
                        name="search" 
                        value="{{ $search }}" 
                        placeholder="Cari berdasarkan tabel target (mis: production_rolls, deliveries), IP address, atau ID record..."
                        class="w-full bg-slate-950 border border-slate-800 rounded-xl pl-9 pr-4 py-2 text-xs text-slate-200 focus:outline-none focus:border-indigo-500"
                    >
                    <svg class="w-4 h-4 text-slate-500 absolute left-3 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>
        </form>
    </div>

    <!-- Data Table -->
    <div class="rounded-2xl border border-slate-800 bg-slate-900/60 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-950/80 border-b border-slate-800 text-[11px] font-semibold text-slate-400 uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3">Waktu (Timestamp)</th>
                        <th class="px-4 py-3">Aksi (Action)</th>
                        <th class="px-4 py-3">Pengguna & Role</th>
                        <th class="px-4 py-3">Target Entitas</th>
                        <th class="px-4 py-3">Keterangan / Alasan (Reason)</th>
                        <th class="px-4 py-3">IP & Client</th>
                        <th class="px-4 py-3 text-right">Detail Diff</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 text-slate-300">
                    @forelse($logs as $log)
                        @php
                            $actionBadgeClasses = match($log->action) {
                                'LOGIN' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30',
                                'LOGOUT' => 'bg-slate-500/10 text-slate-400 border-slate-500/30',
                                'CREATE' => 'bg-teal-500/10 text-teal-400 border-teal-500/30',
                                'UPDATE' => 'bg-amber-500/10 text-amber-400 border-amber-500/30',
                                'DELETE' => 'bg-rose-500/10 text-rose-400 border-rose-500/30',
                                'APPROVE' => 'bg-purple-500/10 text-purple-400 border-purple-500/30',
                                'CONFIRM' => 'bg-blue-500/10 text-blue-400 border-blue-500/30',
                                'QC' => 'bg-cyan-500/10 text-cyan-400 border-cyan-500/30',
                                'DELIVERY' => 'bg-orange-500/10 text-orange-400 border-orange-500/30',
                                'CONTRACT_BON' => 'bg-indigo-500/10 text-indigo-400 border-indigo-500/30',
                                'MAINTENANCE' => 'bg-yellow-500/10 text-yellow-400 border-yellow-500/30',
                                default => 'bg-slate-700/20 text-slate-300 border-slate-600/30',
                            };

                            $reasonText = $log->new_values['reason'] 
                                ?? $log->old_values['reason'] 
                                ?? '-';
                        @endphp
                        <tr class="hover:bg-slate-800/40 transition-colors">
                            <!-- Timestamp -->
                            <td class="px-4 py-3 whitespace-nowrap font-mono text-[11px] text-slate-400">
                                <div>{{ $log->created_at ? $log->created_at->format('d/m/Y H:i:s') : '-' }}</div>
                                <div class="text-[10px] text-slate-500">{{ $log->created_at ? $log->created_at->diffForHumans() : '' }}</div>
                            </td>

                            <!-- Action -->
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold font-mono border {{ $actionBadgeClasses }}">
                                    {{ $log->action }}
                                </span>
                            </td>

                            <!-- User & Role -->
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($log->user)
                                    <div class="font-medium text-slate-200">{{ $log->user->username }}</div>
                                    <div class="text-[10px] text-slate-400 font-mono">
                                        <span class="px-1.5 py-0.5 rounded bg-slate-800 border border-slate-700 text-slate-300">
                                            {{ $log->user->role?->role_code ?? 'USER' }}
                                        </span>
                                    </div>
                                @else
                                    <span class="text-slate-500 font-mono text-[11px]">System / Automated</span>
                                @endif
                            </td>

                            <!-- Target Table & ID -->
                            <td class="px-4 py-3 whitespace-nowrap font-mono text-[11px]">
                                @if($log->table_name)
                                    <div class="text-slate-200 font-semibold">{{ $log->table_name }}</div>
                                    <div class="text-slate-500 text-[10px]">ID: #{{ $log->record_id ?? 'N/A' }}</div>
                                @else
                                    <span class="text-slate-500">-</span>
                                @endif
                            </td>

                            <!-- Reason -->
                            <td class="px-4 py-3 max-w-xs truncate text-slate-300" title="{{ $reasonText }}">
                                {{ $reasonText }}
                            </td>

                            <!-- IP Address -->
                            <td class="px-4 py-3 whitespace-nowrap font-mono text-[11px] text-slate-400">
                                <div>{{ $log->ip_address ?? '127.0.0.1' }}</div>
                            </td>

                            <!-- Action Button -->
                            <td class="px-4 py-3 whitespace-nowrap text-right">
                                <button 
                                    type="button"
                                    @click="selectedLog = {{ json_encode($log) }}; modalOpen = true"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 text-[11px] font-medium transition-colors"
                                >
                                    <svg class="w-3.5 h-3.5 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    Inspect
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-slate-500">
                                <div class="flex flex-col items-center justify-center">
                                    <svg class="w-10 h-10 text-slate-600 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <p class="text-sm font-medium text-slate-400">Belum ada catatan aktivitas audit log yang sesuai.</p>
                                    <p class="text-xs text-slate-600 mt-1">Aktivitas baru akan otomatis dicatat setiap kali pengguna berinteraksi.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="p-4 border-t border-slate-800 bg-slate-950/40">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Detail Inspect JSON Payload & Diff -->
    <div 
        x-show="modalOpen" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
        @keydown.escape.window="modalOpen = false"
    >
        <div 
            class="bg-slate-900 border border-slate-700/80 rounded-2xl w-full max-w-4xl max-h-[90vh] flex flex-col shadow-2xl overflow-hidden"
            @click.away="modalOpen = false"
        >
            <!-- Header Modal -->
            <div class="px-6 py-4 border-b border-slate-800 flex items-center justify-between bg-slate-950/60">
                <div class="flex items-center gap-3">
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30" x-text="selectedLog?.action"></span>
                    <h3 class="text-base font-bold text-white">
                        Inspeksi Detail Audit Trail #<span x-text="selectedLog?.id"></span>
                    </h3>
                </div>
                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-white transition-colors">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Content Modal -->
            <div class="p-6 overflow-y-auto space-y-5 text-xs text-slate-300">
                <!-- Meta Info Grid -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-3 rounded-xl bg-slate-950 border border-slate-800 font-mono">
                    <div>
                        <span class="text-slate-500 block text-[10px]">TABEL</span>
                        <span class="text-slate-200 font-semibold" x-text="selectedLog?.table_name ?? '-'"></span>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-[10px]">RECORD ID</span>
                        <span class="text-slate-200 font-semibold" x-text="selectedLog?.record_id ?? '-'"></span>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-[10px]">IP ADDRESS</span>
                        <span class="text-slate-200 font-semibold" x-text="selectedLog?.ip_address ?? '-'"></span>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-[10px]">TIMESTAMP</span>
                        <span class="text-slate-200 font-semibold" x-text="selectedLog?.created_at ?? '-'"></span>
                    </div>
                </div>

                <!-- User Agent -->
                <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 font-mono text-[11px]">
                    <span class="text-slate-500 block text-[10px] uppercase">User Agent / Client Device</span>
                    <span class="text-slate-300 break-all" x-text="selectedLog?.user_agent ?? '-'"></span>
                </div>

                <!-- Diff Values Comparison -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Nilai Lama (Old Values) -->
                    <div class="flex flex-col rounded-xl border border-slate-800 bg-slate-950/80 overflow-hidden">
                        <div class="px-3 py-2 bg-slate-900 border-b border-slate-800 font-semibold text-rose-400 flex items-center justify-between">
                            <span>Old Values (Nilai Sebelum)</span>
                            <span class="text-[10px] font-mono text-slate-500">JSON Payload</span>
                        </div>
                        <div class="p-3 flex-1 overflow-x-auto">
                            <pre class="font-mono text-[11px] text-slate-300 whitespace-pre-wrap" x-text="JSON.stringify(selectedLog?.old_values, null, 2) || 'null'"></pre>
                        </div>
                    </div>

                    <!-- Nilai Baru (New Values) -->
                    <div class="flex flex-col rounded-xl border border-slate-800 bg-slate-950/80 overflow-hidden">
                        <div class="px-3 py-2 bg-slate-900 border-b border-slate-800 font-semibold text-emerald-400 flex items-center justify-between">
                            <span>New Values (Nilai Sesudah)</span>
                            <span class="text-[10px] font-mono text-slate-500">Sanitized & Safe</span>
                        </div>
                        <div class="p-3 flex-1 overflow-x-auto">
                            <pre class="font-mono text-[11px] text-slate-300 whitespace-pre-wrap" x-text="JSON.stringify(selectedLog?.new_values, null, 2) || 'null'"></pre>
                        </div>
                    </div>
                </div>

                <!-- Security Assurance Banner -->
                <div class="p-3 rounded-xl bg-indigo-950/30 border border-indigo-800/40 text-[11px] text-indigo-300 flex items-center gap-2">
                    <svg class="w-4 h-4 text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    <span><strong>Jaminan Keamanan:</strong> Seluruh kata sandi (password) dan token kredensial telah disanitasi secara otomatis dan dilarang disimpan ke audit log.</span>
                </div>
            </div>

            <!-- Footer Modal -->
            <div class="px-6 py-3 border-t border-slate-800 bg-slate-950/80 flex justify-end">
                <button type="button" @click="modalOpen = false" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-xl text-xs font-semibold transition-colors">
                    Tutup
                </button>
            </div>
        </div>
    </div>

</div>
@endsection
