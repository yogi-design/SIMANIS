<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $query = Employee::query();

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('employee_code', 'like', "%{$search}%")
                  ->orWhere('employee_name', 'like', "%{$search}%")
                  ->orWhere('position', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $employees = $query->orderBy('employee_name')->paginate(10)->withQueryString();

        $stats = [
            'total' => Employee::count(),
            'active' => Employee::where('status', 'ACTIVE')->count(),
            'inactive' => Employee::where('status', 'INACTIVE')->count(),
        ];

        return view('master.employees.index', compact('employees', 'stats'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_code' => ['required', 'string', 'max:30', 'unique:employees,employee_code'],
            'employee_name' => ['required', 'string', 'max:150'],
            'position' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'status' => ['required', 'in:ACTIVE,INACTIVE'],
            'notes' => ['nullable', 'string'],
        ]);

        Employee::create($validated);

        return redirect()->route('master.employees.index')
            ->with('success', 'Karyawan baru berhasil ditambahkan.');
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $validated = $request->validate([
            'employee_code' => ['required', 'string', 'max:30', 'unique:employees,employee_code,' . $employee->id],
            'employee_name' => ['required', 'string', 'max:150'],
            'position' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'status' => ['required', 'in:ACTIVE,INACTIVE'],
            'notes' => ['nullable', 'string'],
        ]);

        $employee->update($validated);

        return redirect()->route('master.employees.index')
            ->with('success', "Data karyawan {$employee->employee_name} berhasil diperbarui.");
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        if ($employee->user()->exists()) {
            return redirect()->route('master.employees.index')
                ->with('error', "Karyawan {$employee->employee_name} terhubung dengan akun user login sistem. Silakan ubah status menjadi INACTIVE.");
        }

        $employee->delete();

        return redirect()->route('master.employees.index')
            ->with('success', "Karyawan {$employee->employee_name} berhasil dihapus.");
    }
}
