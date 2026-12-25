<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Machine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MachineController extends Controller
{
    /**
     * Tampilkan daftar unit mesin rajut sirkuler dengan search, filter status, dan pagination.
     */
    public function index(Request $request): View
    {
        $query = Machine::query();

        // Search: machine_code, machine_name, brand, location, notes
        if ($request->filled('q')) {
            $search = trim($request->input('q'));
            $query->where(function ($q) use ($search) {
                $q->where('machine_code', 'like', "%{$search}%")
                  ->orWhere('machine_name', 'like', "%{$search}%")
                  ->orWhere('brand', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        // Filter: status (ACTIVE, MAINTENANCE, INACTIVE)
        if ($request->filled('status') && in_array($request->input('status'), ['ACTIVE', 'MAINTENANCE', 'INACTIVE'])) {
            $status = $request->input('status');
            if ($status === 'INACTIVE') {
                $query->whereIn('status', ['INACTIVE', 'OFFLINE']);
            } else {
                $query->where('status', $status);
            }
        }

        // Paginasi 10 item per halaman
        $machines = $query->orderBy('machine_code')->paginate(10)->withQueryString();

        // Overview statistics
        $stats = [
            'total' => Machine::count(),
            'active' => Machine::where('status', 'ACTIVE')->count(),
            'maintenance' => Machine::where('status', 'MAINTENANCE')->count(),
            'inactive' => Machine::whereIn('status', ['INACTIVE', 'OFFLINE'])->count(),
        ];

        return view('master.machines.index', compact('machines', 'stats'));
    }

    /**
     * Tampilkan detail spesifikasi mesin untuk View / Detail Modal.
     */
    public function show(Machine $machine, Request $request): JsonResponse|View
    {
        $rollsCount = $machine->productionRollsCount();
        $totalKg = $machine->totalProductionKg();
        $downtimeCount = $machine->downtimeCount();
        $maintenanceCount = $machine->maintenanceCount();
        $hasHistory = $machine->hasProductionHistory();

        $data = [
            'id' => $machine->id,
            'machine_code' => $machine->machine_code,
            'machine_name' => $machine->machine_name,
            'brand' => $machine->brand ?: 'Circular Knitting',
            'capacity_kg_day' => (float) $machine->capacity_kg_day,
            'status' => in_array($machine->status, ['INACTIVE', 'OFFLINE']) ? 'INACTIVE' : $machine->status,
            'location' => $machine->location ?: '-',
            'notes' => $machine->notes ?: '-',
            'created_at' => $machine->created_at ? $machine->created_at->format('d M Y H:i') : '-',
            'updated_at' => $machine->updated_at ? $machine->updated_at->format('d M Y H:i') : '-',
            'metrics' => [
                'production_rolls_count' => $rollsCount,
                'total_production_kg' => $totalKg,
                'downtime_count' => $downtimeCount,
                'maintenance_count' => $maintenanceCount,
                'has_production_history' => $hasHistory,
            ]
        ];

        if ($request->wantsJson()) {
            return response()->json($data);
        }

        return view('master.machines.show', compact('machine', 'data'));
    }

    /**
     * Tambah data mesin baru dengan validasi server-side.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'machine_code' => ['required', 'string', 'max:20', 'unique:machines,machine_code'],
            'machine_name' => ['required', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:100'],
            'capacity_kg_day' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:ACTIVE,MAINTENANCE,INACTIVE'],
            'location' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ], [
            'machine_code.required' => 'Kode mesin wajib diisi.',
            'machine_code.unique' => 'Kode mesin sudah digunakan oleh unit lain.',
            'machine_name.required' => 'Nama mesin wajib diisi.',
            'capacity_kg_day.required' => 'Kapasitas produksi harian wajib diisi.',
            'capacity_kg_day.numeric' => 'Kapasitas produksi harus berupa angka.',
            'status.required' => 'Status mesin wajib dipilih.',
            'status.in' => 'Status mesin harus bernilai ACTIVE, MAINTENANCE, atau INACTIVE.',
        ]);

        $machine = Machine::create($validated);

        return redirect()->route('master.machines.index')
            ->with('success', "Unit mesin {$machine->machine_code} ({$machine->machine_name}) berhasil ditambahkan.");
    }

    /**
     * Perbarui data mesin dengan validasi server-side.
     */
    public function update(Request $request, Machine $machine): RedirectResponse
    {
        $validated = $request->validate([
            'machine_code' => ['required', 'string', 'max:20', 'unique:machines,machine_code,' . $machine->id],
            'machine_name' => ['required', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:100'],
            'capacity_kg_day' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:ACTIVE,MAINTENANCE,INACTIVE'],
            'location' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ], [
            'machine_code.required' => 'Kode mesin wajib diisi.',
            'machine_code.unique' => 'Kode mesin sudah digunakan oleh unit lain.',
            'machine_name.required' => 'Nama mesin wajib diisi.',
            'capacity_kg_day.required' => 'Kapasitas produksi harian wajib diisi.',
            'capacity_kg_day.numeric' => 'Kapasitas produksi harus berupa angka.',
            'status.required' => 'Status mesin wajib dipilih.',
            'status.in' => 'Status mesin harus bernilai ACTIVE, MAINTENANCE, atau INACTIVE.',
        ]);

        $machine->update($validated);

        return redirect()->route('master.machines.index')
            ->with('success', "Data mesin {$machine->machine_code} berhasil diperbarui.");
    }

    /**
     * Aktifkan / Nonaktifkan (Activate / Deactivate) atau ubah status operasional mesin.
     */
    public function toggleStatus(Request $request, Machine $machine): RedirectResponse
    {
        if ($request->filled('new_status') && in_array($request->input('new_status'), ['ACTIVE', 'MAINTENANCE', 'INACTIVE'])) {
            $newStatus = $request->input('new_status');
        } else {
            // Default toggle: ACTIVE -> INACTIVE, lainnya -> ACTIVE
            $newStatus = $machine->status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';
        }

        $machine->update(['status' => $newStatus]);

        return redirect()->route('master.machines.index')
            ->with('success', "Status operasional mesin {$machine->machine_code} berhasil diubah menjadi {$newStatus}.");
    }

    /**
     * Hapus mesin dengan aturan integritas bisnis:
     * DILARANG menghapus mesin yang sudah memiliki riwayat produksi (production rolls).
     */
    public function destroy(Machine $machine): RedirectResponse
    {
        // Business Rule: Jangan menghapus machine yang sudah memiliki production history
        if ($machine->hasProductionHistory()) {
            return redirect()->route('master.machines.index')
                ->with('error', "Mesin {$machine->machine_code} ({$machine->machine_name}) telah memiliki catatan riwayat produksi rajut (production rolls) dan TIDAK DAPAT dihapus. Silakan nonaktifkan (status INACTIVE).");
        }

        $code = $machine->machine_code;
        $machine->delete();

        return redirect()->route('master.machines.index')
            ->with('success', "Mesin {$code} berhasil dihapus dari sistem.");
    }
}
