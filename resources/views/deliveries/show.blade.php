@extends('layouts.app')

@section('title', 'Surat Jalan ' . $delivery->delivery_number . ' - SIMANIS')

@section('content')
<div class="space-y-6 max-w-5xl mx-auto" x-data="{ showDeliverModal: false, showCancelModal: false }">

    <!-- Print Hide: Navigation & Top Action Bar -->
    <div class="print:hidden flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('deliveries.index') }}" class="text-xs font-semibold text-slate-400 hover:text-teal-400 transition-colors flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Daftar Surat Jalan
                </a>
                <span class="text-slate-600">•</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-teal-500/10 text-teal-400 border border-teal-500/20">
                    DETIL PENGIRIMAN
                </span>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight mt-1 flex items-center gap-2 font-mono">
                {{ $delivery->delivery_number }}
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">
                Surat Jalan untuk Order <span class="font-mono text-teal-400 font-semibold">{{ $delivery->order?->order_number ?? '-' }}</span> — Pelanggan: <span class="text-white font-medium">{{ $delivery->customer?->customer_name ?? '-' }}</span>
            </p>
        </div>

        <div class="flex items-center flex-wrap gap-2">
            <!-- Cetak Surat Jalan -->
            <button 
                type="button" 
                onclick="window.print()" 
                class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white border border-slate-700 text-xs font-semibold transition-all flex items-center gap-1.5 shadow-sm"
                title="Cetak Dokumen Surat Jalan"
            >
                <svg class="w-4 h-4 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                <span>Cetak SJ</span>
            </button>

            <!-- Edit Button (Only DRAFT) -->
            @if($delivery->canBeEdited())
                <a 
                    href="{{ route('deliveries.edit', $delivery) }}" 
                    class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-amber-300 border border-slate-700 text-xs font-semibold transition-all flex items-center gap-1.5"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    <span>Ubah Draft</span>
                </a>
            @endif

            <!-- Workflow Status Actions -->
            @if($delivery->status === 'DRAFT')
                <!-- Mark as READY -->
                <form action="{{ route('deliveries.update-status', $delivery) }}" method="POST" class="inline">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="READY">
                    <button 
                        type="submit" 
                        class="px-3.5 py-2 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 text-amber-300 border border-amber-500/40 text-xs font-bold uppercase tracking-wider transition-all flex items-center gap-1.5"
                        onclick="return confirm('Tandai Surat Jalan ini SIAP DIKIRIM (READY)?')"
                    >
                        <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                        <span>Siap Kirim (READY)</span>
                    </button>
                </form>
            @endif

            @if($delivery->status === 'READY')
                <!-- Mark as DELIVERED Modal Trigger -->
                <button 
                    type="button" 
                    @click="showDeliverModal = true" 
                    class="px-4 py-2 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-400 hover:to-teal-500 text-slate-950 font-bold text-xs uppercase tracking-wider shadow-lg shadow-emerald-950/40 transition-all flex items-center gap-1.5"
                >
                    <svg class="w-4 h-4 stroke-[2.5]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Konfirmasi Terkirim (DELIVERED)</span>
                </button>
            @endif

            <!-- Cancel Button -->
            @if($delivery->canBeCancelled())
                <button 
                    type="button" 
                    @click="showCancelModal = true" 
                    class="px-3 py-2 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/30 text-xs font-semibold transition-all flex items-center gap-1"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    <span>Batalkan SJ</span>
                </button>
            @endif
        </div>
    </div>

    <!-- Alert / Banner Feedback -->
    @if(session('success'))
        <div class="print:hidden p-4 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs flex items-center gap-2">
            <svg class="w-5 h-5 shrink-0 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="print:hidden p-4 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-300 text-xs flex items-center gap-2">
            <svg class="w-5 h-5 shrink-0 text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($delivery->status === 'DELIVERED')
        <div class="print:hidden p-4 rounded-2xl bg-emerald-950/40 border border-emerald-500/40 text-emerald-200 text-xs flex items-start gap-3 shadow-lg shadow-emerald-950/20">
            <div class="p-2 rounded-xl bg-emerald-500/20 text-emerald-400 shrink-0">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <div class="space-y-1">
                <div class="text-sm font-bold text-emerald-300 font-mono">PENGIRIMAN SELESAI & ROLL TERKUNCI</div>
                <p class="text-emerald-300/80">
                    Surat Jalan ini telah resmi diterima oleh <strong class="text-white">{{ $delivery->received_by_name ?? 'Pelanggan' }}</strong> pada <span class="font-mono text-emerald-400">{{ $delivery->received_at?->format('d/m/Y H:i') ?? '-' }}</span>.
                    Seluruh <strong class="text-white">{{ $delivery->total_rolls }} roll kain</strong> di dalamnya telah terkunci secara permanen dan tidak dapat dialokasikan ke pengiriman lain.
                </p>
            </div>
        </div>
    @elseif($delivery->status === 'CANCELLED')
        <div class="print:hidden p-4 rounded-2xl bg-rose-950/40 border border-rose-500/40 text-rose-200 text-xs flex items-start gap-3">
            <div class="p-2 rounded-xl bg-rose-500/20 text-rose-400 shrink-0">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </div>
            <div class="space-y-1">
                <div class="text-sm font-bold text-rose-300 font-mono">SURAT JALAN DIBATALKAN</div>
                <p class="text-rose-300/80">
                    Surat Jalan ini telah dibatalkan. Roll kain yang sebelumnya dimasukkan telah dibebaskan dan siap dialokasikan kembali ke jadwal pengiriman baru.
                </p>
            </div>
        </div>
    @endif

    <!-- OFFICIAL SURAT JALAN DOCUMENT (Formatted for Screen & Print) -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 sm:p-8 space-y-6 shadow-2xl print:border-none print:shadow-none print:p-0 print:bg-white print:text-black">
        
        <!-- Header Dokumen Surat Jalan -->
        <div class="border-b border-slate-800 print:border-black pb-6">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-3">
                        <span class="text-2xl font-black tracking-widest text-teal-400 print:text-black">SIMANIS</span>
                        <span class="text-xs text-slate-500 print:text-gray-600 font-mono border-l border-slate-700 print:border-gray-400 pl-3">INTEGRATED TEXTILE ERP</span>
                    </div>
                    <div class="text-xs text-slate-400 print:text-gray-600 mt-1 max-w-sm">
                        Kawasan Industri Tekstil Rajut & Maklon Majalaya, Jawa Barat<br>
                        Telp: (022) 595-0000 | Email: logistik@simanis.local
                    </div>
                </div>

                <div class="text-left sm:text-right space-y-1">
                    <h2 class="text-xl font-bold uppercase tracking-wider text-white print:text-black font-mono">SURAT JALAN</h2>
                    <div class="text-sm font-mono font-bold text-teal-400 print:text-black">
                        {{ $delivery->delivery_number }}
                    </div>
                    <div class="text-xs font-mono text-slate-400 print:text-gray-700">
                        Tanggal: {{ $delivery->delivery_date?->format('d F Y') ?? '-' }}
                    </div>
                    <div class="print:hidden pt-1">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold font-mono tracking-wider border {{ $delivery->status_badge_classes }}">
                            {{ $delivery->status_label }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2-Column Metadata: Customer vs Delivery Specs -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs border-b border-slate-800 print:border-black pb-6">
            
            <!-- Customer Information -->
            <div class="p-4 rounded-2xl bg-slate-950/60 print:bg-transparent border border-slate-800/80 print:border-gray-300 space-y-2">
                <span class="text-[10px] font-mono uppercase tracking-wider text-slate-400 print:text-gray-600 font-bold block">
                    Tujuan Pengiriman (Customer)
                </span>
                <div class="text-base font-bold text-white print:text-black">
                    {{ $delivery->customer?->customer_name ?? '-' }}
                </div>
                <div class="text-slate-300 print:text-gray-800">
                    {{ $delivery->customer?->address ?? 'Alamat tidak tercantum' }}
                </div>
                <div class="font-mono text-slate-400 print:text-gray-700 pt-1">
                    Telepon: {{ $delivery->customer?->phone ?? '-' }}
                </div>
                <div class="font-mono text-teal-400 print:text-black font-semibold pt-1">
                    No. Order Ref: {{ $delivery->order?->order_number ?? '-' }}
                </div>
            </div>

            <!-- Logistic & Vehicle Information -->
            <div class="p-4 rounded-2xl bg-slate-950/60 print:bg-transparent border border-slate-800/80 print:border-gray-300 space-y-2">
                <span class="text-[10px] font-mono uppercase tracking-wider text-slate-400 print:text-gray-600 font-bold block">
                    Armada & Pengemudi
                </span>
                <div class="grid grid-cols-2 gap-2 pt-1">
                    <div>
                        <span class="text-slate-500 print:text-gray-600 block text-[10px] uppercase font-mono">No. Plat Kendaraan</span>
                        <span class="font-mono font-bold text-white print:text-black text-sm">
                            {{ $delivery->vehicle_number ?? '-' }}
                        </span>
                    </div>
                    <div>
                        <span class="text-slate-500 print:text-gray-600 block text-[10px] uppercase font-mono">Nama Supir / Driver</span>
                        <span class="font-medium text-white print:text-black">
                            {{ $delivery->driver_name ?? '-' }}
                        </span>
                    </div>
                    <div>
                        <span class="text-slate-500 print:text-gray-600 block text-[10px] uppercase font-mono">Dibuat Oleh</span>
                        <span class="text-slate-300 print:text-black">
                            {{ $delivery->creator?->name ?? 'System' }}
                        </span>
                    </div>
                    <div>
                        <span class="text-slate-500 print:text-gray-600 block text-[10px] uppercase font-mono">Penerima di Lokasi</span>
                        <span class="font-semibold text-emerald-400 print:text-black">
                            {{ $delivery->received_by_name ?? 'Belum Diterima' }}
                        </span>
                    </div>
                </div>

                @if($delivery->notes)
                    <div class="pt-2 border-t border-slate-800/60 print:border-gray-300">
                        <span class="text-slate-500 print:text-gray-600 text-[10px] block">Catatan:</span>
                        <span class="text-slate-300 print:text-gray-800 italic">{{ $delivery->notes }}</span>
                    </div>
                @endif
            </div>

        </div>

        <!-- Loaded Rolls Table -->
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-xs font-mono uppercase tracking-wider font-bold text-slate-300 print:text-black">
                    Daftar Roll Kain yang Dikirim
                </h3>
                <span class="text-xs font-mono text-emerald-400 print:text-black">
                    Status Mutu: Lolos QC PASS
                </span>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-800 print:border-black">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-950/70 print:bg-gray-100 border-b border-slate-800 print:border-black font-mono text-[11px] text-slate-400 print:text-black uppercase">
                            <th class="py-2.5 px-3 w-10 text-center">No</th>
                            <th class="py-2.5 px-3">Nomor Roll</th>
                            <th class="py-2.5 px-3">Spesifikasi Kain</th>
                            <th class="py-2.5 px-3">Mesin / Shift</th>
                            <th class="py-2.5 px-3 text-center">Hasil QC</th>
                            <th class="py-2.5 px-3 text-right">Berat (Kg)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60 print:divide-gray-300 text-slate-300 print:text-black">
                        @forelse($delivery->details as $index => $detail)
                            @php $roll = $detail->roll; @endphp
                            <tr class="hover:bg-slate-800/20 print:hover:bg-transparent">
                                <td class="py-2.5 px-3 text-center font-mono text-slate-500 print:text-black">
                                    {{ $index + 1 }}
                                </td>
                                <td class="py-2.5 px-3 font-mono font-bold text-white print:text-black">
                                    {{ $roll?->roll_number ?? 'ROLL-' . $detail->roll_id }}
                                </td>
                                <td class="py-2.5 px-3">
                                    <div class="text-slate-200 print:text-black font-medium">
                                        {{ $roll?->orderItem?->grammage?->value_gram ? $roll->orderItem->grammage->value_gram . ' gr' : '-' }}
                                    </div>
                                    <div class="text-[10px] text-slate-400 print:text-gray-700 font-mono">
                                        {{ $roll?->orderItem?->yarn?->yarn_name ?? '-' }}
                                    </div>
                                </td>
                                <td class="py-2.5 px-3 font-mono text-slate-400 print:text-black">
                                    {{ $roll?->machine?->machine_code ?? '-' }} / {{ $roll?->shift?->shift_name ?? '-' }}
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-500/10 text-emerald-400 print:text-black border border-emerald-500/20 print:border-none">
                                        ✓ PASS
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold text-emerald-400 print:text-black">
                                    {{ number_format($detail->weight_kg, 2) }} kg
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-slate-500">
                                    Tidak ada roll terdaftar dalam surat jalan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="bg-slate-950/80 print:bg-gray-100 border-t-2 border-slate-800 print:border-black font-mono">
                            <td colspan="5" class="py-3 px-3 text-right font-bold text-slate-200 print:text-black uppercase text-xs">
                                TOTAL MUATAN ({{ $delivery->total_rolls }} Roll):
                            </td>
                            <td class="py-3 px-3 text-right font-bold text-emerald-400 print:text-black text-sm">
                                {{ number_format($delivery->total_weight_kg, 2) }} kg
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Official Signature Section (For Physical Delivery Acceptance) -->
        <div class="pt-8 grid grid-cols-3 gap-6 text-center text-xs font-mono border-t border-slate-800 print:border-black">
            <div class="space-y-16">
                <span class="text-slate-400 print:text-black block">Pengirim (Ekspedisi)</span>
                <div>
                    <div class="border-b border-slate-700 print:border-black w-3/4 mx-auto"></div>
                    <span class="text-[10px] text-slate-400 print:text-black mt-1 block">
                        {{ $delivery->driver_name ?? '( Sopir / Driver )' }}
                    </span>
                </div>
            </div>

            <div class="space-y-16">
                <span class="text-slate-400 print:text-black block">Petugas Logistik / Gudang</span>
                <div>
                    <div class="border-b border-slate-700 print:border-black w-3/4 mx-auto"></div>
                    <span class="text-[10px] text-slate-400 print:text-black mt-1 block">
                        {{ $delivery->creator?->name ?? '( Staff Logistik )' }}
                    </span>
                </div>
            </div>

            <div class="space-y-16">
                <span class="text-slate-400 print:text-black block">Penerima (Pelanggan)</span>
                <div>
                    <div class="border-b border-slate-700 print:border-black w-3/4 mx-auto"></div>
                    <span class="text-[10px] text-slate-400 print:text-black mt-1 block">
                        {{ $delivery->received_by_name ?? '( Tanda Tangan & Cap )' }}
                    </span>
                </div>
            </div>
        </div>

    </div>

    <!-- MODAL: KONFIRMASI TERKIRIM (DELIVERED) -->
    <div 
        x-show="showDeliverModal" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
        <div 
            @click.away="showDeliverModal = false" 
            class="bg-slate-900 border border-slate-800 rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl"
        >
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center">
                    <svg class="w-6 h-6 stroke-[2]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-white">Konfirmasi Pengiriman Diterima</h3>
                    <p class="text-xs text-slate-400">Tandai status pengiriman menjadi DELIVERED</p>
                </div>
            </div>

            <form action="{{ route('deliveries.update-status', $delivery) }}" method="POST" class="space-y-4">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="DELIVERED">

                <div class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-300 text-xs leading-relaxed">
                    <strong>PENTING:</strong> Setelah pengiriman dikonfirmasi, seluruh <strong>{{ $delivery->total_rolls }} roll kain</strong> di dalamnya terkunci dan tidak boleh dikirim lagi.
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-medium text-slate-300">
                        Nama Penerima di Lokasi Pelanggan <span class="text-rose-400">*</span>
                    </label>
                    <input 
                        type="text" 
                        name="received_by_name" 
                        value="{{ old('received_by_name', $delivery->customer?->customer_name) }}" 
                        placeholder="Contoh: Pak Herman (Gudang Customer)" 
                        required
                        class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-emerald-500 transition-colors"
                    >
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button 
                        type="button" 
                        @click="showDeliverModal = false" 
                        class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition-colors"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs uppercase tracking-wider transition-colors shadow-lg shadow-emerald-950/40"
                    >
                        Ya, Konfirmasi Terkirim
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: KONFIRMASI BATALKAN SURAT JALAN (CANCELLED) -->
    <div 
        x-show="showCancelModal" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
        <div 
            @click.away="showCancelModal = false" 
            class="bg-slate-900 border border-slate-800 rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl"
        >
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-rose-500/20 text-rose-400 flex items-center justify-center">
                    <svg class="w-6 h-6 stroke-[2]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-white">Batalkan Surat Jalan?</h3>
                    <p class="text-xs text-slate-400">Status akan menjadi CANCELLED</p>
                </div>
            </div>

            <form action="{{ route('deliveries.update-status', $delivery) }}" method="POST" class="space-y-4">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="CANCELLED">

                <p class="text-xs text-slate-300 leading-relaxed">
                    Apakah Anda yakin ingin membatalkan Surat Jalan <strong class="text-white font-mono">{{ $delivery->delivery_number }}</strong>?
                    Seluruh roll kain yang terdaftar akan dibebaskan dan dapat dimasukkan ke dalam surat jalan baru.
                </p>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button 
                        type="button" 
                        @click="showCancelModal = false" 
                        class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition-colors"
                    >
                        Tutup
                    </button>
                    <button 
                        type="submit" 
                        class="px-4 py-2 rounded-xl bg-rose-500 hover:bg-rose-400 text-slate-950 font-bold text-xs uppercase tracking-wider transition-colors shadow-lg shadow-rose-950/40"
                    >
                        Ya, Batalkan Surat Jalan
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
