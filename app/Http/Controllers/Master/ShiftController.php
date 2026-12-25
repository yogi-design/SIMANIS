<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(Request $request): View
    {
        $query = Shift::query();

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('shift_code', 'like', "%{$search}%")
                  ->orWhere('shift_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $shifts = $query->orderBy('shift_code')->paginate(10)->withQueryString();

        $stats = [
            'total' => Shift::count(),
            'active' => Shift::where('status', 'ACTIVE')->count(),
            'inactive' => Shift::where('status', 'INACTIVE')->count(),
        ];

        return view('master.shifts.index', compact('shifts', 'stats'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shift_code' => ['required', 'string', 'max:20', 'unique:shifts,shift_code'],
            'shift_name' => ['required', 'string', 'max:100'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'status' => ['required', 'in:ACTIVE,INACTIVE'],
            'notes' => ['nullable', 'string'],
        ]);

        Shift::create($validated);

        return redirect()->route('master.shifts.index')
            ->with('success', 'Data shift baru berhasil ditambahkan.');
    }

    public function update(Request $request, Shift $shift): RedirectResponse
    {
        $validated = $request->validate([
            'shift_code' => ['required', 'string', 'max:20', 'unique:shifts,shift_code,' . $shift->id],
            'shift_name' => ['required', 'string', 'max:100'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'status' => ['required', 'in:ACTIVE,INACTIVE'],
            'notes' => ['nullable', 'string'],
        ]);

        $shift->update($validated);

        return redirect()->route('master.shifts.index')
            ->with('success', "Data shift {$shift->shift_name} berhasil diperbarui.");
    }

    public function destroy(Shift $shift): RedirectResponse
    {
        $hasRolls = DB::table('production_rolls')->where('shift_id', $shift->id)->exists();
        if ($hasRolls) {
            return redirect()->route('master.shifts.index')
                ->with('error', "Shift {$shift->shift_name} terhubung ke data produksi dan tidak dapat dihapus. Silakan ubah status menjadi INACTIVE.");
        }

        $shift->delete();

        return redirect()->route('master.shifts.index')
            ->with('success', "Shift {$shift->shift_name} berhasil dihapus.");
    }
}
