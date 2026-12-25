@extends('layouts.app')

@section('title', 'Saldo & Master Benang (Material Balance) - SIMANIS')

@section('content')
<div class="space-y-6">

    <!-- Header & Action -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold font-mono tracking-wider bg-teal-500/10 text-teal-400 border border-teal-500/20 uppercase">
                    PHASE 5 : MATERIAL BALANCE
                </span>
                <span class="text-xs text-slate-500 font-mono">SIMANIS CONTROL</span>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight mt-1 flex items-center gap-2">
                <svg class="w-7 h-7 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
                Saldo Material Benang (Material Balance)
            </h1>
            <p class="text-sm text-slate-400 mt-0.5">
                Pemantauan total stok benang per jenis benang, akumulasi penerimaan, pemakaian produksi, dan sisa stok fisik.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a 
                href="{{ route('master.yarns.index') }}" 
                class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 text-xs font-semibold transition-all"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                </svg>
                Master Jenis Benang
            </a>

            <a 
                href="{{ route('material.batches.create') }}" 
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-teal-500 to-emerald-600 hover:from-teal-400 hover:to-emerald-500 text-slate-950 font-bold text-xs uppercase tracking-wider shadow-lg shadow-teal-950/50 transition-all duration-150 transform hover:-translate-y-0.5 active:translate-y-0"
            >
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                Penerimaan Benang Baru
            </a>
        </div>
    </div>

    <!-- 3 Core Balance Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Jenis Benang -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md relative overflow-hidden group hover:border-slate-700/80 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Jenis Benang</span>
                <span class="p-2 rounded-xl bg-slate-800/80 text-teal-400 border border-slate-700/50">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-bold font-mono text-white">{{ number_format($stats['total_yarns']) }}</span>
                <span class="text-xs text-slate-400">Varian Benang</span>
            </div>
            <div class="mt-2 text-[11px] font-mono text-slate-400">
                Tersebar di {{ number_format($stats['total_batches']) }} batch
            </div>
        </div>

        <!-- Received Weight -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md relative overflow-hidden group hover:border-slate-700/80 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Received Weight</span>
                <span class="p-2 rounded-xl bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5 font-mono">
                <span class="text-2xl font-bold text-white">{{ number_format($stats['received_weight_kg'], 2, ',', '.') }}</span>
                <span class="text-xs text-slate-400">kg</span>
            </div>
            <div class="mt-2 text-[11px] text-slate-400">Total penerimaan benang masuk</div>
        </div>

        <!-- Used Weight -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md relative overflow-hidden group hover:border-slate-700/80 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Used Weight</span>
                <span class="p-2 rounded-xl bg-amber-500/10 text-amber-400 border border-amber-500/20">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5 font-mono">
                <span class="text-2xl font-bold text-amber-400">{{ number_format($stats['used_weight_kg'], 2, ',', '.') }}</span>
                <span class="text-xs text-slate-400">kg</span>
            </div>
            <div class="mt-2 text-[11px] text-slate-400">Total pemakaian produksi & keluar</div>
        </div>

        <!-- Remaining Weight -->
        <div class="p-4 rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md relative overflow-hidden group hover:border-slate-700/80 transition-all">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Remaining Weight</span>
                <span class="p-2 rounded-xl bg-teal-500/10 text-teal-400 border border-teal-500/20">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-1.5 font-mono">
                <span class="text-2xl font-bold text-teal-300">{{ number_format($stats['remaining_weight_kg'], 2, ',', '.') }}</span>
                <span class="text-xs text-slate-400">kg</span>
            </div>
            <div class="mt-2 text-[11px] text-teal-400 font-mono">Saldo stok benang siap pakai</div>
        </div>
    </div>

    <!-- Table: Balance per Jenis Benang -->
    <div class="rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md overflow-hidden shadow-xl shadow-slate-950/20">
        <div class="p-4 bg-slate-950/50 border-b border-slate-800 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
                <h3 class="text-sm font-bold text-white uppercase tracking-wider">
                    Daftar Saldo per Master Jenis Benang
                </h3>
            </div>
            <span class="text-xs font-mono text-slate-400">Akumulasi seluruh batch penerimaan</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-800/80 bg-slate-950/40 text-[11px] font-mono uppercase tracking-wider text-slate-400">
                        <th class="py-3.5 px-4">Kode & Nama Benang</th>
                        <th class="py-3.5 px-4">Brand / Pabrik</th>
                        <th class="py-3.5 px-4">Tipe & Satuan</th>
                        <th class="py-3.5 px-4 text-center">Batch Aktif</th>
                        <th class="py-3.5 px-4 text-right">Received (kg)</th>
                        <th class="py-3.5 px-4 text-right">Used (kg)</th>
                        <th class="py-3.5 px-4 text-right">Remaining (kg)</th>
                        <th class="py-3.5 px-4 text-center">Kesehatan Stok</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50 text-xs">
                    @forelse($yarns as $y)
                        <tr class="hover:bg-slate-800/30 transition-colors group">
                            <!-- Kode & Nama -->
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-white flex items-center gap-2">
                                    <span>{{ $y->yarn_name }}</span>
                                    <span class="px-2 py-0.2 rounded text-[10px] bg-slate-800 text-teal-400 font-mono">
                                        {{ $y->yarn_code }}
                                    </span>
                                </div>
                            </td>

                            <!-- Brand -->
                            <td class="py-3.5 px-4 text-slate-300">
                                {{ $y->brand ?: 'Tanpa Merek' }}
                            </td>

                            <!-- Tipe & Satuan -->
                            <td class="py-3.5 px-4 text-slate-400 font-mono">
                                {{ $y->yarn_type ?: '-' }} / {{ $y->unit }}
                            </td>

                            <!-- Batch Aktif -->
                            <td class="py-3.5 px-4 text-center font-mono">
                                <span class="text-teal-300 font-bold">{{ $y->active_batch_count }}</span>
                                <span class="text-slate-400 text-[10px]">/ {{ $y->batch_count }} total</span>
                            </td>

                            <!-- Received Weight -->
                            <td class="py-3.5 px-4 text-right font-mono font-bold text-white">
                                {{ number_format($y->received_weight_kg, 2, ',', '.') }} kg
                            </td>

                            <!-- Used Weight -->
                            <td class="py-3.5 px-4 text-right font-mono text-amber-400 font-bold">
                                {{ number_format($y->used_weight_kg, 2, ',', '.') }} kg
                            </td>

                            <!-- Remaining Weight -->
                            <td class="py-3.5 px-4 text-right font-mono font-bold text-teal-300 text-sm">
                                {{ number_format($y->remaining_weight_kg, 2, ',', '.') }} kg
                            </td>

                            <!-- Status Kesehatan Stok -->
                            <td class="py-3.5 px-4 text-center">
                                @if($y->remaining_weight_kg > 500)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                        Stok Aman
                                    </span>
                                @elseif($y->remaining_weight_kg > 0)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20">
                                        Stok Terbatas
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-slate-500/10 text-slate-400 border border-slate-500/20">
                                        Kosong
                                    </span>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="py-3.5 px-4 text-right">
                                <a 
                                    href="{{ route('material.batches.index', ['yarn_id' => $y->id]) }}" 
                                    class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-teal-300 border border-slate-700 hover:border-teal-500/40 text-[11px] font-semibold transition-all inline-flex items-center gap-1"
                                >
                                    <span>Lihat Batch</span>
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-8 text-center text-slate-500">
                                Belum ada master jenis benang terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
