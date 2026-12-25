<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Yarn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class YarnController extends Controller
{
    public function index(Request $request): View
    {
        $query = Yarn::query();

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('yarn_code', 'like', "%{$search}%")
                  ->orWhere('yarn_name', 'like', "%{$search}%")
                  ->orWhere('brand', 'like', "%{$search}%")
                  ->orWhere('yarn_type', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $yarns = $query->orderBy('yarn_name')->paginate(10)->withQueryString();

        $stats = [
            'total' => Yarn::count(),
            'active' => Yarn::where('status', 'ACTIVE')->count(),
            'inactive' => Yarn::where('status', 'INACTIVE')->count(),
        ];

        return view('master.yarns.index', compact('yarns', 'stats'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'yarn_code' => ['required', 'string', 'max:30', 'unique:yarns,yarn_code'],
            'yarn_name' => ['required', 'string', 'max:150'],
            'brand' => ['nullable', 'string', 'max:100'],
            'yarn_type' => ['nullable', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:20'],
            'status' => ['required', 'in:ACTIVE,INACTIVE'],
            'notes' => ['nullable', 'string'],
        ]);

        Yarn::create($validated);

        return redirect()->route('master.yarns.index')
            ->with('success', 'Master jenis benang baru berhasil ditambahkan.');
    }

    public function update(Request $request, Yarn $yarn): RedirectResponse
    {
        $validated = $request->validate([
            'yarn_code' => ['required', 'string', 'max:30', 'unique:yarns,yarn_code,' . $yarn->id],
            'yarn_name' => ['required', 'string', 'max:150'],
            'brand' => ['nullable', 'string', 'max:100'],
            'yarn_type' => ['nullable', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:20'],
            'status' => ['required', 'in:ACTIVE,INACTIVE'],
            'notes' => ['nullable', 'string'],
        ]);

        $yarn->update($validated);

        return redirect()->route('master.yarns.index')
            ->with('success', "Data benang {$yarn->yarn_name} berhasil diperbarui.");
    }

    public function destroy(Yarn $yarn): RedirectResponse
    {
        $hasBatches = DB::table('yarn_batches')->where('yarn_id', $yarn->id)->exists();
        if ($hasBatches) {
            return redirect()->route('master.yarns.index')
                ->with('error', "Benang {$yarn->yarn_name} telah tercatat di penerimaan lot benang (yarn batch) dan tidak dapat dihapus. Silakan ubah status menjadi INACTIVE.");
        }

        $yarn->delete();

        return redirect()->route('master.yarns.index')
            ->with('success', "Benang {$yarn->yarn_name} berhasil dihapus.");
    }
}
