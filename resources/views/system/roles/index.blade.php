@extends('layouts.app')

@section('title', 'Manajemen Roles & Hak Akses - SIMANIS')

@section('content')
<div x-data="{
    showEditModal: false,
    formAction: '',
    formData: { role_code: '', role_name: '', description: '', status: 'ACTIVE' },
    openEdit(role) {
        this.formAction = '{{ url('system/roles') }}/' + role.id;
        this.formData = {
            role_code: role.role_code,
            role_name: role.role_name,
            description: role.description || '',
            status: role.status || 'ACTIVE'
        };
        this.showEditModal = true;
    }
}" class="space-y-6">

    <!-- Header -->
    <div class="pb-4 border-b border-slate-800">
        <div class="flex items-center space-x-2 text-xs font-mono text-teal-400 mb-1">
            <span>SIMANIS</span>
            <span>/</span>
            <span>SYSTEM</span>
            <span>/</span>
            <span class="text-slate-300">Roles</span>
        </div>
        <h1 class="text-2xl font-extrabold text-white tracking-tight">Manajemen Role &amp; Matriks Hak Akses</h1>
        <p class="text-xs text-slate-400 mt-1">Daftar peran pengguna dan pembagian wewenang modul pada aplikasi SIMANIS.</p>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs font-mono">{{ session('success') }}</div>
    @endif

    <!-- Roles Table -->
    <div class="rounded-2xl bg-[#0B1325] border border-slate-800 overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800 bg-slate-950/50 text-[11px] font-mono uppercase text-slate-400">
                        <th class="py-3.5 px-4">Kode Role</th>
                        <th class="py-3.5 px-4">Nama Peran</th>
                        <th class="py-3.5 px-4">Deskripsi</th>
                        <th class="py-3.5 px-4 text-center">Jumlah User</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @foreach($roles as $role)
                        <tr class="hover:bg-slate-800/30">
                            <td class="py-3.5 px-4 font-mono font-bold text-teal-300">{{ $role->role_code }}</td>
                            <td class="py-3.5 px-4 font-bold text-white">{{ $role->role_name }}</td>
                            <td class="py-3.5 px-4 text-slate-300">{{ $role->description ?? '-' }}</td>
                            <td class="py-3.5 px-4 text-center font-mono font-bold text-cyan-400">{{ $role->users_count }}</td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold {{ $role->status === 'ACTIVE' ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'bg-slate-700/40 text-slate-400' }}">
                                    {{ $role->status }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <button type="button" @click="openEdit({{ Js::from($role->only(['id', 'role_code', 'role_name', 'description', 'status'])) }})" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-amber-300 text-[11px] font-semibold">
                                    Edit Info
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Permission Matrix -->
    <div class="p-5 rounded-2xl bg-[#0B1325] border border-slate-800 shadow-lg space-y-4">
        <h2 class="text-sm font-bold text-white uppercase tracking-wider">Matriks Hak Akses Modul</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800 text-[11px] font-mono uppercase text-slate-400">
                        <th class="py-2.5 px-3">Kelompok Modul / Fitur</th>
                        <th class="py-2.5 px-3 text-center">OWNER</th>
                        <th class="py-2.5 px-3 text-center">SUPERADMIN</th>
                        <th class="py-2.5 px-3 text-center">ADMIN</th>
                        <th class="py-2.5 px-3 text-center">SUPERVISOR</th>
                        <th class="py-2.5 px-3 text-center">OPERATOR</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @foreach($permissionMatrix as $row)
                        <tr>
                            <td class="py-3 px-3 text-slate-200 font-medium">{{ $row['module'] }}</td>
                            @foreach(['OWNER', 'SUPERADMIN', 'ADMIN', 'SUPERVISOR', 'OPERATOR'] as $rc)
                                <td class="py-3 px-3 text-center font-mono">
                                    @if(in_array($rc, $row['roles']))
                                        <span class="px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-300 text-[10px] font-bold">IZIN</span>
                                    @else
                                        <span class="text-slate-600">-</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Edit Modal -->
    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm">
        <div @click.away="showEditModal = false" class="modal-content w-full max-w-md p-6 rounded-2xl bg-[#0B1325] border border-slate-700 shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <h3 class="text-base font-bold text-white">Edit Role: <span class="font-mono text-teal-400" x-text="formData.role_code"></span></h3>
                <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-white">&times;</button>
            </div>
            <form :action="formAction" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Nama Peran</label>
                    <input type="text" name="role_name" x-model="formData.role_name" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Deskripsi</label>
                    <textarea name="description" x-model="formData.description" rows="3" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-white"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Status</label>
                    <select name="status" x-model="formData.status" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-white font-mono">
                        <option value="ACTIVE">ACTIVE</option>
                        <option value="INACTIVE">INACTIVE</option>
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showEditModal = false" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-orchid">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
