@extends('layouts.app')

@section('title', 'Customer Management - SIMANIS')

@section('content')
<div x-data="{
    showFormModal: false,
    showViewModal: false,
    showConfirmStatusModal: false,
    isEdit: false,
    modalTitle: 'Tambah Customer Baru',
    formAction: '{{ route('master.customers.store') }}',
    formData: {
        id: '',
        customer_code: '',
        customer_name: '',
        address: '',
        phone: '',
        email: '',
        status: 'ACTIVE',
        notes: ''
    },
    viewData: {
        id: '',
        customer_code: '',
        customer_name: '',
        address: '',
        phone: '',
        email: '',
        status: '',
        notes: '',
        created_at: '',
        updated_at: '',
        orders_count: 0,
        tariffs_count: 0
    },
    targetCustomer: {
        id: '',
        name: '',
        code: '',
        currentStatus: '',
        newStatus: '',
        actionUrl: ''
    },
    openAddModal() {
        this.isEdit = false;
        this.modalTitle = 'Tambah Customer Baru';
        this.formAction = '{{ route('master.customers.store') }}';
        this.formData = {
            id: '',
            customer_code: 'CST-' + Math.floor(1000 + Math.random() * 9000),
            customer_name: '',
            address: '',
            phone: '',
            email: '',
            status: 'ACTIVE',
            notes: ''
        };
        this.showFormModal = true;
    },
    openEditModal(item) {
        this.isEdit = true;
        this.modalTitle = 'Edit Data Customer';
        this.formAction = '/master/customers/' + item.id;
        this.formData = {
            id: item.id,
            customer_code: item.customer_code,
            customer_name: item.customer_name,
            address: item.address || '',
            phone: item.phone || '',
            email: item.email || '',
            status: item.status,
            notes: item.notes || ''
        };
        this.showFormModal = true;
    },
    openViewModal(item, ordersCount = 0, tariffsCount = 0) {
        this.viewData = {
            id: item.id,
            customer_code: item.customer_code,
            customer_name: item.customer_name,
            address: item.address || '-',
            phone: item.phone || '-',
            email: item.email || '-',
            status: item.status,
            notes: item.notes || '-',
            created_at: item.created_at || '-',
            updated_at: item.updated_at || '-',
            orders_count: ordersCount,
            tariffs_count: tariffsCount
        };
        this.showViewModal = true;
    },
    openConfirmStatusModal(item) {
        this.targetCustomer = {
            id: item.id,
            name: item.customer_name,
            code: item.customer_code,
            currentStatus: item.status,
            newStatus: item.status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE',
            actionUrl: '/master/customers/' + item.id + '/toggle-status'
        };
        this.showConfirmStatusModal = true;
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
                <span class="text-slate-300">Customer Management</span>
            </div>
            <h1 class="text-2xl font-extrabold text-white tracking-tight flex items-center gap-2.5">
                <span>Pusat Data Pelanggan Maklon</span>
                <span class="text-xs px-2.5 py-0.5 rounded-full bg-teal-500/10 border border-teal-500/30 text-teal-400 font-mono font-semibold">
                    PHASE 3A
                </span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">
                Pengelolaan profil mitra maklon rajut: identitas, kontak, alamat, hak akses order, dan status aktif.
            </p>
        </div>

        <button 
            type="button" 
            @click="openAddModal()"
            class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-gradient-to-r from-teal-500 to-teal-600 hover:from-teal-400 hover:to-teal-500 text-slate-950 font-bold text-xs uppercase tracking-wider font-mono shadow-lg shadow-teal-500/20 transition-all duration-200"
        >
            <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            + Tambah Customer
        </button>
    </div>

    <!-- Flash Notifications (Success, Error & Validation Alerts) -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs font-mono flex items-center justify-between shadow-sm animate-fade-in">
            <div class="flex items-center space-x-2.5">
                <div class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse shrink-0"></div>
                <span>{{ session('success') }}</span>
            </div>
            <button @click="$el.parentElement.remove()" class="text-emerald-400 hover:text-emerald-200 text-base">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs font-mono flex items-center justify-between shadow-sm">
            <div class="flex items-center space-x-2.5">
                <div class="w-2 h-2 rounded-full bg-rose-400 shrink-0"></div>
                <span>{{ session('error') }}</span>
            </div>
            <button @click="$el.parentElement.remove()" class="text-rose-400 hover:text-rose-200 text-base">&times;</button>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs font-mono shadow-sm space-y-1">
            <div class="font-bold flex items-center gap-2 text-rose-400">
                <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                </svg>
                <span>Terdapat kesalahan pengisian data customer:</span>
            </div>
            <ul class="list-disc list-inside pl-2 space-y-0.5 text-[11px] text-rose-300/90">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Control Center Cards (Statistics Bar) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- Total Customer -->
        <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-800/80 flex items-center justify-between shadow-md">
            <div>
                <span class="text-[11px] font-mono text-slate-400 block uppercase">Total Customer</span>
                <span class="text-2xl font-black font-mono text-white">{{ $stats['total'] }}</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-teal-500/10 border border-teal-500/20 text-teal-400 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
            </div>
        </div>

        <!-- Active Customer -->
        <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-800/80 flex items-center justify-between shadow-md">
            <div>
                <span class="text-[11px] font-mono text-slate-400 block uppercase">Customer Aktif</span>
                <span class="text-2xl font-black font-mono text-emerald-400">{{ $stats['active'] }}</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center">
                <span class="w-3 h-3 rounded-full bg-emerald-400 animate-pulse"></span>
            </div>
        </div>

        <!-- Inactive Customer -->
        <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-800/80 flex items-center justify-between shadow-md">
            <div>
                <span class="text-[11px] font-mono text-slate-400 block uppercase">Nonaktif (Deactivated)</span>
                <span class="text-2xl font-black font-mono text-slate-400">{{ $stats['inactive'] }}</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-slate-800/50 border border-slate-700 text-slate-400 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                </svg>
            </div>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-800 shadow-md">
        <form method="GET" action="{{ route('master.customers.index') }}" class="flex flex-col md:flex-row gap-3 items-stretch md:items-center">
            
            <!-- Search input -->
            <div class="relative flex-1">
                <input 
                    type="text" 
                    name="q" 
                    value="{{ request('q') }}"
                    placeholder="Cari kode customer, nama mitra, telepon, email, alamat..."
                    class="w-full pl-9 pr-8 py-2.5 rounded-xl bg-slate-900 border border-slate-800 text-xs font-mono text-white placeholder-slate-500 focus:outline-none focus:border-teal-400 transition"
                />
                <svg class="w-4 h-4 absolute left-3 top-3 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                @if(request('q'))
                    <a href="{{ route('master.customers.index', ['status' => request('status')]) }}" class="absolute right-2.5 top-2.5 text-slate-400 hover:text-white text-xs">&times;</a>
                @endif
            </div>

            <!-- Status filter dropdown -->
            <div class="w-full md:w-48">
                <select 
                    name="status" 
                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-800 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                    onchange="this.form.submit()"
                >
                    <option value="">Semua Status</option>
                    <option value="ACTIVE" {{ request('status') === 'ACTIVE' ? 'selected' : '' }}>ACTIVE (Aktif)</option>
                    <option value="INACTIVE" {{ request('status') === 'INACTIVE' ? 'selected' : '' }}>INACTIVE (Nonaktif)</option>
                </select>
            </div>

            <!-- Submit button -->
            <button 
                type="submit" 
                class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-mono text-slate-200 font-semibold border border-slate-700 transition"
            >
                Cari & Filter
            </button>

            <!-- Reset Filter -->
            @if(request()->hasAny(['q', 'status']))
                <a 
                    href="{{ route('master.customers.index') }}" 
                    class="px-4 py-2.5 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-xs font-mono text-rose-400 border border-rose-500/30 flex items-center justify-center transition"
                >
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- Data Table (Customer List) -->
    <div class="rounded-2xl bg-[#0B1325] border border-slate-800 shadow-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs font-mono">
                <thead class="bg-slate-900/90 text-slate-400 border-b border-slate-800 uppercase text-[11px] tracking-wider">
                    <tr>
                        <th class="py-3.5 px-4 font-semibold">Kode Customer</th>
                        <th class="py-3.5 px-4 font-semibold">Nama Customer</th>
                        <th class="py-3.5 px-4 font-semibold">Kontak</th>
                        <th class="py-3.5 px-4 font-semibold">Alamat</th>
                        <th class="py-3.5 px-4 font-semibold text-center">Status</th>
                        <th class="py-3.5 px-4 font-semibold text-right">Aksi Manajemen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($customers as $c)
                        @php
                            $ordersCount = \Illuminate\Support\Facades\DB::table('orders')->where('customer_id', $c->id)->count();
                            $tariffsCount = $c->tariffs()->count();
                            $hasTx = ($ordersCount > 0 || $tariffsCount > 0);
                        @endphp
                        <tr class="hover:bg-slate-800/40 transition-colors group">
                            
                            <!-- Customer Code -->
                            <td class="py-3.5 px-4 font-bold">
                                <span class="px-2.5 py-1 rounded-lg bg-teal-500/10 border border-teal-500/30 text-teal-300">
                                    {{ $c->customer_code }}
                                </span>
                            </td>

                            <!-- Customer Name & Notes -->
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-white group-hover:text-teal-300 transition-colors">
                                    {{ $c->customer_name }}
                                </div>
                                @if($c->notes)
                                    <div class="text-[10px] text-slate-400 italic truncate max-w-xs mt-0.5">
                                        {{ $c->notes }}
                                    </div>
                                @endif
                            </td>

                            <!-- Contact (Phone & Email) -->
                            <td class="py-3.5 px-4 text-slate-300">
                                <div class="flex items-center space-x-1.5">
                                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                    </svg>
                                    <span>{{ $c->phone ?: '-' }}</span>
                                </div>
                                @if($c->email)
                                    <div class="text-[10px] text-slate-400 mt-0.5">{{ $c->email }}</div>
                                @endif
                            </td>

                            <!-- Address -->
                            <td class="py-3.5 px-4 text-slate-400 max-w-xs truncate">
                                {{ $c->address ?: '-' }}
                            </td>

                            <!-- Status Badge -->
                            <td class="py-3.5 px-4 text-center">
                                @if($c->status === 'ACTIVE')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-950/60 text-emerald-300 border border-emerald-500/30">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 mr-1.5 animate-pulse"></span>
                                        ACTIVE
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-900 text-slate-400 border border-slate-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-500 mr-1.5"></span>
                                        INACTIVE
                                    </span>
                                @endif
                            </td>

                            <!-- Actions -->
                            <td class="py-3.5 px-4 text-right space-x-1.5 whitespace-nowrap">
                                
                                <!-- 1. View Button -->
                                <button 
                                    type="button"
                                    @click="openViewModal({{ json_encode($c) }}, {{ $ordersCount }}, {{ $tariffsCount }})"
                                    class="px-2.5 py-1 rounded-lg bg-blue-500/10 hover:bg-blue-500/20 text-blue-400 border border-blue-500/30 text-[11px] font-semibold transition"
                                    title="Lihat Detail Profil Customer"
                                >
                                    Lihat
                                </button>

                                <!-- 2. Edit Button -->
                                <button 
                                    type="button"
                                    @click="openEditModal({{ json_encode($c) }})"
                                    class="px-2.5 py-1 rounded-lg bg-teal-500/10 hover:bg-teal-500/20 text-teal-400 border border-teal-500/30 text-[11px] font-semibold transition"
                                    title="Edit Data Customer"
                                >
                                    Edit
                                </button>

                                <!-- 3. Activate / Deactivate Button (Soft Deactivation) -->
                                <button 
                                    type="button"
                                    @click="openConfirmStatusModal({{ json_encode($c) }})"
                                    class="px-2.5 py-1 rounded-lg {{ $c->status === 'ACTIVE' ? 'bg-amber-500/10 hover:bg-amber-500/20 text-amber-400 border border-amber-500/30' : 'bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' }} text-[11px] font-semibold transition"
                                    title="{{ $c->status === 'ACTIVE' ? 'Nonaktifkan Customer' : 'Aktifkan Kembali' }}"
                                >
                                    {{ $c->status === 'ACTIVE' ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>

                                <!-- 4. Safe Delete Button (Forbidden if transactions exist) -->
                                @if(! $hasTx)
                                    <form 
                                        action="{{ route('master.customers.destroy', $c) }}" 
                                        method="POST" 
                                        class="inline-block"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus data customer {{ $c->customer_name }} secara permanen?')"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button 
                                            type="submit"
                                            class="px-2.5 py-1 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/30 text-[11px] font-semibold transition"
                                            title="Hapus Customer"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                @else
                                    <span 
                                        class="px-2.5 py-1 rounded-lg bg-slate-900 text-slate-400 border border-slate-800 text-[11px] font-normal cursor-not-allowed" 
                                        title="Customer memiliki data transaksi/order sehingga tidak boleh dihapus. Silakan gunakan fitur Nonaktifkan."
                                    >
                                        Terkunci
                                    </span>
                                @endif

                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-10 text-center text-slate-400">
                                <div class="flex flex-col items-center justify-center space-y-3">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-900 border border-slate-800 flex items-center justify-center text-slate-400">
                                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                        </svg>
                                    </div>
                                    <div class="space-y-1">
                                        <div class="text-white font-bold text-sm">Tidak ada data customer yang cocok</div>
                                        <div class="text-xs text-slate-400">
                                            {{ request('q') || request('status') ? 'Coba ubah kata kunci pencarian atau reset filter Anda.' : 'Belum ada data customer terdaftar di sistem.' }}
                                        </div>
                                    </div>
                                    <button 
                                        type="button" 
                                        @click="openAddModal()" 
                                        class="mt-2 px-4 py-2 rounded-xl bg-teal-500/10 hover:bg-teal-500/20 text-teal-400 border border-teal-500/30 text-xs font-semibold"
                                    >
                                        + Tambah Customer Sekarang
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($customers->hasPages())
            <div class="p-4 border-t border-slate-800 bg-slate-900/40">
                {{ $customers->links() }}
            </div>
        @endif
    </div>

    <!-- 1. MODAL FORM: CREATE / EDIT CUSTOMER -->
    <div 
        x-show="showFormModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4"
    >
        <div 
            @click.away="showFormModal = false"
            class="w-full max-w-lg rounded-2xl bg-[#0B1325] border border-slate-800 shadow-2xl p-6 relative animate-scale-up"
        >
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-800">
                <h3 class="text-base font-bold font-mono text-white flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded bg-teal-400"></span>
                    <span x-text="modalTitle"></span>
                </h3>
                <button @click="showFormModal = false" class="text-slate-400 hover:text-white text-lg leading-none">&times;</button>
            </div>

            <form :action="formAction" method="POST" class="space-y-4">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Customer Code -->
                    <div>
                        <label class="block text-xs font-mono text-slate-300 mb-1">Kode Customer *</label>
                        <input 
                            type="text" 
                            name="customer_code" 
                            x-model="formData.customer_code"
                            required
                            maxlength="30"
                            placeholder="CST-1001"
                            class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400 uppercase font-bold"
                        />
                        <span class="text-[10px] text-slate-400 mt-1 block">Wajib unik, max 30 karakter</span>
                    </div>

                    <!-- Status -->
                    <div>
                        <label class="block text-xs font-mono text-slate-300 mb-1">Status Operasional *</label>
                        <select 
                            name="status" 
                            x-model="formData.status"
                            required
                            class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                        >
                            <option value="ACTIVE">ACTIVE (Aktif)</option>
                            <option value="INACTIVE">INACTIVE (Nonaktif)</option>
                        </select>
                        <span class="text-[10px] text-slate-400 mt-1 block">Status penerimaan order</span>
                    </div>
                </div>

                <!-- Customer Name -->
                <div>
                    <label class="block text-xs font-mono text-slate-300 mb-1">Nama Customer / Perusahaan *</label>
                    <input 
                        type="text" 
                        name="customer_name" 
                        x-model="formData.customer_name"
                        required
                        maxlength="150"
                        placeholder="PT / CV / Mitra Maklon Rajut..."
                        class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                    />
                </div>

                <!-- Phone & Email -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-mono text-slate-300 mb-1">No. Telepon / WhatsApp</label>
                        <input 
                            type="text" 
                            name="phone" 
                            x-model="formData.phone"
                            maxlength="30"
                            placeholder="08123456789"
                            class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-mono text-slate-300 mb-1">Alamat Email</label>
                        <input 
                            type="email" 
                            name="email" 
                            x-model="formData.email"
                            maxlength="150"
                            placeholder="kontak@mitra.com"
                            class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                        />
                    </div>
                </div>

                <!-- Address -->
                <div>
                    <label class="block text-xs font-mono text-slate-300 mb-1">Alamat Kantor / Pengiriman</label>
                    <textarea 
                        name="address" 
                        x-model="formData.address"
                        rows="2"
                        placeholder="Alamat penyerahan kain / pabrik mitra..."
                        class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                    ></textarea>
                </div>

                <!-- Notes -->
                <div>
                    <label class="block text-xs font-mono text-slate-300 mb-1">Catatan Tambahan</label>
                    <input 
                        type="text" 
                        name="notes" 
                        x-model="formData.notes"
                        placeholder="Syarat pembayaran, PIC operasional, preferensi rajut..."
                        class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                    />
                </div>

                <!-- Submit Buttons -->
                <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-800">
                    <button 
                        type="button" 
                        @click="showFormModal = false"
                        class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-mono text-slate-300 font-semibold"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit"
                        class="px-5 py-2 rounded-xl bg-teal-500 hover:bg-teal-400 text-slate-950 text-xs font-mono font-bold uppercase tracking-wider shadow-lg shadow-teal-500/20"
                    >
                        Simpan Customer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 2. MODAL VIEW: DETAIL CUSTOMER -->
    <div 
        x-show="showViewModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4"
    >
        <div 
            @click.away="showViewModal = false"
            class="w-full max-w-lg rounded-2xl bg-[#0B1325] border border-slate-800 shadow-2xl p-6 relative"
        >
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-800">
                <div class="flex items-center space-x-2.5">
                    <span class="w-2.5 h-2.5 rounded bg-blue-400"></span>
                    <h3 class="text-base font-bold font-mono text-white">Profil Lengkap Customer</h3>
                </div>
                <button @click="showViewModal = false" class="text-slate-400 hover:text-white text-lg leading-none">&times;</button>
            </div>

            <div class="space-y-4 text-xs font-mono">
                
                <!-- Identification Box -->
                <div class="p-3.5 rounded-xl bg-slate-900/70 border border-slate-800 flex items-center justify-between">
                    <div>
                        <span class="text-[10px] text-slate-400 block uppercase">Kode & Status</span>
                        <div class="text-sm font-extrabold text-teal-300 mt-0.5" x-text="viewData.customer_code"></div>
                    </div>
                    <div>
                        <template x-if="viewData.status === 'ACTIVE'">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-950/60 text-emerald-300 border border-emerald-500/30">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 mr-1.5 animate-pulse"></span>
                                ACTIVE
                            </span>
                        </template>
                        <template x-if="viewData.status === 'INACTIVE'">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-900 text-slate-400 border border-slate-700">
                                INACTIVE
                            </span>
                        </template>
                    </div>
                </div>

                <!-- Customer Name -->
                <div>
                    <span class="text-[10px] text-slate-400 uppercase block">Nama Customer / Perusahaan:</span>
                    <div class="text-sm font-bold text-white mt-0.5" x-text="viewData.customer_name"></div>
                </div>

                <!-- Contact Grid -->
                <div class="grid grid-cols-2 gap-3 p-3 rounded-xl bg-slate-900/40 border border-slate-800">
                    <div>
                        <span class="text-[10px] text-slate-400 uppercase block">Telepon / WhatsApp:</span>
                        <div class="text-slate-200 mt-0.5" x-text="viewData.phone"></div>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 uppercase block">Email:</span>
                        <div class="text-slate-200 mt-0.5 truncate" x-text="viewData.email"></div>
                    </div>
                </div>

                <!-- Address -->
                <div>
                    <span class="text-[10px] text-slate-400 uppercase block">Alamat Kantor / Pengiriman:</span>
                    <div class="text-slate-300 mt-0.5 p-2.5 rounded-xl bg-slate-900/40 border border-slate-800 leading-relaxed" x-text="viewData.address"></div>
                </div>

                <!-- Notes -->
                <div>
                    <span class="text-[10px] text-slate-400 uppercase block">Catatan Khusus:</span>
                    <div class="text-slate-400 mt-0.5 italic" x-text="viewData.notes"></div>
                </div>

                <!-- Transaction Statistics Indicators -->
                <div class="p-3.5 rounded-xl bg-slate-900 border border-slate-800 space-y-2">
                    <span class="text-[10px] text-slate-400 uppercase font-bold block">Riwayat Transaksi Maklon:</span>
                    <div class="flex items-center justify-between text-slate-300">
                        <span>Total Pesanan (Orders):</span>
                        <span class="font-bold text-teal-400" x-text="viewData.orders_count + ' Pesanan'"></span>
                    </div>
                    <div class="flex items-center justify-between text-slate-300">
                        <span>Struktur Tarif Terdaftar:</span>
                        <span class="font-bold text-indigo-400" x-text="viewData.tariffs_count + ' Tarif'"></span>
                    </div>
                </div>

                <!-- Action Button -->
                <div class="pt-3 border-t border-slate-800 flex justify-end">
                    <button 
                        type="button" 
                        @click="showViewModal = false"
                        class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-mono text-slate-300 font-semibold"
                    >
                        Tutup
                    </button>
                </div>

            </div>
        </div>
    </div>

    <!-- 3. MODAL CONFIRMATION: DEACTIVATE / ACTIVATE -->
    <div 
        x-show="showConfirmStatusModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4"
    >
        <div 
            @click.away="showConfirmStatusModal = false"
            class="w-full max-w-md rounded-2xl bg-[#0B1325] border border-slate-800 shadow-2xl p-6 relative"
        >
            <div class="text-center space-y-3">
                <div 
                    class="w-12 h-12 rounded-2xl mx-auto flex items-center justify-center"
                    :class="targetCustomer.currentStatus === 'ACTIVE' ? 'bg-amber-500/10 text-amber-400 border border-amber-500/30' : 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30'"
                >
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>

                <h3 class="text-base font-bold font-mono text-white">
                    Konfirmasi Ubah Status Customer
                </h3>

                <p class="text-xs text-slate-400 font-mono">
                    Apakah Anda yakin ingin mengubah status customer 
                    <span class="text-white font-bold" x-text="targetCustomer.name"></span> 
                    (<span class="text-teal-400" x-text="targetCustomer.code"></span>) menjadi:
                </p>

                <div class="py-2">
                    <span 
                        class="px-3 py-1 rounded-full text-xs font-mono font-bold uppercase tracking-wider"
                        :class="targetCustomer.newStatus === 'ACTIVE' ? 'bg-emerald-950 text-emerald-300 border border-emerald-500/40' : 'bg-rose-950 text-rose-300 border border-rose-500/40'"
                        x-text="targetCustomer.newStatus"
                    ></span>
                </div>

                <p class="text-[11px] text-slate-400 font-mono">
                    Customer yang dinonaktifkan tidak akan dapat dipilih pada pembuatan order baru, namun riwayat transaksi sebelumnya tetap aman dan utuh.
                </p>

                <form :action="targetCustomer.actionUrl" method="POST" class="pt-3 border-t border-slate-800 flex items-center justify-end space-x-3">
                    @csrf
                    @method('PATCH')
                    
                    <button 
                        type="button" 
                        @click="showConfirmStatusModal = false"
                        class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-mono text-slate-300 font-semibold"
                    >
                        Batal
                    </button>
                    
                    <button 
                        type="submit"
                        class="px-5 py-2 rounded-xl text-xs font-mono font-bold uppercase tracking-wider shadow-md"
                        :class="targetCustomer.newStatus === 'ACTIVE' ? 'bg-emerald-500 hover:bg-emerald-400 text-slate-950' : 'bg-amber-500 hover:bg-amber-400 text-slate-950'"
                    >
                        Ya, Ubah Status
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection
