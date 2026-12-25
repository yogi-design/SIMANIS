@extends('layouts.app')

@section('title', 'Master Data Tarif Maklon - SIMANIS')

@section('content')
<div x-data="{
    showModal: false,
    isEdit: false,
    modalTitle: 'Tetapkan Tarif Maklon Baru',
    formAction: '{{ route('master.tariffs.store') }}',
    formMethod: 'POST',
    formData: {
        id: '',
        customer_id: '',
        grammage_id: '',
        tariff_per_kg: '',
        effective_date: '{{ date('Y-m-d') }}',
        end_date: '',
        status: 'ACTIVE',
        notes: ''
    },
    openAddModal() {
        this.isEdit = false;
        this.modalTitle = 'Tetapkan Tarif Maklon Baru';
        this.formAction = '{{ route('master.tariffs.store') }}';
        this.formMethod = 'POST';
        this.formData = {
            id: '',
            customer_id: '', // Kosong = Tarif Standar Default (Semua Customer)
            grammage_id: '{{ $grammages->first()->id ?? '' }}',
            tariff_per_kg: '2500',
            effective_date: '{{ date('Y-m-d') }}',
            end_date: '',
            status: 'ACTIVE',
            notes: ''
        };
        this.showModal = true;
    },
    openEditModal(item) {
        this.isEdit = true;
        this.modalTitle = 'Edit Data Tarif Maklon';
        this.formAction = '/master/tariffs/' + item.id;
        this.formMethod = 'PUT';
        this.formData = {
            id: item.id,
            customer_id: item.customer_id ? item.customer_id : '',
            grammage_id: item.grammage_id,
            tariff_per_kg: item.tariff_per_kg,
            effective_date: item.effective_date ? item.effective_date.substring(0, 10) : '',
            end_date: item.end_date ? item.end_date.substring(0, 10) : '',
            status: item.status,
            notes: item.notes || ''
        };
        this.showModal = true;
    }
}" class="space-y-6">

    <!-- Header & Breadcrumbs -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-800">
        <div>
            <div class="flex items-center space-x-2 text-xs font-mono text-teal-400 mb-1">
                <span>SIMANIS</span>
                <span>/</span>
                <span>MASTER DATA</span>
                <span>/</span>
                <span class="text-slate-300">Tariff</span>
            </div>
            <h1 class="text-2xl font-extrabold text-white tracking-tight flex items-center gap-2.5">
                <span>Data Tarif Ongkos Rajut (Per Kg)</span>
                <span class="text-xs px-2.5 py-0.5 rounded-full bg-teal-500/10 border border-teal-500/30 text-teal-400 font-mono font-semibold">
                    {{ $stats['total'] }} Tarif
                </span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">Struktur harga jasa maklon per customer dan per spesifikasi gramasi kain rajut.</p>
        </div>

        <button 
            type="button" 
            @click="openAddModal()"
            class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-gradient-to-r from-teal-500 to-teal-600 hover:from-teal-400 hover:to-teal-500 text-slate-950 font-bold text-xs uppercase tracking-wider font-mono shadow-lg shadow-teal-500/20 transition-all duration-200"
        >
            <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            Tetapkan Tarif Baru
        </button>
    </div>

    <!-- Flash Notifications -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs font-mono flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
            <button @click="$el.parentElement.remove()" class="text-emerald-400 hover:text-emerald-200">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs font-mono flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                </svg>
                <span>{{ session('error') }}</span>
            </div>
            <button @click="$el.parentElement.remove()" class="text-rose-400 hover:text-rose-200">&times;</button>
        </div>
    @endif

    <!-- Control & Filter Bar -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
        <!-- Quick Stats -->
        <div class="lg:col-span-5 p-3 rounded-xl bg-[#0B1325] border border-slate-800 flex flex-wrap items-center justify-between gap-2">
            <span class="text-xs font-mono text-slate-400">DISTRIBUSI TARIF:</span>
            <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-mono">
                <span class="px-2 py-0.5 rounded bg-amber-500/10 text-amber-300 font-semibold border border-amber-500/30" title="Tarif default berlaku untuk semua customer jika belum ada tarif khusus">⭐ {{ $stats['default'] }} Default</span>
                <span class="px-2 py-0.5 rounded bg-cyan-500/10 text-cyan-300 font-semibold border border-cyan-500/30" title="Tarif spesial terikat ke customer tertentu">💎 {{ $stats['special'] }} Khusus</span>
                <span class="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 font-semibold border border-emerald-500/30">{{ $stats['active'] }} Active</span>
                <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-400 border border-slate-700">{{ $stats['inactive'] }} Inactive</span>
            </div>
        </div>

        <!-- Filter Form -->
        <form method="GET" action="{{ route('master.tariffs.index') }}" class="lg:col-span-7 flex flex-col sm:flex-row gap-2.5">
            <select 
                name="customer_id" 
                class="flex-1 px-3 py-2 rounded-xl bg-[#0B1325] border border-slate-800 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                onchange="this.form.submit()"
            >
                <option value="">Semua Tarif (Default & Khusus)</option>
                <option value="default" {{ request('customer_id') === 'default' ? 'selected' : '' }}>⭐ Hanya Tarif Standar Default (Semua Customer)</option>
                <option value="special" {{ request('customer_id') === 'special' ? 'selected' : '' }}>💎 Hanya Tarif Khusus Customer</option>
                <optgroup label="── Filter Per Customer ──">
                    @foreach($customers as $cust)
                        <option value="{{ $cust->id }}" {{ request('customer_id') == $cust->id ? 'selected' : '' }}>
                            {{ $cust->customer_name }} ({{ $cust->customer_code }})
                        </option>
                    @endforeach
                </optgroup>
            </select>

            <select 
                name="grammage_id" 
                class="px-3 py-2 rounded-xl bg-[#0B1325] border border-slate-800 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                onchange="this.form.submit()"
            >
                <option value="">Semua Gramasi</option>
                @foreach($grammages as $gram)
                    <option value="{{ $gram->id }}" {{ request('grammage_id') == $gram->id ? 'selected' : '' }}>
                        {{ $gram->grammage_code }} ({{ number_format($gram->value_gram, 0) }} gr)
                    </option>
                @endforeach
            </select>

            <select 
                name="status" 
                class="px-3 py-2 rounded-xl bg-[#0B1325] border border-slate-800 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                onchange="this.form.submit()"
            >
                <option value="">Semua Status</option>
                <option value="ACTIVE" {{ request('status') === 'ACTIVE' ? 'selected' : '' }}>ACTIVE</option>
                <option value="INACTIVE" {{ request('status') === 'INACTIVE' ? 'selected' : '' }}>INACTIVE</option>
            </select>

            @if(request()->hasAny(['customer_id', 'grammage_id', 'status']))
                <a href="{{ route('master.tariffs.index') }}" class="px-3 py-2 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-xs font-mono text-rose-400 border border-rose-500/30 flex items-center justify-center">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- Data Table -->
    <div class="rounded-2xl bg-[#0B1325] border border-slate-800 shadow-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs font-mono">
                <thead class="bg-slate-900/80 text-slate-400 border-b border-slate-800 uppercase text-[11px] tracking-wider">
                    <tr>
                        <th class="py-3.5 px-4 font-semibold">Customer</th>
                        <th class="py-3.5 px-4 font-semibold">Spesifikasi Gramasi</th>
                        <th class="py-3.5 px-4 font-semibold text-right">Tarif / Kg</th>
                        <th class="py-3.5 px-4 font-semibold">Masa Berlaku</th>
                        <th class="py-3.5 px-4 font-semibold text-center">Status</th>
                        <th class="py-3.5 px-4 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($tariffs as $t)
                        <tr class="hover:bg-slate-800/30 transition-colors">
                            <td class="py-3 px-4">
                                @if($t->isDefault())
                                    <div class="flex items-center gap-1.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-300 border border-amber-500/30">
                                            ⭐ TARIF STANDAR DEFAULT
                                        </span>
                                    </div>
                                    <div class="text-[10px] text-slate-400 mt-0.5">Berlaku untuk semua customer</div>
                                @else
                                    <div class="flex items-center gap-1.5">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-semibold bg-cyan-500/10 text-cyan-400 border border-cyan-500/30">
                                            💎 KHUSUS
                                        </span>
                                        <span class="font-bold text-white">{{ $t->customer->customer_name ?? '-' }}</span>
                                    </div>
                                    <div class="text-[10px] text-teal-400">{{ $t->customer->customer_code ?? '' }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-200 border border-slate-700 font-bold">
                                    {{ $t->grammage->grammage_code ?? '-' }}
                                </span>
                                <span class="text-slate-400 ml-1">({{ number_format($t->grammage->value_gram ?? 0, 0) }} gr)</span>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <span class="text-base font-black text-emerald-400">
                                    Rp {{ number_format($t->tariff_per_kg, 2, ',', '.') }}
                                </span>
                                <span class="text-[10px] text-slate-400 block">per Kilogram</span>
                            </td>
                            <td class="py-3 px-4 text-slate-300">
                                <div>Mulai: {{ $t->effective_date ? \Carbon\Carbon::parse($t->effective_date)->format('d M Y') : '-' }}</div>
                                @if($t->end_date)
                                    <div class="text-[10px] text-slate-400">s/d {{ \Carbon\Carbon::parse($t->end_date)->format('d M Y') }}</div>
                                @else
                                    <div class="text-[10px] text-teal-400">Aktif Berkelanjutan</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($t->status === 'ACTIVE')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-950/60 text-emerald-300 border border-emerald-500/30">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 mr-1 animate-pulse"></span>
                                        ACTIVE
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-900 text-slate-400 border border-slate-700">
                                        INACTIVE
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right space-x-1.5">
                                <button 
                                    type="button"
                                    @click="openEditModal({{ json_encode($t) }})"
                                    class="px-2.5 py-1 rounded-lg bg-teal-500/10 hover:bg-teal-500/20 text-teal-400 border border-teal-500/30 text-[11px] font-semibold transition"
                                >
                                    Edit
                                </button>

                                <form 
                                    action="{{ route('master.tariffs.destroy', $t) }}" 
                                    method="POST" 
                                    class="inline-block"
                                    onsubmit="return confirm('Apakah Anda yakin ingin menghapus data tarif maklon ini?')"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button 
                                        type="submit"
                                        class="px-2.5 py-1 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/30 text-[11px] font-semibold transition"
                                    >
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-slate-400">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    <svg class="w-10 h-10 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span class="text-xs">Belum ada kesepakatan tarif maklon terdaftar.</span>
                                    <button 
                                        type="button" 
                                        @click="openAddModal()" 
                                        class="mt-2 text-xs text-teal-400 hover:underline font-semibold"
                                    >
                                        + Tetapkan Tarif Pertama
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tariffs->hasPages())
            <div class="p-4 border-t border-slate-800">
                {{ $tariffs->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Form (Tambah / Edit) -->
    <div 
        x-show="showModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4"
    >
        <div 
            @click.away="showModal = false"
            class="w-full max-w-lg rounded-2xl bg-[#0B1325] border border-slate-800 shadow-2xl p-6 relative"
        >
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-800">
                <h3 class="text-base font-bold font-mono text-white flex items-center gap-2">
                    <span class="w-2 h-2 rounded bg-teal-400"></span>
                    <span x-text="modalTitle"></span>
                </h3>
                <button @click="showModal = false" class="text-slate-400 hover:text-white">&times;</button>
            </div>

            <form :action="formAction" method="POST" class="space-y-4">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div>
                    <label class="block text-xs font-mono text-slate-300 mb-1">Tujuan Customer / Tipe Tarif</label>
                    <select 
                        name="customer_id" 
                        x-model="formData.customer_id"
                        class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                    >
                        <option value="">⭐ TARIF STANDAR DEFAULT (Berlaku untuk Semua Customer)</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}">💎 KHUSUS: {{ $c->customer_name }} ({{ $c->customer_code }})</option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-amber-400/90 mt-1" x-show="!formData.customer_id">
                        💡 <strong>Tarif Standar Default</strong>: Akan otomatis berlaku untuk semua customer jika belum dibuat tarif khusus.
                    </p>
                    <p class="text-[11px] text-cyan-400/90 mt-1" x-show="formData.customer_id">
                        ✨ <strong>Tarif Khusus Pelanggan</strong>: Memberikan harga spesial yang diprioritaskan khusus bagi customer ini.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-mono text-slate-300 mb-1">Gramasi Kain *</label>
                        <select 
                            name="grammage_id" 
                            x-model="formData.grammage_id"
                            required
                            class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                        >
                            <option value="">Pilih Gramasi</option>
                            @foreach($grammages as $g)
                                <option value="{{ $g->id }}">{{ $g->grammage_code }} ({{ number_format($g->value_gram, 0) }} gr)</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-mono text-slate-300 mb-1">Tarif Ongkos Rajut (Rp/Kg) *</label>
                        <input 
                            type="number" 
                            step="0.01" 
                            name="tariff_per_kg" 
                            x-model="formData.tariff_per_kg"
                            required
                            placeholder="Contoh: 2500"
                            class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                        />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-mono text-slate-300 mb-1">Mulai Berlaku *</label>
                        <input 
                            type="date" 
                            name="effective_date" 
                            x-model="formData.effective_date"
                            required
                            class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-mono text-slate-300 mb-1">Selesai Berlaku (Opsional)</label>
                        <input 
                            type="date" 
                            name="end_date" 
                            x-model="formData.end_date"
                            class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                        />
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-mono text-slate-300 mb-1">Status Tarif *</label>
                    <select 
                        name="status" 
                        x-model="formData.status"
                        required
                        class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                    >
                        <option value="ACTIVE">ACTIVE</option>
                        <option value="INACTIVE">INACTIVE</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-mono text-slate-300 mb-1">Catatan Tambahan</label>
                    <input 
                        type="text" 
                        name="notes" 
                        x-model="formData.notes"
                        placeholder="Keterangan kesepakatan PO / kontrak khusus..."
                        class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                    />
                </div>

                <div class="flex items-center justify-end space-x-3 pt-3 border-t border-slate-800">
                    <button 
                        type="button" 
                        @click="showModal = false"
                        class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-mono text-slate-300 font-semibold"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit"
                        class="px-5 py-2 rounded-xl bg-teal-500 hover:bg-teal-400 text-slate-950 text-xs font-mono font-bold uppercase tracking-wider"
                    >
                        Simpan Tarif
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
