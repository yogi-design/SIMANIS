<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Daftar akun pengguna sistem & manajemen akses.
     */
    public function index(Request $request): View
    {
        $query = User::with(['role', 'employee']);

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('username', 'LIKE', "%{$search}%")
                    ->orWhereHas('employee', function ($eq) use ($search) {
                        $eq->where('employee_name', 'LIKE', "%{$search}%")
                            ->orWhere('employee_code', 'LIKE', "%{$search}%");
                    });
            });
        }

        if ($request->filled('role_id')) {
            $query->where('role_id', $request->input('role_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $users = $query->orderBy('id', 'asc')->paginate(15)->withQueryString();

        $roles = Role::orderBy('id')->get();
        $employees = Employee::where('status', 'ACTIVE')->orderBy('employee_name')->get();

        $stats = [
            'total' => User::count(),
            'active' => User::where('status', 'ACTIVE')->count(),
            'inactive' => User::where('status', '!=', 'ACTIVE')->count(),
        ];

        return view('system.users.index', compact('users', 'roles', 'employees', 'stats'));
    }

    /**
     * Tambah akun pengguna baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'role_id' => ['required', 'exists:roles,id'],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'status' => ['required', 'in:ACTIVE,INACTIVE'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, garis bawah, atau tanda hubung.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user = User::create([
            'username' => $validated['username'],
            'role_id' => $validated['role_id'],
            'employee_id' => $validated['employee_id'] ?: null,
            'password' => Hash::make($validated['password']),
            'status' => $validated['status'],
        ]);

        AuditLog::record(
            action: AuditLog::ACTION_CREATE,
            tableName: 'users',
            recordId: $user->id,
            oldValues: null,
            newValues: [
                'username' => $user->username,
                'role_id' => $user->role_id,
                'employee_id' => $user->employee_id,
                'status' => $user->status,
            ],
            reason: "Pembuatan akun pengguna {$user->username}"
        );

        return back()->with('success', "Akun pengguna {$user->username} berhasil dibuat.");
    }

    /**
     * Perbarui data akun pengguna (tanpa wajib ganti password).
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'role_id' => ['required', 'exists:roles,id'],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'status' => ['required', 'in:ACTIVE,INACTIVE'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        if ($user->id === Auth::id() && $validated['status'] !== 'ACTIVE') {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang login.');
        }

        $oldValues = [
            'username' => $user->username,
            'role_id' => $user->role_id,
            'employee_id' => $user->employee_id,
            'status' => $user->status,
        ];

        $updateData = [
            'username' => $validated['username'],
            'role_id' => $validated['role_id'],
            'employee_id' => $validated['employee_id'] ?: null,
            'status' => $validated['status'],
        ];

        if (! empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        AuditLog::record(
            action: AuditLog::ACTION_UPDATE,
            tableName: 'users',
            recordId: $user->id,
            oldValues: $oldValues,
            newValues: [
                'username' => $user->username,
                'role_id' => $user->role_id,
                'employee_id' => $user->employee_id,
                'status' => $user->status,
                'password_changed' => ! empty($validated['password']),
            ],
            reason: "Pembaruan akun pengguna {$user->username}"
        );

        return back()->with('success', "Akun pengguna {$user->username} berhasil diperbarui.");
    }

    /**
     * Toggle status ACTIVE / INACTIVE akun pengguna.
     */
    public function toggleStatus(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $oldStatus = $user->status;
        $newStatus = $oldStatus === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';

        $user->update(['status' => $newStatus]);

        AuditLog::record(
            action: AuditLog::ACTION_STATUS_CHANGE,
            tableName: 'users',
            recordId: $user->id,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $newStatus],
            reason: "Perubahan status akun {$user->username} menjadi {$newStatus}"
        );

        return back()->with('success', "Status akun {$user->username} diubah menjadi {$newStatus}.");
    }
}
