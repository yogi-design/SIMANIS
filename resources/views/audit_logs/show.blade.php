@extends('layouts.app')

@section('title', 'Detail Audit Log #' . $auditLog->id . ' - SIMANIS')

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('audit-logs.index') }}" class="text-xs font-mono text-slate-400 hover:text-white transition-colors">
                    ← Kembali ke Daftar Audit Log
                </a>
                <span class="text-slate-600">/</span>
                <span class="text-xs font-mono text-indigo-400">#{{ $auditLog->id }}</span>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight mt-1 flex items-center gap-2">
                Detail Catatan Audit Log
            </h1>
        </div>

        <div>
            <span class="px-3 py-1.5 rounded-xl text-xs font-mono font-bold bg-indigo-500/10 text-indigo-400 border border-indigo-500/20">
                AKSI: {{ $auditLog->action }}
            </span>
        </div>
    </div>

    <!-- Metadata Card -->
    <div class="p-6 rounded-2xl border border-slate-800 bg-slate-900/60 shadow-sm space-y-6">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 font-mono text-xs">
            <div class="p-3 rounded-xl bg-slate-950 border border-slate-800">
                <span class="text-slate-500 block text-[11px] mb-1">TABEL TARGET</span>
                <span class="text-slate-200 font-bold">{{ $auditLog->table_name ?? '-' }}</span>
            </div>
            <div class="p-3 rounded-xl bg-slate-950 border border-slate-800">
                <span class="text-slate-500 block text-[11px] mb-1">RECORD ID</span>
                <span class="text-slate-200 font-bold">#{{ $auditLog->record_id ?? '-' }}</span>
            </div>
            <div class="p-3 rounded-xl bg-slate-950 border border-slate-800">
                <span class="text-slate-500 block text-[11px] mb-1">PENGGUNA</span>
                <span class="text-slate-200 font-bold">{{ $auditLog->user?->username ?? 'System' }}</span>
                <span class="text-[10px] text-slate-500">({{ $auditLog->user?->role?->role_code ?? '-' }})</span>
            </div>
            <div class="p-3 rounded-xl bg-slate-950 border border-slate-800">
                <span class="text-slate-500 block text-[11px] mb-1">WAKTU (TIMESTAMP)</span>
                <span class="text-slate-200 font-bold">{{ $auditLog->created_at ? $auditLog->created_at->format('d/m/Y H:i:s') : '-' }}</span>
            </div>
        </div>

        <div class="p-4 rounded-xl bg-slate-950 border border-slate-800 font-mono text-xs">
            <span class="text-slate-500 block text-[11px] mb-1">CLIENT IP & USER AGENT</span>
            <div class="text-slate-300">IP: {{ $auditLog->ip_address ?? '-' }}</div>
            <div class="text-slate-400 text-[11px] break-all mt-0.5">{{ $auditLog->user_agent ?? '-' }}</div>
        </div>

        <!-- Diff Payloads -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
            <div class="rounded-xl border border-slate-800 bg-slate-950 overflow-hidden">
                <div class="px-4 py-3 bg-slate-900 border-b border-slate-800 font-semibold text-rose-400">
                    Old Values (Nilai Sebelum)
                </div>
                <div class="p-4 overflow-x-auto">
                    <pre class="font-mono text-[11px] text-slate-300 whitespace-pre-wrap">{{ json_encode($auditLog->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: 'null' }}</pre>
                </div>
            </div>

            <div class="rounded-xl border border-slate-800 bg-slate-950 overflow-hidden">
                <div class="px-4 py-3 bg-slate-900 border-b border-slate-800 font-semibold text-emerald-400">
                    New Values (Nilai Sesudah)
                </div>
                <div class="p-4 overflow-x-auto">
                    <pre class="font-mono text-[11px] text-slate-300 whitespace-pre-wrap">{{ json_encode($auditLog->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: 'null' }}</pre>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
