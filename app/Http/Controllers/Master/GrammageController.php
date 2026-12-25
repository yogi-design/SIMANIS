<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Grammage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GrammageController extends Controller
{
    public function index(Request $request): View
    {
        $query = Grammage::query();

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('grammage_code', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $grammages = $query->orderBy('value_gram')->paginate(10)->withQueryString();

        $stats = [
            'total' => Grammage::count(),
            'active' => Grammage::where('status', 'ACTIVE')->count(),
            'inactive' => Grammage::where('status', 'INACTIVE')->count(),
        ];

        return view('master.grammages.index', compact('grammages', 'stats'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'grammage_code' => ['required', 'string', 'max:20', 'unique:grammages,grammage_code'],
            'value_gram' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:150'],
            'status' => ['required', 'in:ACTIVE,INACTIVE'],
        ]);

        Grammage::create($validated);

        return redirect()->route('master.grammages.index')
            ->with('success', 'Data gramasi kain baru berhasil ditambahkan.');
    }

    public function update(Request $request, Grammage $grammage): RedirectResponse
    {
        $validated = $request->validate([
            'grammage_code' => ['required', 'string', 'max:20', 'unique:grammages,grammage_code,' . $grammage->id],
            'value_gram' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:150'],
            'status' => ['required', 'in:ACTIVE,INACTIVE'],
        ]);

        $grammage->update($validated);

        return redirect()->route('master.grammages.index')
            ->with('success', "Data gramasi {$grammage->grammage_code} berhasil diperbarui.");
    }

    public function destroy(Grammage $grammage): RedirectResponse
    {
        $hasOrderItems = DB::table('order_items')->where('grammage_id', $grammage->id)->exists();
        $hasTariffs = DB::table('tariffs')->where('grammage_id', $grammage->id)->exists();

        if ($hasOrderItems || $hasTariffs) {
            return redirect()->route('master.grammages.index')
                ->with('error', "Gramasi {$grammage->grammage_code} telah terhubung ke order atau tarif. Silakan ubah status menjadi INACTIVE.");
        }

        $grammage->delete();

        return redirect()->route('master.grammages.index')
            ->with('success', "Gramasi {$grammage->grammage_code} berhasil dihapus.");
    }
}
