@extends('layouts.app')

@section('title', 'Manajemen Pengguna - SIMANIS')

@section('content')
<div x-data="{
    showModal: false,
    isEdit: false,
    modalTitle: 'Tambah Pengguna Baru',
    formAction: '{{ route('system.users.store') }}',
    formData: {
        id: '',
        username: '',
        role_id: '{{ $roles->first()?->id ?? '' }}',
        employee_id: '',
        status: 'ACTIVE'
    },
    openAdd() {
        this.isEdit = false;
        this.modalTitle = 'Tambah Pengguna Baru';
        this.formAction = '{{ route('system.users.store') }}';
        this.formData = {
            id: '',
            username: '',
            role_id: '{{ $roles->first()?->id ?? '' }}',
            employee_id: '',
            status: 'ACTIVE'
        };
        this.showModal = true;
    },
    openEdit(user) {
        this.isEdit = true;
        this.modalTitle = 'Edit Akun Pengguna: ' + user.username;
        this.formAction = '{{ url('system/users') }}/' + user.id;
        this.formData = {
            id: user.id,
            username: user.username,
            role_id: String(user.role_id || ''),
            employee_id: user.employee_id ? String(user.employee_id) : '',
            status: user.status
        };
        this.showModal = true;
    }
}" class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-800">
        <div>
            <div class="flex items-center space-x-2 text-xs font-mono text-teal-400 mb-1">
                <span>SIMANIS</span>
                <span>/</span>
                <span>SYSTEM</span>
                <span>/</span>
                <span class="text-slate-300">Users</span>
            </div>
            <h1 class="text-2xl font-extrabold text-white tracking-tight">Manajemen Akun Pengguna</h1>
            <p class="text-xs text-slate-400 mt-1">Kelola akun login, keterkaitan karyawan, peran akses, dan status aktif pengguna.</p>
        </div>

        <button type="button" @click="openAdd()" class="btn btn-orchid btn-shimmer">
            + Tambah Pengguna
        </button>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs font-mono">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs font-mono">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs space-y-1">
            <div class="font-bold">Periksa kembali isian formulir:</div>
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-800">
            <span class="text-[11px] font-mono uppercase text-slate-400">Total Akun</span>
            <div class="text-2xl font-black font-mono text-white mt-1">{{ $stats['total'] }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-800">
            <span class="text-[11px] font-mono uppercase text-slate-400">Akun Aktif</span>
            <div class="text-2xl font-black font-mono text-emerald-400 mt-1">{{ $stats['active'] }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-800">
            <span class="text-[11px] font-mono uppercase text-slate-400">Akun Nonaktif</span>
            <div class="text-2xl font-black font-mono text-slate-400 mt-1">{{ $stats['inactive'] }}</div>
        </div>
    </div>

    <!-- Filter -->
    <div class="p-4 rounded-2xl bg-[#0B1325] border border-slate-800">
        <form method="GET" action="{{ route('system.users.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-5">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari username atau nama karyawan..." class="w-full px-3.5 py-2 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white">
            </div>
            <div class="md:col-span-3">
                <select name="role_id" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-xs text-slate-200">
                    <option value="">-- Semua Role --</option>
                    @foreach($roles as $r)
                        <option value="{{ $r->id }}" {{ request('role_id') == $r->id ? 'selected' : '' }}>{{ $r->role_name }} ({{ $r->role_code }})</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <select name="status" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-xs text-slate-200">
                    <option value="">-- Semua Status --</option>
                    <option value="ACTIVE" {{ request('status') === 'ACTIVE' ? 'selected' : '' }}>ACTIVE</option>
                    <option value="INACTIVE" {{ request('status') === 'INACTIVE' ? 'selected' : '' }}>INACTIVE</option>
                </select>
            </div>
            <div class="md:col-span-2 flex gap-2">
                <button type="submit" class="btn btn-secondary flex-1">Filter</button>
                @if(request()->hasAny(['search', 'role_id', 'status']))
                    <a href="{{ route('system.users.index') }}" class="btn btn-outline">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="rounded-2xl bg-[#0B1325] border border-slate-800 overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800 bg-slate-950/50 text-[11px] font-mono uppercase text-slate-400">
                        <th class="py-3.5 px-4">Username</th>
                        <th class="py-3.5 px-4">Karyawan Terkait</th>
                        <th class="py-3.5 px-4">Role</th>
                        <th class="py-3.5 px-4">Login Terakhir</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($users as $u)
                        <tr class="hover:bg-slate-800/30">
                            <td class="py-3.5 px-4 font-mono font-bold text-teal-300">{{ $u->username }}</td>
                            <td class="py-3.5 px-4 text-slate-200">{{ $u->employee?->employee_name ?? '-' }}</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-200 border border-slate-700 font-mono text-[10px] font-bold">
                                    {{ $u->role?->role_name ?? $u->role?->role_code }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-slate-400">{{ $u->last_login_at?->format('d/m/Y H:i') ?? 'Belum pernah' }}</td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold {{ $u->status === 'ACTIVE' ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'bg-rose-500/15 text-rose-300 border border-rose-500/30' }}">
                                    {{ $u->status }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right space-x-2">
                                <button type="button" @click="openEdit({{ Js::from($u->only(['id', 'username', 'role_id', 'employee_id', 'status'])) }})" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-amber-300 text-[11px] font-semibold">
                                    Edit
                                </button>
                                @if($u->id !== auth()->id())
                                    <form action="{{ route('system.users.toggle-status', $u) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-[11px] font-semibold">
                                            {{ $u->status === 'ACTIVE' ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-500">Belum ada data pengguna.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
            <div class="p-4 border-t border-slate-800">{{ $users->links() }}</div>
        @endif
    </div>

    <!-- Modal Add/Edit User -->
    <div x-show="showModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm">
        <div @click.away="showModal = false" class="modal-content w-full max-w-lg p-6 rounded-2xl bg-[#0B1325] border border-slate-700 shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <h3 class="text-base font-bold text-white" x-text="modalTitle"></h3>
                <button type="button" @click="showModal = false" class="text-slate-400 hover:text-white">&times;</button>
            </div>

            <form :action="formAction" method="POST" class="space-y-4">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Username <span class="text-rose-400">*</span></label>
                    <input type="text" name="username" x-model="formData.username" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-white font-mono">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Role Akses <span class="text-rose-400">*</span></label>
                        <select name="role_id" x-model="formData.role_id" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-white">
                            @foreach($roles as $r)
                                <option value="{{ $r->id }}">{{ $r->role_name }} ({{ $r->role_code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Status</label>
                        <select name="status" x-model="formData.status" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-white font-mono">
                            <option value="ACTIVE">ACTIVE</option>
                            <option value="INACTIVE">INACTIVE</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Karyawan Terkait (Opsional)</label>
                    <select name="employee_id" x-model="formData.employee_id" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-white">
                        <option value="">-- Tidak Terhubung ke Karyawan --</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->employee_code }} — {{ $emp->employee_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">
                            Password <span x-show="!isEdit" class="text-rose-400">*</span>
                        </label>
                        <input type="password" name="password" :required="!isEdit" placeholder="Minimal 6 karakter" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Konfirmasi Password</label>
                        <input type="password" name="password_confirmation" :required="!isEdit" placeholder="Ulangi password" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-white">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showModal = false" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-orchid">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
