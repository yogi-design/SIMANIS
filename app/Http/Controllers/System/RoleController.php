<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleController extends Controller
{
    /**
     * Daftar Role & Matriks Hak Akses SIMANIS.
     */
    public function index(): View
    {
        $roles = Role::withCount('users')->orderBy('id')->get();

        $permissionMatrix = [
            [
                'module' => 'Dashboard Manajerial, Monitor Produksi & Mesin',
                'roles' => ['OWNER', 'SUPERADMIN', 'ADMIN', 'SUPERVISOR'],
            ],
            [
                'module' => 'Dashboard Operator & Input Timbangan Roll',
                'roles' => ['OPERATOR'],
            ],
            [
                'module' => 'Input & Riwayat Production Roll',
                'roles' => ['OWNER', 'SUPERADMIN', 'ADMIN', 'SUPERVISOR', 'OPERATOR'],
            ],
            [
                'module' => 'Order Management, Planning, QC, Maintenance, Material, Surat Jalan & Kontrabon',
                'roles' => ['OWNER', 'SUPERADMIN', 'ADMIN', 'SUPERVISOR'],
            ],
            [
                'module' => 'Master Data (Customer, Karyawan, Mesin, Shift, Gramasi, Benang, Tarif)',
                'roles' => ['OWNER', 'SUPERADMIN', 'ADMIN', 'SUPERVISOR'],
            ],
            [
                'module' => 'Manajemen Users, Roles, Audit Log & Backup Database',
                'roles' => ['OWNER', 'SUPERADMIN', 'ADMIN'],
            ],
        ];

        return view('system.roles.index', compact('roles', 'permissionMatrix'));
    }

    /**
     * Perbarui nama tampilan atau deskripsi role.
     */
    public function update(Request $request, Role $role): RedirectResponse
    {
        $validated = $request->validate([
            'role_name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'in:ACTIVE,INACTIVE'],
        ]);

        $oldValues = $role->only(['role_name', 'description', 'status']);
        $role->update($validated);

        AuditLog::record(
            action: AuditLog::ACTION_UPDATE,
            tableName: 'roles',
            recordId: $role->id,
            oldValues: $oldValues,
            newValues: $validated,
            reason: "Pembaruan informasi role {$role->role_code}"
        );

        return back()->with('success', "Role {$role->role_code} berhasil diperbarui.");
    }
}
