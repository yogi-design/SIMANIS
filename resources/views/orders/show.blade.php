@extends('layouts.app')

@section('title', 'Detail Order ' . $order->order_number . ' - SIMANIS')

@section('content')
<div 
    x-data="{
        showStatusModal: false,
        showApproveModal: false,
        showConfirmModal: false,
        showDeleteModal: false,
        selectedStatus: '{{ $order->status }}'
    }" 
    class="space-y-6 max-w-7xl mx-auto"
>
    <!-- Top Bar & Breadcrumb -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('orders.index') }}" class="text-xs font-semibold text-slate-400 hover:text-teal-400 transition-colors flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Kembali ke Daftar Order
                </a>
                <span class="text-slate-600">•</span>
                <span class="text-xs font-mono text-slate-500">KONTRAK MAKLON</span>
            </div>

            <div class="flex flex-wrap items-center gap-3 mt-1.5">
                <h1 class="text-2xl sm:text-3xl font-bold font-mono text-white tracking-tight">
                    {{ $order->order_number }}
                </h1>
                
                @php $badge = $order->status_badge; @endphp
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold font-mono tracking-wider border {{ $badge['bg'] }}">
                    <span class="w-2 h-2 rounded-full {{ $badge['dot'] }}"></span>
                    {{ $badge['label'] }}
                </span>

                @if($order->approved_at)
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 text-[11px] font-mono">
                        <svg class="w-3.5 h-3.5 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                        Otorisasi Disetujui
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-500/10 text-amber-400 border border-amber-500/20 text-[11px] font-mono">
                        Menunggu Otorisasi
                    </span>
                @endif
            </div>
            <p class="text-xs text-slate-400 mt-1">
                Order didaftarkan pada {{ $order->created_at->format('d M Y, H:i') }} oleh <span class="text-slate-300 font-semibold">{{ $order->creator?->username ?? 'System' }}</span>
            </p>
        </div>

        <!-- Action Buttons Group -->
        <div class="flex flex-wrap items-center gap-2">
            <!-- Edit Draft Button (Only DRAFT) -->
            @if($order->canBeEdited())
                <a 
                    href="{{ route('orders.edit', $order) }}" 
                    class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-amber-300 border border-slate-700 hover:border-amber-500/40 text-xs font-semibold transition-all flex items-center gap-1.5"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    Edit Draft
                </a>

                <button 
                    type="button" 
                    @click="showConfirmModal = true"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold transition-all shadow-md shadow-blue-900/30 flex items-center gap-1.5"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Konfirmasi Order
                </button>
            @endif

            <!-- Approve Button (Supervisor, Owner, Admin) -->
            @if($order->canBeApproved())
                <button 
                    type="button" 
                    @click="showApproveModal = true"
                    class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition-all shadow-md shadow-emerald-950/40 flex items-center gap-1.5"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    Otorisasi & Approve
                </button>
            @endif

            <!-- Update Workflow Status Button -->
            <button 
                type="button" 
                @click="showStatusModal = true"
                class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-teal-300 border border-slate-700 hover:border-teal-500/40 text-xs font-semibold transition-all flex items-center gap-1.5"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                Perbarui Status
            </button>

            <!-- Delete Draft (Only DRAFT) -->
            @if($order->canBeDeleted())
                <button 
                    type="button" 
                    @click="showDeleteModal = true"
                    class="p-2 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 hover:text-rose-300 border border-rose-500/20 transition-all"
                    title="Hapus Draft Order"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </button>
            @endif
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

    <!-- Workflow Pipeline Stepper -->
    @php
        $stages = \App\Models\Order::WORKFLOW_STAGES;
        $currentIdx = $order->getWorkflowStageIndex();
        $isCancelled = ($order->status === \App\Models\Order::STATUS_CANCELLED);
    @endphp

    <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800/80 backdrop-blur-md shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <span class="text-xs font-bold font-mono uppercase tracking-wider text-slate-400">
                PIPELINE WORKFLOW ORDER MAKLON
            </span>
            <span class="text-[11px] font-mono text-slate-400">
                Tahap: <strong class="text-teal-300">{{ $order->status_badge['label'] }}</strong>
            </span>
        </div>

        @if($isCancelled)
            <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 flex items-center gap-3">
                <svg class="w-6 h-6 text-rose-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div>
                    <h4 class="text-sm font-bold text-rose-200">Order Berstatus Dibatalkan (CANCELLED)</h4>
                    <p class="text-xs text-rose-300/80 mt-0.5">Seluruh pemrosesan produksi dan pengiriman untuk order ini telah dihentikan.</p>
                </div>
            </div>
        @else
            <!-- Horizontal Responsive Stepper -->
            <div class="relative">
                <!-- Connecting Line -->
                <div class="hidden md:block absolute top-1/2 left-0 right-0 h-0.5 bg-slate-800 -translate-y-1/2 z-0"></div>

                <div class="grid grid-cols-2 md:grid-cols-7 gap-3 relative z-10">
                    @foreach($stages as $sIdx => $stageName)
                        @php
                            $isPassed = ($sIdx < $currentIdx);
                            $isCurrent = ($sIdx === $currentIdx);
                            $label = \App\Models\Order::STATUS_LABELS[$stageName] ?? $stageName;
                        @endphp
                        <div class="flex flex-col items-center text-center p-2 rounded-xl {{ $isCurrent ? 'bg-slate-800/60 border border-teal-500/30' : '' }}">
                            <!-- Node Circle -->
                            <div class="w-8 h-8 rounded-full flex items-center justify-center font-mono text-xs font-bold mb-2 transition-all {{
                                $isCurrent ? 'bg-teal-500 text-slate-950 ring-4 ring-teal-500/20 shadow-lg shadow-teal-500/40 animate-pulse' : (
                                $isPassed ? 'bg-emerald-500 text-slate-950' : 'bg-slate-800 text-slate-400 border border-slate-700'
                            ) }}">
                                @if($isPassed)
                                    <svg class="w-4 h-4 stroke-[3]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                @else
                                    {{ $sIdx + 1 }}
                                @endif
                            </div>

                            <span class="text-[11px] font-bold tracking-tight {{ $isCurrent ? 'text-teal-300' : ($isPassed ? 'text-slate-200' : 'text-slate-400') }}">
                                {{ $stageName }}
                            </span>
                            <span class="text-[10px] text-slate-400 font-mono mt-0.5">
                                {{ $label }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <!-- Production Progress Monitor Card -->
    <div class="p-6 rounded-2xl bg-slate-900/70 border border-slate-800/80 backdrop-blur-md space-y-4 shadow-xl">
        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-cyan-400"></span>
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-200">Realisasi & Progres Produksi Maklon</h2>
            </div>
            <div class="text-xs font-mono text-slate-400">
                Pencapaian: <span class="font-bold {{ $order->progress_percent >= 100 ? 'text-emerald-400' : 'text-teal-400' }} text-sm">{{ $order->progress_percent }}%</span>
            </div>
        </div>

        <!-- Big Progress Bar -->
        <div class="space-y-2">
            <div class="w-full bg-slate-950 rounded-full h-3 p-0.5 border border-slate-800 overflow-hidden">
                <div 
                    class="h-full rounded-full transition-all duration-500 {{ $order->progress_percent >= 100 ? 'bg-gradient-to-r from-teal-500 to-emerald-400' : 'bg-gradient-to-r from-teal-500 to-cyan-400' }}"
                    style="width: {{ $order->progress_percent }}%"
                ></div>
            </div>
            <div class="flex items-center justify-between text-[11px] font-mono text-slate-400">
                <span>0 kg (Start)</span>
                <span>Target: {{ number_format($order->total_target_kg, 2) }} kg</span>
            </div>
        </div>

        <!-- Metric Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2 font-mono">
            <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800/80">
                <div class="text-[10px] text-slate-400 uppercase">Total Target</div>
                <div class="text-lg font-bold text-white mt-0.5">
                    {{ number_format($order->total_target_kg, 2, ',', '.') }} <span class="text-xs text-slate-400 font-normal">kg</span>
                </div>
            </div>

            <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800/80">
                <div class="text-[10px] text-slate-400 uppercase">Aktual Produksi</div>
                <div class="text-lg font-bold text-cyan-400 mt-0.5">
                    {{ number_format($order->actual_production_kg, 2, ',', '.') }} <span class="text-xs text-slate-400 font-normal">kg</span>
                </div>
            </div>

            <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800/80">
                <div class="text-[10px] text-slate-400 uppercase">Sisa Target</div>
                <div class="text-lg font-bold text-amber-400 mt-0.5">
                    {{ number_format(max(0, $order->total_target_kg - $order->actual_production_kg), 2, ',', '.') }} <span class="text-xs text-slate-400 font-normal">kg</span>
                </div>
            </div>

            <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800/80">
                <div class="text-[10px] text-slate-400 uppercase">Estimasi Nilai Maklon</div>
                <div class="text-lg font-bold text-teal-300 mt-0.5">
                    Rp {{ number_format($order->total_estimated_amount, 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>

    <!-- 3-Column Overview Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Customer Info Card -->
        <div class="p-5 rounded-2xl bg-slate-900/70 border border-slate-800/80 backdrop-blur-md space-y-3 shadow-xl">
            <div class="flex items-center gap-2 pb-2 border-b border-slate-800">
                <svg class="w-4 h-4 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-300">Data Pelanggan (Customer)</h3>
            </div>
            
            <div class="space-y-2 text-xs">
                <div>
                    <div class="text-[10px] text-slate-400 font-mono uppercase">Nama Perusahaan / Customer</div>
                    <div class="font-bold text-white text-sm mt-0.5">{{ $order->customer?->customer_name }}</div>
                </div>

                <div class="grid grid-cols-2 gap-2 pt-1 font-mono">
                    <div>
                        <div class="text-[10px] text-slate-400 uppercase">Kode Customer</div>
                        <div class="text-teal-400 font-semibold mt-0.5">{{ $order->customer?->customer_code }}</div>
                    </div>
                    <div>
                        <div class="text-[10px] text-slate-400 uppercase">No. Telepon</div>
                        <div class="text-slate-300 mt-0.5">{{ $order->customer?->phone ?? '-' }}</div>
                    </div>
                </div>

                <div class="pt-1">
                    <div class="text-[10px] text-slate-400 font-mono uppercase">Alamat Pengiriman</div>
                    <div class="text-slate-300 mt-0.5 leading-relaxed">{{ $order->customer?->address ?? '-' }}</div>
                </div>
            </div>
        </div>

        <!-- Order Information Card -->
        <div class="p-5 rounded-2xl bg-slate-900/70 border border-slate-800/80 backdrop-blur-md space-y-3 shadow-xl">
            <div class="flex items-center gap-2 pb-2 border-b border-slate-800">
                <svg class="w-4 h-4 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-300">Jadwal & Spesifikasi Order</h3>
            </div>

            <div class="space-y-2 text-xs">
                <div class="grid grid-cols-2 gap-2 font-mono">
                    <div>
                        <div class="text-[10px] text-slate-400 uppercase">Tanggal Order</div>
                        <div class="text-white font-semibold mt-0.5">{{ $order->order_date?->format('d/m/Y') }}</div>
                    </div>
                    <div>
                        <div class="text-[10px] text-slate-400 uppercase">Target Deadline</div>
                        <div class="mt-0.5 {{ $order->deadline && $order->deadline->isPast() && $order->status !== 'COMPLETED' ? 'text-rose-400 font-bold' : 'text-slate-300 font-semibold' }}">
                            {{ $order->deadline ? $order->deadline->format('d/m/Y') : '-' }}
                        </div>
                    </div>
                </div>

                <div class="pt-1 font-mono">
                    <div class="text-[10px] text-slate-400 uppercase">Dibuat Oleh</div>
                    <div class="text-slate-200 mt-0.5">{{ $order->creator?->username ?? '-' }} ({{ $order->created_at->format('d/m/Y H:i') }})</div>
                </div>

                <div class="pt-1">
                    <div class="text-[10px] text-slate-400 font-mono uppercase">Catatan Order</div>
                    <div class="text-slate-300 mt-0.5 italic leading-relaxed">{{ $order->notes ?: 'Tidak ada catatan khusus.' }}</div>
                </div>
            </div>
        </div>

        <!-- Approval & Audit Stamp Card -->
        <div class="p-5 rounded-2xl bg-slate-900/70 border border-slate-800/80 backdrop-blur-md space-y-3 shadow-xl">
            <div class="flex items-center gap-2 pb-2 border-b border-slate-800">
                <svg class="w-4 h-4 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-300">Stempel Otorisasi (Approval)</h3>
            </div>

            <div class="space-y-3 text-xs">
                @if($order->approved_at)
                    <div class="p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 space-y-1.5">
                        <div class="flex items-center gap-2 font-bold font-mono text-sm text-emerald-400 uppercase tracking-wider">
                            <svg class="w-5 h-5 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            APPROVED & VALIDATED
                        </div>
                        <div class="text-[11px] font-mono text-emerald-300/90">
                            Disetujui oleh: <strong>{{ $order->approver?->username }}</strong>
                        </div>
                        <div class="text-[10px] font-mono text-emerald-400/80">
                            Waktu: {{ $order->approved_at->format('d M Y, H:i:s') }}
                        </div>
                    </div>
                @else
                    <div class="p-3.5 rounded-xl bg-slate-950/60 border border-slate-800 text-slate-400 space-y-2">
                        <div class="flex items-center gap-1.5 font-bold font-mono text-amber-400 text-xs">
                            <span class="w-2 h-2 rounded-full bg-amber-400 animate-ping"></span>
                            MENUNGGU PERSETUJUAN
                        </div>
                        <p class="text-[11px] text-slate-400 leading-relaxed">
                            Order belum disetujui secara resmi. Supervisor atau Manajer dapat memberikan persetujuan melalui tombol aksi otorisasi.
                        </p>
                        @if($order->canBeApproved())
                            <button 
                                type="button" 
                                @click="showApproveModal = true"
                                class="w-full py-1.5 px-3 rounded-lg bg-emerald-600/20 hover:bg-emerald-600/30 text-emerald-300 border border-emerald-500/30 text-xs font-bold transition-all text-center"
                            >
                                Berikan Persetujuan Sekarang
                            </button>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Order Items Detailed Table -->
    <div class="rounded-2xl bg-slate-900/60 border border-slate-800/80 backdrop-blur-md overflow-hidden shadow-xl shadow-slate-950/20 space-y-0">
        <div class="p-4 bg-slate-950/50 border-b border-slate-800 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-teal-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
                <h3 class="text-sm font-bold text-white uppercase tracking-wider">
                    Rincian Item Kain & Snapshot Tarif ({{ $order->items->count() }} Item)
                </h3>
            </div>
            <span class="text-xs font-mono text-slate-400">Snapshot tersimpan secara permanen pada database</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-800 bg-slate-950/70 text-[11px] font-mono uppercase tracking-wider text-slate-400">
                        <th class="py-3 px-4 text-center">#</th>
                        <th class="py-3 px-4">Gramasi Kain</th>
                        <th class="py-3 px-4">Benang (Yarn)</th>
                        <th class="py-3 px-4 text-right">Target (kg)</th>
                        <th class="py-3 px-4 text-right">Tarif / kg (Snapshot)</th>
                        <th class="py-3 px-4 text-right">Subtotal Estimasi</th>
                        <th class="py-3 px-4 text-right">Realisasi (kg)</th>
                        <th class="py-3 px-4 text-center">Status Item</th>
                        <th class="py-3 px-4">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50 text-xs">
                    @forelse($order->items as $item)
                        <tr class="hover:bg-slate-800/30 transition-colors font-mono">
                            <!-- Item Number -->
                            <td class="py-3 px-4 text-center font-bold text-slate-400">
                                {{ $item->item_number }}
                            </td>

                            <!-- Gramasi -->
                            <td class="py-3 px-4">
                                <div class="font-bold text-white">
                                    {{ $item->grammage?->value_gram }} gr
                                </div>
                                <div class="text-[10px] text-slate-400">
                                    {{ $item->grammage?->grammage_code }}
                                </div>
                            </td>

                            <!-- Benang -->
                            <td class="py-3 px-4 text-slate-300">
                                @if($item->yarn)
                                    <div>{{ $item->yarn->yarn_code }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $item->yarn->yarn_name }}</div>
                                @else
                                    <span class="text-slate-500 italic">Standar / Pasokan Bebas</span>
                                @endif
                            </td>

                            <!-- Target kg -->
                            <td class="py-3 px-4 text-right font-bold text-white">
                                {{ number_format($item->target_kg, 2, ',', '.') }} kg
                            </td>

                            <!-- Snapshot Tarif / kg -->
                            <td class="py-3 px-4 text-right">
                                <div class="text-teal-300 font-bold">
                                    Rp {{ number_format($item->tariff_per_kg, 0, ',', '.') }}
                                </div>
                                @if($item->tariff_id)
                                    @if($item->tariff && $item->tariff->isDefault())
                                        <span class="text-[9px] px-1.5 py-0.5 rounded bg-amber-500/10 text-amber-300 border border-amber-500/20 font-bold" title="Tarif Standar Default">
                                            ⭐ Default
                                        </span>
                                    @else
                                        <span class="text-[9px] px-1.5 py-0.5 rounded bg-cyan-500/10 text-cyan-300 border border-cyan-500/20 font-bold" title="Tarif Khusus Customer">
                                            💎 Khusus
                                        </span>
                                    @endif
                                @endif
                            </td>

                            <!-- Subtotal Estimasi -->
                            <td class="py-3 px-4 text-right font-bold text-slate-200">
                                Rp {{ number_format($item->estimated_amount, 0, ',', '.') }}
                            </td>

                            <!-- Realisasi -->
                            <td class="py-3 px-4 text-right">
                                <span class="font-bold {{ $item->actual_production_kg >= $item->target_kg ? 'text-emerald-400' : 'text-cyan-400' }}">
                                    {{ number_format($item->actual_production_kg, 2, ',', '.') }} kg
                                </span>
                                <div class="text-[10px] text-slate-400">
                                    ({{ $item->progress_percent }}%)
                                </div>
                            </td>

                            <!-- Status Item -->
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold tracking-wider {{
                                    $item->status === 'COMPLETED' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : (
                                    $item->status === 'IN_PRODUCTION' ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/20' : 'bg-slate-800 text-slate-300 border border-slate-700'
                                ) }}">
                                    {{ $item->status }}
                                </span>
                            </td>

                            <!-- Catatan -->
                            <td class="py-3 px-4 text-slate-400 font-sans text-[11px]">
                                {{ $item->notes ?: '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-8 text-center text-slate-500">
                                Belum ada item order terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <!-- Table Footer -->
                <tfoot class="border-t-2 border-slate-800 bg-slate-950/80 font-mono text-xs">
                    <tr>
                        <td colspan="3" class="py-3.5 px-4 font-bold text-slate-400 uppercase">
                            Total Keseluruhan Order
                        </td>
                        <td class="py-3.5 px-4 text-right font-bold text-white text-sm">
                            {{ number_format($order->total_target_kg, 2, ',', '.') }} kg
                        </td>
                        <td class="py-3.5 px-4"></td>
                        <td class="py-3.5 px-4 text-right font-bold text-teal-300 text-sm">
                            Rp {{ number_format($order->total_estimated_amount, 0, ',', '.') }}
                        </td>
                        <td class="py-3.5 px-4 text-right font-bold text-cyan-400 text-sm">
                            {{ number_format($order->actual_production_kg, 2, ',', '.') }} kg
                        </td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Pasokan Benang (Yarn Batches) Terkait Order -->
    <div class="rounded-2xl bg-slate-900/70 border border-slate-800/80 backdrop-blur-md overflow-hidden shadow-xl">
        <div class="p-5 border-b border-slate-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-200">Pasokan Benang (Yarn Batches) Order Ini</h2>
                    <p class="text-[11px] text-slate-400">Daftar batch benang customer yang dialokasikan atau diterima bersamaan dengan order ini.</p>
                </div>
            </div>
            <a 
                href="{{ route('material.batches.create', ['customer_id' => $order->customer_id, 'order_id' => $order->id]) }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 text-emerald-300 border border-emerald-500/30 text-xs font-semibold transition-all"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Terima Benang untuk Order Ini
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-800 bg-slate-950/40 text-[11px] font-mono uppercase tracking-wider text-slate-400">
                        <th class="py-3 px-4">Nomor Batch</th>
                        <th class="py-3 px-4">Jenis Benang</th>
                        <th class="py-3 px-4">Tgl Terima</th>
                        <th class="py-3 px-4 text-right">Diterima (kg)</th>
                        <th class="py-3 px-4 text-right">Sisa (kg)</th>
                        <th class="py-3 px-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-mono">
                    @forelse($order->yarnBatches as $yb)
                        <tr class="hover:bg-slate-800/30 transition-colors">
                            <td class="py-3 px-4 font-bold">
                                <a href="{{ route('material.batches.show', $yb) }}" class="text-teal-300 hover:underline">
                                    {{ $yb->batch_number }}
                                </a>
                            </td>
                            <td class="py-3 px-4 font-sans text-slate-200">
                                {{ $yb->yarn?->yarn_name ?? '-' }}
                            </td>
                            <td class="py-3 px-4 text-slate-300">
                                {{ $yb->received_date?->format('d/m/Y') ?? '-' }}
                            </td>
                            <td class="py-3 px-4 text-right font-bold text-white">
                                {{ number_format($yb->received_weight_kg, 2, ',', '.') }} kg
                            </td>
                            <td class="py-3 px-4 text-right font-bold text-emerald-400">
                                {{ number_format($yb->remaining_weight_kg, 2, ',', '.') }} kg
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-800 text-slate-300 border border-slate-700">
                                    {{ $yb->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-slate-500 font-sans">
                                Belum ada batch benang yang diterima untuk order ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal: Update Workflow Status -->
    <div 
        x-show="showStatusModal" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
        <div 
            @click.away="showStatusModal = false"
            class="w-full max-w-md p-6 rounded-2xl bg-slate-900 border border-slate-800 shadow-2xl space-y-4"
        >
            <div class="flex items-center gap-3">
                <div class="p-2.5 rounded-xl bg-teal-500/10 text-teal-400 border border-teal-500/20">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-white">Perbarui Status Workflow</h3>
                    <p class="text-xs text-slate-400 font-mono">{{ $order->order_number }}</p>
                </div>
            </div>

            <form action="{{ route('orders.update-status', $order) }}" method="POST" class="space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                        Pilih Status Tahapan Baru
                    </label>
                    <select 
                        name="status" 
                        x-model="selectedStatus"
                        class="w-full px-3.5 py-2.5 bg-slate-950 border border-slate-700 rounded-xl text-xs text-white focus:outline-none focus:border-teal-500 font-medium"
                    >
                        @foreach(\App\Models\Order::STATUS_LABELS as $statusCode => $statusLabel)
                            <option value="{{ $statusCode }}">
                                {{ $statusLabel }} ({{ $statusCode }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800 text-xs text-slate-400">
                    Perubahan status akan memicu pembaruan status item order dan histori progres rantai produksi maklon.
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button 
                        type="button" 
                        @click="showStatusModal = false"
                        class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition-colors"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        class="px-5 py-2 rounded-xl bg-teal-500 hover:bg-teal-400 text-slate-950 text-xs font-bold transition-all shadow-md shadow-teal-950/50"
                    >
                        Simpan Perubahan Status
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Approval Confirmation -->
    <div 
        x-show="showApproveModal" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
        <div 
            @click.away="showApproveModal = false"
            class="w-full max-w-md p-6 rounded-2xl bg-slate-900 border border-slate-800 shadow-2xl space-y-4"
        >
            <div class="flex items-center gap-3">
                <div class="p-2.5 rounded-xl bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-white">Otorisasi & Persetujuan Order</h3>
                    <p class="text-xs text-slate-400">Verifikasi otoritas manajerial</p>
                </div>
            </div>

            <p class="text-xs text-slate-300 leading-relaxed">
                Anda login sebagai <strong class="text-white">{{ auth()->user()->username }}</strong> ({{ auth()->user()->role?->role_name }}). Memberikan persetujuan akan menyematkan identitas akun Anda sebagai penyetujui resmi kontrak order <strong class="text-teal-400 font-mono">{{ $order->order_number }}</strong>.
            </p>

            <form action="{{ route('orders.approve', $order) }}" method="POST" class="flex items-center justify-end gap-2 pt-2">
                @csrf
                <button 
                    type="button" 
                    @click="showApproveModal = false"
                    class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition-colors"
                >
                    Batal
                </button>
                <button 
                    type="submit" 
                    class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition-all shadow-lg shadow-emerald-900/40"
                >
                    Setujui (Approve Order)
                </button>
            </form>
        </div>
    </div>

    <!-- Modal: Confirm Order -->
    <div 
        x-show="showConfirmModal" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
        <div 
            @click.away="showConfirmModal = false"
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
                    <p class="text-xs text-slate-400">Kunci status dari DRAFT menjadi CONFIRMED</p>
                </div>
            </div>

            <p class="text-xs text-slate-300 leading-relaxed">
                Apakah Anda yakin ingin mengonfirmasi order <strong class="text-teal-400 font-mono">{{ $order->order_number }}</strong>?
            </p>

            <form action="{{ route('orders.confirm', $order) }}" method="POST" class="flex items-center justify-end gap-2 pt-2">
                @csrf
                <button 
                    type="button" 
                    @click="showConfirmModal = false"
                    class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition-colors"
                >
                    Batal
                </button>
                <button 
                    type="submit" 
                    class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold transition-all shadow-lg shadow-blue-900/40"
                >
                    Ya, Konfirmasi Order
                </button>
            </form>
        </div>
    </div>

    <!-- Modal: Delete Order -->
    <div 
        x-show="showDeleteModal" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
    >
        <div 
            @click.away="showDeleteModal = false"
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
                Apakah Anda yakin ingin menghapus draft order <strong class="text-rose-400 font-mono">{{ $order->order_number }}</strong> secara permanen?
            </p>

            <form action="{{ route('orders.destroy', $order) }}" method="POST" class="flex items-center justify-end gap-2 pt-2">
                @csrf
                @method('DELETE')
                <button 
                    type="button" 
                    @click="showDeleteModal = false"
                    class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition-colors"
                >
                    Batal
                </button>
                <button 
                    type="submit" 
                    class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold transition-all shadow-lg shadow-rose-900/40"
                >
                    Hapus Permanen
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
