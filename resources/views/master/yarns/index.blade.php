@extends('layouts.app')

@section('title', 'Master Data Benang / Material - SIMANIS')

@section('content')
<div x-data="{
    showModal: false,
    isEdit: false,
    modalTitle: 'Tambah Benang Baru',
    formAction: '{{ route('master.yarns.store') }}',
    formMethod: 'POST',
    formData: {
        id: '',
        yarn_code: '',
        yarn_name: '',
        brand: '',
        yarn_type: '',
        unit: 'KG',
        status: 'ACTIVE',
        notes: ''
    },
    openAddModal() {
        this.isEdit = false;
        this.modalTitle = 'Tambah Benang Baru';
        this.formAction = '{{ route('master.yarns.store') }}';
        this.formMethod = 'POST';
        this.formData = {
            id: '',
            yarn_code: 'YRN-' + Math.floor(1000 + Math.random() * 9000),
            yarn_name: '',
            brand: '',
            yarn_type: 'Cotton Combed 30s',
            unit: 'KG',
            status: 'ACTIVE',
            notes: ''
        };
        this.showModal = true;
    },
    openEditModal(item) {
        this.isEdit = true;
        this.modalTitle = 'Edit Data Benang';
        this.formAction = '/master/yarns/' + item.id;
        this.formMethod = 'PUT';
        this.formData = {
            id: item.id,
            yarn_code: item.yarn_code,
            yarn_name: item.yarn_name,
            brand: item.brand || '',
            yarn_type: item.yarn_type || '',
            unit: item.unit || 'KG',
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
                <span class="text-slate-300">Yarn</span>
            </div>
            <h1 class="text-2xl font-extrabold text-white tracking-tight flex items-center gap-2.5">
                <span>Data Benang & Bahan Baku</span>
                <span class="text-xs px-2.5 py-0.5 rounded-full bg-teal-500/10 border border-teal-500/30 text-teal-400 font-mono font-semibold">
                    {{ $stats['total'] }} Tipe
                </span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">Master katalog benang rajut: Combed 30s, Carded 24s, Polyester, CVC, dan spesifikasi unit.</p>
        </div>

        <button 
            type="button" 
            @click="openAddModal()"
            class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-gradient-to-r from-teal-500 to-teal-600 hover:from-teal-400 hover:to-teal-500 text-slate-950 font-bold text-xs uppercase tracking-wider font-mono shadow-lg shadow-teal-500/20 transition-all duration-200"
        >
            <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            Tambah Benang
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
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-center">
        <!-- Quick Stats -->
        <div class="p-3.5 rounded-xl bg-[#0B1325] border border-slate-800 flex items-center justify-between">
            <span class="text-xs font-mono text-slate-400">STATUS BENANG:</span>
            <div class="space-x-2 text-xs font-mono">
                <span class="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 font-semibold border border-emerald-500/30">{{ $stats['active'] }} Active</span>
                <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-400 border border-slate-700">{{ $stats['inactive'] }} Inactive</span>
            </div>
        </div>

        <!-- Filter Form -->
        <form method="GET" action="{{ route('master.yarns.index') }}" class="md:col-span-3 flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <input 
                    type="text" 
                    name="q" 
                    value="{{ request('q') }}"
                    placeholder="Cari kode benang, nama, brand, jenis..."
                    class="w-full pl-9 pr-4 py-2.5 rounded-xl bg-[#0B1325] border border-slate-800 text-xs font-mono text-white placeholder-slate-500 focus:outline-none focus:border-teal-400 transition"
                />
                <svg class="w-4 h-4 absolute left-3 top-3 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>

            <select 
                name="status" 
                class="px-3.5 py-2.5 rounded-xl bg-[#0B1325] border border-slate-800 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                onchange="this.form.submit()"
            >
                <option value="">Semua Status</option>
                <option value="ACTIVE" {{ request('status') === 'ACTIVE' ? 'selected' : '' }}>ACTIVE</option>
                <option value="INACTIVE" {{ request('status') === 'INACTIVE' ? 'selected' : '' }}>INACTIVE</option>
            </select>

            <button type="submit" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-mono text-slate-300 font-semibold border border-slate-700 transition">
                Filter
            </button>

            @if(request()->hasAny(['q', 'status']))
                <a href="{{ route('master.yarns.index') }}" class="px-3 py-2.5 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-xs font-mono text-rose-400 border border-rose-500/30 flex items-center justify-center">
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
                        <th class="py-3.5 px-4 font-semibold">Kode Benang</th>
                        <th class="py-3.5 px-4 font-semibold">Nama Benang</th>
                        <th class="py-3.5 px-4 font-semibold">Merek / Pabrik</th>
                        <th class="py-3.5 px-4 font-semibold">Jenis Benang</th>
                        <th class="py-3.5 px-4 font-semibold">Satuan</th>
                        <th class="py-3.5 px-4 font-semibold text-center">Status</th>
                        <th class="py-3.5 px-4 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($yarns as $y)
                        <tr class="hover:bg-slate-800/30 transition-colors">
                            <td class="py-3 px-4">
                                <span class="px-2.5 py-1 rounded-lg bg-teal-500/10 border border-teal-500/30 text-teal-300 font-bold">
                                    {{ $y->yarn_code }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-bold text-white">
                                {{ $y->yarn_name }}
                            </td>
                            <td class="py-3 px-4 text-slate-300">
                                {{ $y->brand ?: '-' }}
                            </td>
                            <td class="py-3 px-4 text-slate-300">
                                {{ $y->yarn_type ?: '-' }}
                            </td>
                            <td class="py-3 px-4 text-slate-400">
                                <span class="px-2 py-0.5 rounded bg-slate-900 border border-slate-800">{{ $y->unit }}</span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($y->status === 'ACTIVE')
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
                                    @click="openEditModal({{ json_encode($y) }})"
                                    class="px-2.5 py-1 rounded-lg bg-teal-500/10 hover:bg-teal-500/20 text-teal-400 border border-teal-500/30 text-[11px] font-semibold transition"
                                >
                                    Edit
                                </button>

                                <form 
                                    action="{{ route('master.yarns.destroy', $y) }}" 
                                    method="POST" 
                                    class="inline-block"
                                    onsubmit="return confirm('Apakah Anda yakin ingin menghapus benang {{ $y->yarn_name }}?')"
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
                            <td colspan="7" class="p-8 text-center text-slate-400">
                                <div class="flex flex-col items-center justify-center space-y-2">
                                    <svg class="w-10 h-10 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 100-6 3 3 0 000 6z" />
                                    </svg>
                                    <span class="text-xs">Belum ada jenis benang terdaftar.</span>
                                    <button 
                                        type="button" 
                                        @click="openAddModal()" 
                                        class="mt-2 text-xs text-teal-400 hover:underline font-semibold"
                                    >
                                        + Tambah Benang Pertama
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($yarns->hasPages())
            <div class="p-4 border-t border-slate-800">
                {{ $yarns->links() }}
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

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-mono text-slate-300 mb-1">Kode Benang *</label>
                        <input 
                            type="text" 
                            name="yarn_code" 
                            x-model="formData.yarn_code"
                            required
                            placeholder="YRN-001..."
                            class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400 uppercase"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-mono text-slate-300 mb-1">Status *</label>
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
                </div>

                <div>
                    <label class="block text-xs font-mono text-slate-300 mb-1">Nama Benang *</label>
                    <input 
                        type="text" 
                        name="yarn_name" 
                        x-model="formData.yarn_name"
                        required
                        placeholder="Cotton Combed 30s Super..."
                        class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                    />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-mono text-slate-300 mb-1">Merek / Pabrik</label>
                        <input 
                            type="text" 
                            name="brand" 
                            x-model="formData.brand"
                            placeholder="Spinning Co, dll"
                            class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-mono text-slate-300 mb-1">Jenis Serat</label>
                        <input 
                            type="text" 
                            name="yarn_type" 
                            x-model="formData.yarn_type"
                            placeholder="Combed, Carded, TC..."
                            class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-mono text-slate-300 mb-1">Satuan *</label>
                        <input 
                            type="text" 
                            name="unit" 
                            x-model="formData.unit"
                            required
                            placeholder="KG / BALE"
                            class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400 uppercase"
                        />
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-mono text-slate-300 mb-1">Catatan Tambahan</label>
                    <input 
                        type="text" 
                        name="notes" 
                        x-model="formData.notes"
                        placeholder="Lot standar, pemasok rekanan..."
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
                        Simpan Benang
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
