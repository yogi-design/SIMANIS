@extends('layouts.app')

@section('title', 'Backup Database - SIMANIS')

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-800">
        <div>
            <div class="flex items-center space-x-2 text-xs font-mono text-teal-400 mb-1">
                <span>SIMANIS</span>
                <span>/</span>
                <span>SYSTEM</span>
                <span>/</span>
                <span class="text-slate-300">Backup</span>
            </div>
            <h1 class="text-2xl font-extrabold text-white tracking-tight">Backup &amp; Arsip Database</h1>
            <p class="text-xs text-slate-400 mt-1">
                Buat cadangan data SQL dari database <span class="font-mono text-teal-300">{{ $dbName }}</span> dan unduh kapan saja.
            </p>
        </div>

        <form action="{{ route('system.backup.create') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-orchid btn-shimmer">
                + Buat Backup SQL Sekarang
            </button>
        </form>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs font-mono">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs font-mono">{{ session('error') }}</div>
    @endif

    <!-- Backup List -->
    <div class="rounded-2xl bg-[#0B1325] border border-slate-800 overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800 bg-slate-950/50 text-[11px] font-mono uppercase text-slate-400">
                        <th class="py-3.5 px-4">Nama File Backup</th>
                        <th class="py-3.5 px-4">Tanggal Dibuat</th>
                        <th class="py-3.5 px-4 text-right">Ukuran</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-mono">
                    @forelse($files as $file)
                        <tr class="hover:bg-slate-800/30">
                            <td class="py-3.5 px-4 font-bold text-teal-300">{{ $file->name }}</td>
                            <td class="py-3.5 px-4 text-slate-300">{{ $file->modified_at }}</td>
                            <td class="py-3.5 px-4 text-right text-slate-200">{{ number_format($file->size_kb, 2) }} KB</td>
                            <td class="py-3.5 px-4 text-right space-x-2">
                                <a href="{{ route('system.backup.download', $file->name) }}" class="px-3 py-1.5 rounded-lg bg-teal-500/15 hover:bg-teal-500/25 text-teal-300 border border-teal-500/30 text-[11px] font-semibold inline-block">
                                    Unduh SQL
                                </a>
                                <form action="{{ route('system.backup.destroy', $file->name) }}" method="POST" class="inline" onsubmit="return confirm('Hapus file backup {{ $file->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-300 border border-rose-500/30 text-[11px] font-semibold">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-slate-500 font-sans">
                                Belum ada file backup tersimpan. Klik "Buat Backup SQL Sekarang" untuk mencadangkan database.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
