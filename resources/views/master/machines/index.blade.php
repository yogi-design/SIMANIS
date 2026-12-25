@extends('layouts.app')

@section('title', 'Machine Management - SIMANIS')

@section('content')
<div x-data="{
    showFormModal: false,
    showViewModal: false,
    showConfirmStatusModal: false,
    isEdit: false,
    modalTitle: 'Tambah Mesin Rajut Baru',
    formAction: '{{ route('master.machines.store') }}',
    formData: {
        id: '',
        machine_code: '',
        machine_name: '',
        brand: '',
        capacity_kg_day: '200',
        status: 'ACTIVE',
        location: 'Lantai 1',
        notes: ''
    },
    viewData: {
        id: '',
        machine_code: '',
        machine_name: '',
        brand: '',
        capacity_kg_day: 0,
        status: '',
        location: '',
        notes: '',
        created_at: '',
        updated_at: '',
        production_rolls_count: 0,
        total_production_kg: 0,
        downtime_count: 0,
        maintenance_count: 0,
        has_production_history: false
    },
    targetMachine: {
        id: '',
        code: '',
        name: '',
        currentStatus: '',
        newStatus: '',
        actionUrl: ''
    },
    openAddModal() {
        this.isEdit = false;
        this.modalTitle = 'Tambah Mesin Rajut Baru';
        this.formAction = '{{ route('master.machines.store') }}';
        this.formData = {
            id: '',
            machine_code: 'M' + String({{ $stats['total'] + 1 }}).padStart(2, '0'),
            machine_name: 'Machine ' + String({{ $stats['total'] + 1 }}).padStart(2, '0'),
            brand: 'Circular Knitting',
            capacity_kg_day: '200',
            status: 'ACTIVE',
            location: 'Lantai 1',
            notes: ''
        };
        this.showFormModal = true;
    },
    openEditModal(item) {
        this.isEdit = true;
        this.modalTitle = 'Edit Data Mesin Rajut';
        this.formAction = '/master/machines/' + item.id;
        this.formData = {
            id: item.id,
            machine_code: item.machine_code,
            machine_name: item.machine_name || '',
            brand: item.brand || '',
            capacity_kg_day: item.capacity_kg_day,
            status: (item.status === 'OFFLINE' ? 'INACTIVE' : item.status),
            location: item.location || '',
            notes: item.notes || ''
        };
        this.showFormModal = true;
    },
    openViewModal(item, rollsCount = 0, totalKg = 0, downtimeCount = 0, maintenanceCount = 0, hasHistory = false) {
        this.viewData = {
            id: item.id,
            machine_code: item.machine_code,
            machine_name: item.machine_name || '-',
            brand: item.brand || 'Circular Knitting',
            capacity_kg_day: item.capacity_kg_day,
            status: (item.status === 'OFFLINE' ? 'INACTIVE' : item.status),
            location: item.location || '-',
            notes: item.notes || '-',
            created_at: item.created_at || '-',
            updated_at: item.updated_at || '-',
            production_rolls_count: rollsCount,
            total_production_kg: totalKg,
            downtime_count: downtimeCount,
            maintenance_count: maintenanceCount,
            has_production_history: hasHistory
        };
        this.showViewModal = true;
    },
    openConfirmStatusModal(item, targetStatus) {
        this.targetMachine = {
            id: item.id,
            code: item.machine_code,
            name: item.machine_name,
            currentStatus: (item.status === 'OFFLINE' ? 'INACTIVE' : item.status),
            newStatus: targetStatus,
            actionUrl: '/master/machines/' + item.id + '/toggle-status'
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
                <span class="text-slate-300">Machine Management</span>
            </div>
            <h1 class="text-2xl font-extrabold text-white tracking-tight flex items-center gap-2.5">
                <span>Pusat Kendali Mesin Rajut</span>
                <span class="text-xs px-2.5 py-0.5 rounded-full bg-teal-500/10 border border-teal-500/30 text-teal-400 font-mono font-semibold">
                    PHASE 3B
                </span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">
                Pemantauan dan administrasi unit circular knitting machines, kapasitas harian, merek, lokasi, dan status visual.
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
            + Tambah Unit Mesin
        </button>
    </div>

    <!-- Flash Notifications -->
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
                <span>Terdapat kesalahan input data mesin:</span>
            </div>
            <ul class="list-disc list-inside pl-2 space-y-0.5 text-[11px] text-rose-300/90">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Control Center Cards (Status Visual Summary) -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <!-- Total Mesin -->
        <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-800/80 flex items-center justify-between shadow-md">
            <div>
                <span class="text-[11px] font-mono text-slate-400 block uppercase">Total Mesin</span>
                <span class="text-2xl font-black font-mono text-white">{{ $stats['total'] }} Unit</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-teal-500/10 border border-teal-500/20 text-teal-400 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
            </div>
        </div>

        <!-- ACTIVE (Green) -->
        <div class="p-4 rounded-2xl bg-[#0B1325] border border-emerald-500/30 flex items-center justify-between shadow-md group">
            <div>
                <span class="text-[11px] font-mono text-emerald-400 block uppercase flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    ACTIVE (Online)
                </span>
                <span class="text-2xl font-black font-mono text-emerald-400">{{ $stats['active'] }} Unit</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center font-mono font-bold text-xs">
                READY
            </div>
        </div>

        <!-- MAINTENANCE (Amber) -->
        <div class="p-4 rounded-2xl bg-[#0B1325] border border-amber-500/30 flex items-center justify-between shadow-md group">
            <div>
                <span class="text-[11px] font-mono text-amber-400 block uppercase flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                    MAINTENANCE
                </span>
                <span class="text-2xl font-black font-mono text-amber-400">{{ $stats['maintenance'] }} Unit</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-400 flex items-center justify-center font-mono font-bold text-xs">
                SVC
            </div>
        </div>

        <!-- INACTIVE (Gray) -->
        <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-700/60 flex items-center justify-between shadow-md group">
            <div>
                <span class="text-[11px] font-mono text-slate-400 block uppercase flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-slate-500"></span>
                    INACTIVE (Off)
                </span>
                <span class="text-2xl font-black font-mono text-slate-300">{{ $stats['inactive'] }} Unit</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-slate-800 border border-slate-700 text-slate-400 flex items-center justify-center font-mono font-bold text-xs">
                OFF
            </div>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-800 shadow-md">
        <form method="GET" action="{{ route('master.machines.index') }}" class="flex flex-col md:flex-row gap-3 items-stretch md:items-center">
            
            <!-- Search input -->
            <div class="relative flex-1">
                <input 
                    type="text" 
                    name="q" 
                    value="{{ request('q') }}"
                    placeholder="Cari kode (M01..), nama mesin, merek, lokasi pabrik..."
                    class="w-full pl-9 pr-8 py-2.5 rounded-xl bg-slate-900 border border-slate-800 text-xs font-mono text-white placeholder-slate-500 focus:outline-none focus:border-teal-400 transition"
                />
                <svg class="w-4 h-4 absolute left-3 top-3 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                @if(request('q'))
                    <a href="{{ route('master.machines.index', ['status' => request('status')]) }}" class="absolute right-2.5 top-2.5 text-slate-400 hover:text-white text-xs">&times;</a>
                @endif
            </div>

            <!-- Status filter dropdown -->
            <div class="w-full md:w-56">
                <select 
                    name="status" 
                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-800 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                    onchange="this.form.submit()"
                >
                    <option value="">Semua Status Operasional</option>
                    <option value="ACTIVE" {{ request('status') === 'ACTIVE' ? 'selected' : '' }}>ACTIVE (Online / Hijau)</option>
                    <option value="MAINTENANCE" {{ request('status') === 'MAINTENANCE' ? 'selected' : '' }}>MAINTENANCE (Perawatan / Amber)</option>
                    <option value="INACTIVE" {{ request('status') === 'INACTIVE' ? 'selected' : '' }}>INACTIVE (Nonaktif / Abu-abu)</option>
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
                    href="{{ route('master.machines.index') }}" 
                    class="px-4 py-2.5 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-xs font-mono text-rose-400 border border-rose-500/30 flex items-center justify-center transition"
                >
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- Data Table: Kolom Sesuai Spesifikasi (Machine Code, Machine Name, Brand, Capacity, Status, Location) -->
    <div class="rounded-2xl bg-[#0B1325] border border-slate-800 shadow-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs font-mono">
                <thead class="bg-slate-900/90 text-slate-400 border-b border-slate-800 uppercase text-[11px] tracking-wider">
                    <tr>
                        <th class="py-3.5 px-4 font-semibold">Machine Code</th>
                        <th class="py-3.5 px-4 font-semibold">Machine Name</th>
                        <th class="py-3.5 px-4 font-semibold">Brand</th>
                        <th class="py-3.5 px-4 font-semibold text-right">Capacity (Kg/Hari)</th>
                        <th class="py-3.5 px-4 font-semibold text-center">Status</th>
                        <th class="py-3.5 px-4 font-semibold">Location</th>
                        <th class="py-3.5 px-4 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($machines as $m)
                        @php
                            $rollsCount = $m->productionRollsCount();
                            $hasHistory = $m->hasProductionHistory();
                            $totalKg = $m->totalProductionKg();
                            $downtimeCount = $m->downtimeCount();
                            $maintenanceCount = $m->maintenanceCount();
                            $cleanStatus = in_array($m->status, ['INACTIVE', 'OFFLINE']) ? 'INACTIVE' : $m->status;
                        @endphp
                        <tr class="hover:bg-slate-800/40 transition-colors group">
                            
                            <!-- 1. Machine Code -->
                            <td class="py-3.5 px-4 font-bold">
                                <span class="px-2.5 py-1 rounded-lg bg-teal-500/10 border border-teal-500/30 text-teal-300 font-mono text-sm">
                                    {{ $m->machine_code }}
                                </span>
                            </td>

                            <!-- 2. Machine Name -->
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-white group-hover:text-teal-300 transition-colors">
                                    {{ $m->machine_name }}
                                </div>
                                @if($m->notes)
                                    <div class="text-[10px] text-slate-400 italic truncate max-w-xs mt-0.5">
                                        {{ $m->notes }}
                                    </div>
                                @endif
                            </td>

                            <!-- 3. Brand -->
                            <td class="py-3.5 px-4 text-slate-300">
                                {{ $m->brand ?: 'Circular Knitting' }}
                            </td>

                            <!-- 4. Capacity -->
                            <td class="py-3.5 px-4 text-right">
                                <span class="text-sm font-black text-white">
                                    {{ number_format($m->capacity_kg_day, 1) }}
                                </span>
                                <span class="text-[10px] text-slate-400 block">Kg / Hari</span>
                            </td>

                            <!-- 5. Status Visual: ACTIVE (Green), MAINTENANCE (Amber), INACTIVE (Gray) -->
                            <td class="py-3.5 px-4 text-center">
                                @if($cleanStatus === 'ACTIVE')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-950/60 text-emerald-300 border border-emerald-500/30 shadow-sm shadow-emerald-500/10">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 mr-1.5 animate-pulse"></span>
                                        ACTIVE
                                    </span>
                                @elseif($cleanStatus === 'MAINTENANCE')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-amber-950/60 text-amber-300 border border-amber-500/30 shadow-sm shadow-amber-500/10">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400 mr-1.5"></span>
                                        MAINTENANCE
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-900 text-slate-400 border border-slate-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-500 mr-1.5"></span>
                                        INACTIVE
                                    </span>
                                @endif
                            </td>

                            <!-- 6. Location -->
                            <td class="py-3.5 px-4 text-slate-300">
                                <div class="flex items-center space-x-1.5">
                                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>{{ $m->location ?: 'Lantai 1' }}</span>
                                </div>
                            </td>

                            <!-- Actions -->
                            <td class="py-3.5 px-4 text-right space-x-1.5 whitespace-nowrap">
                                
                                <!-- View / Detail Button -->
                                <button 
                                    type="button"
                                    @click="openViewModal({{ json_encode($m) }}, {{ $rollsCount }}, {{ $totalKg }}, {{ $downtimeCount }}, {{ $maintenanceCount }}, {{ $hasHistory ? 'true' : 'false' }})"
                                    class="px-2.5 py-1 rounded-lg bg-blue-500/10 hover:bg-blue-500/20 text-blue-400 border border-blue-500/30 text-[11px] font-semibold transition"
                                    title="Lihat Detail Mesin"
                                >
                                    Detail
                                </button>

                                <!-- Edit Button -->
                                <button 
                                    type="button"
                                    @click="openEditModal({{ json_encode($m) }})"
                                    class="px-2.5 py-1 rounded-lg bg-teal-500/10 hover:bg-teal-500/20 text-teal-400 border border-teal-500/30 text-[11px] font-semibold transition"
                                    title="Edit Spesifikasi Mesin"
                                >
                                    Edit
                                </button>

                                <!-- Activate / Deactivate Dropdown / Toggle Button -->
                                <div class="inline-flex rounded-lg shadow-sm" role="group">
                                    @if($cleanStatus === 'ACTIVE')
                                        <button 
                                            type="button"
                                            @click="openConfirmStatusModal({{ json_encode($m) }}, 'INACTIVE')"
                                            class="px-2 py-1 rounded-l-lg bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 text-[11px] font-semibold transition"
                                            title="Nonaktifkan Mesin (INACTIVE)"
                                        >
                                            Off
                                        </button>
                                        <button 
                                            type="button"
                                            @click="openConfirmStatusModal({{ json_encode($m) }}, 'MAINTENANCE')"
                                            class="px-2 py-1 rounded-r-lg bg-amber-500/10 hover:bg-amber-500/20 text-amber-400 border border-amber-500/30 text-[11px] font-semibold transition"
                                            title="Ubah ke Status Maintenance"
                                        >
                                            Maint
                                        </button>
                                    @elseif($cleanStatus === 'MAINTENANCE')
                                        <button 
                                            type="button"
                                            @click="openConfirmStatusModal({{ json_encode($m) }}, 'ACTIVE')"
                                            class="px-2.5 py-1 rounded-lg bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 text-[11px] font-semibold transition"
                                            title="Selesaikan Maintenance & Online-kan Mesin"
                                        >
                                            Online
                                        </button>
                                    @else
                                        <button 
                                            type="button"
                                            @click="openConfirmStatusModal({{ json_encode($m) }}, 'ACTIVE')"
                                            class="px-2.5 py-1 rounded-lg bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 text-[11px] font-semibold transition"
                                            title="Aktifkan Kembali Mesin (ACTIVE)"
                                        >
                                            Aktifkan
                                        </button>
                                    @endif
                                </div>

                                <!-- Safe Delete: Forbidden if production history exists -->
                                @if(! $hasHistory)
                                    <form 
                                        action="{{ route('master.machines.destroy', $m) }}" 
                                        method="POST" 
                                        class="inline-block"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus unit mesin {{ $m->machine_code }}?')"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button 
                                            type="submit"
                                            class="px-2.5 py-1 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/30 text-[11px] font-semibold transition"
                                            title="Hapus Mesin"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                @else
                                    <span 
                                        class="px-2.5 py-1 rounded-lg bg-slate-900 text-slate-400 border border-slate-800 text-[11px] font-normal cursor-not-allowed" 
                                        title="Mesin memiliki histori produksi dan dilarang dihapus. Gunakan status INACTIVE."
                                    >
                                        Terkunci
                                    </span>
                                @endif

                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-10 text-center text-slate-400">
                                <div class="flex flex-col items-center justify-center space-y-3">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-900 border border-slate-800 flex items-center justify-center text-slate-400">
                                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                        </svg>
                                    </div>
                                    <div class="space-y-1">
                                        <div class="text-white font-bold text-sm">Tidak ada data mesin yang cocok</div>
                                        <div class="text-xs text-slate-400">
                                            {{ request('q') || request('status') ? 'Coba ubah kata kunci pencarian atau reset filter status mesin.' : 'Belum ada unit mesin terdaftar di database.' }}
                                        </div>
                                    </div>
                                    <button 
                                        type="button" 
                                        @click="openAddModal()" 
                                        class="mt-2 px-4 py-2 rounded-xl bg-teal-500/10 hover:bg-teal-500/20 text-teal-400 border border-teal-500/30 text-xs font-semibold"
                                    >
                                        + Tambah Unit Mesin Baru
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($machines->hasPages())
            <div class="p-4 border-t border-slate-800 bg-slate-900/40">
                {{ $machines->links() }}
            </div>
        @endif
    </div>

    <!-- 1. MODAL FORM: CREATE / EDIT MACHINE -->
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
                    <!-- Machine Code -->
                    <div>
                        <label class="block text-xs font-mono text-slate-300 mb-1">Machine Code *</label>
                        <input 
                            type="text" 
                            name="machine_code" 
                            x-model="formData.machine_code"
                            required
                            maxlength="20"
                            placeholder="M01, M02..."
                            class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400 uppercase font-bold"
                        />
                        <span class="text-[10px] text-slate-400 mt-1 block">Wajib unik, max 20 karakter</span>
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
                            <option value="ACTIVE">ACTIVE (Hijau / Siap Produksi)</option>
                            <option value="MAINTENANCE">MAINTENANCE (Amber / Perawatan)</option>
                            <option value="INACTIVE">INACTIVE (Abu-abu / Off)</option>
                        </select>
                    </div>
                </div>

                <!-- Machine Name -->
                <div>
                    <label class="block text-xs font-mono text-slate-300 mb-1">Machine Name *</label>
                    <input 
                        type="text" 
                        name="machine_name" 
                        x-model="formData.machine_name"
                        required
                        maxlength="100"
                        placeholder="Contoh: Circular 30-inch High Speed..."
                        class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                    />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Brand -->
                    <div>
                        <label class="block text-xs font-mono text-slate-300 mb-1">Brand / Pabrikan</label>
                        <input 
                            type="text" 
                            name="brand" 
                            x-model="formData.brand"
                            maxlength="100"
                            placeholder="Mayer, Terrot, Fukuhara..."
                            class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                        />
                    </div>

                    <!-- Capacity -->
                    <div>
                        <label class="block text-xs font-mono text-slate-300 mb-1">Capacity (Kg/Hari) *</label>
                        <input 
                            type="number" 
                            step="0.01" 
                            name="capacity_kg_day" 
                            x-model="formData.capacity_kg_day"
                            required
                            min="0"
                            placeholder="200"
                            class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400 font-bold"
                        />
                    </div>
                </div>

                <!-- Location -->
                <div>
                    <label class="block text-xs font-mono text-slate-300 mb-1">Location / Posisi Lantai</label>
                    <input 
                        type="text" 
                        name="location" 
                        x-model="formData.location"
                        maxlength="100"
                        placeholder="Lantai 1 - Line Rajut A..."
                        class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-teal-400"
                    />
                </div>

                <!-- Notes -->
                <div>
                    <label class="block text-xs font-mono text-slate-300 mb-1">Notes / Keterangan Mesin</label>
                    <input 
                        type="text" 
                        name="notes" 
                        x-model="formData.notes"
                        placeholder="Gauge 28G, Diameter 30-inch, Jumlah feeder 96..."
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
                        Simpan Mesin
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 2. MODAL VIEW: DETAIL MACHINE -->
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
                    <h3 class="text-base font-bold font-mono text-white">Detail Unit Mesin Rajut</h3>
                </div>
                <button @click="showViewModal = false" class="text-slate-400 hover:text-white text-lg leading-none">&times;</button>
            </div>

            <div class="space-y-4 text-xs font-mono">
                
                <!-- Identification & Visual Status Box -->
                <div class="p-3.5 rounded-xl bg-slate-900/70 border border-slate-800 flex items-center justify-between">
                    <div>
                        <span class="text-[10px] text-slate-400 block uppercase">Machine Code</span>
                        <div class="text-lg font-black text-teal-300 mt-0.5" x-text="viewData.machine_code"></div>
                    </div>
                    <div>
                        <template x-if="viewData.status === 'ACTIVE'">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-950/60 text-emerald-300 border border-emerald-500/40 shadow-sm shadow-emerald-500/20">
                                <span class="w-2 h-2 rounded-full bg-emerald-400 mr-2 animate-pulse"></span>
                                ACTIVE (ONLINE)
                            </span>
                        </template>
                        <template x-if="viewData.status === 'MAINTENANCE'">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-amber-950/60 text-amber-300 border border-amber-500/40">
                                <span class="w-2 h-2 rounded-full bg-amber-400 mr-2"></span>
                                MAINTENANCE
                            </span>
                        </template>
                        <template x-if="viewData.status === 'INACTIVE'">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-slate-900 text-slate-400 border border-slate-700">
                                <span class="w-2 h-2 rounded-full bg-slate-500 mr-2"></span>
                                INACTIVE
                            </span>
                        </template>
                    </div>
                </div>

                <!-- Machine Name -->
                <div>
                    <span class="text-[10px] text-slate-400 uppercase block">Machine Name:</span>
                    <div class="text-sm font-bold text-white mt-0.5" x-text="viewData.machine_name"></div>
                </div>

                <!-- Brand, Capacity & Location Grid -->
                <div class="grid grid-cols-3 gap-3 p-3 rounded-xl bg-slate-900/40 border border-slate-800">
                    <div>
                        <span class="text-[10px] text-slate-400 uppercase block">Brand:</span>
                        <div class="text-slate-200 mt-0.5 font-bold" x-text="viewData.brand"></div>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 uppercase block">Capacity:</span>
                        <div class="text-teal-400 mt-0.5 font-black" x-text="viewData.capacity_kg_day + ' Kg/Hari'"></div>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 uppercase block">Location:</span>
                        <div class="text-slate-300 mt-0.5" x-text="viewData.location"></div>
                    </div>
                </div>

                <!-- Notes -->
                <div>
                    <span class="text-[10px] text-slate-400 uppercase block">Notes:</span>
                    <div class="text-slate-400 mt-0.5 p-2 rounded-xl bg-slate-900/40 border border-slate-800 italic leading-relaxed" x-text="viewData.notes"></div>
                </div>

                <!-- Production History Indicators -->
                <div class="p-3.5 rounded-xl bg-slate-900 border border-slate-800 space-y-2">
                    <span class="text-[10px] text-slate-400 uppercase font-bold block">Riwayat Produksi & Maintenance:</span>
                    <div class="flex items-center justify-between text-slate-300">
                        <span>Total Roll Pernah Dirajut:</span>
                        <span class="font-bold text-teal-400" x-text="viewData.production_rolls_count + ' Roll (' + viewData.total_production_kg.toFixed(1) + ' Kg)'"></span>
                    </div>
                    <div class="flex items-center justify-between text-slate-300">
                        <span>Riwayat Event Downtime:</span>
                        <span class="font-bold text-amber-400" x-text="viewData.downtime_count + ' Kejadian'"></span>
                    </div>
                    <div class="flex items-center justify-between text-slate-300">
                        <span>Riwayat Servis/Maintenance:</span>
                        <span class="font-bold text-indigo-400" x-text="viewData.maintenance_count + ' Kali'"></span>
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

    <!-- 3. MODAL CONFIRMATION: ACTIVATE / MAINTENANCE / DEACTIVATE -->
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
                    class="w-12 h-12 rounded-2xl mx-auto flex items-center justify-center font-bold font-mono text-base"
                    :class="{
                        'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30': targetMachine.newStatus === 'ACTIVE',
                        'bg-amber-500/10 text-amber-400 border border-amber-500/30': targetMachine.newStatus === 'MAINTENANCE',
                        'bg-slate-800 text-slate-400 border border-slate-700': targetMachine.newStatus === 'INACTIVE'
                    }"
                >
                    <span x-text="targetMachine.code"></span>
                </div>

                <h3 class="text-base font-bold font-mono text-white">
                    Konfirmasi Ubah Status Mesin
                </h3>

                <p class="text-xs text-slate-400 font-mono">
                    Ubah status mesin <span class="text-white font-bold" x-text="targetMachine.name"></span> (<span class="text-teal-400 font-bold" x-text="targetMachine.code"></span>) menjadi:
                </p>

                <div class="py-1">
                    <span 
                        class="px-3.5 py-1 rounded-full text-xs font-mono font-bold uppercase tracking-wider"
                        :class="{
                            'bg-emerald-950 text-emerald-300 border border-emerald-500/40': targetMachine.newStatus === 'ACTIVE',
                            'bg-amber-950 text-amber-300 border border-amber-500/40': targetMachine.newStatus === 'MAINTENANCE',
                            'bg-slate-900 text-slate-400 border border-slate-700': targetMachine.newStatus === 'INACTIVE'
                        }"
                        x-text="targetMachine.newStatus"
                    ></span>
                </div>

                <form :action="targetMachine.actionUrl" method="POST" class="pt-4 border-t border-slate-800 flex items-center justify-end space-x-3">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="new_status" :value="targetMachine.newStatus">
                    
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
                        :class="{
                            'bg-emerald-500 hover:bg-emerald-400 text-slate-950': targetMachine.newStatus === 'ACTIVE',
                            'bg-amber-500 hover:bg-amber-400 text-slate-950': targetMachine.newStatus === 'MAINTENANCE',
                            'bg-slate-700 hover:bg-slate-600 text-white': targetMachine.newStatus === 'INACTIVE'
                        }"
                    >
                        Ya, Ubah Status
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection
