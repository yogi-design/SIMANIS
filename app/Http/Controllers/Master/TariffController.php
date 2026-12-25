<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Grammage;
use App\Models\Tariff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TariffController extends Controller
{
    public function index(Request $request): View
    {
        $query = Tariff::with(['customer', 'grammage']);

        if ($request->filled('customer_id')) {
            $custId = $request->input('customer_id');
            if ($custId === 'default') {
                $query->whereNull('customer_id');
            } elseif ($custId === 'special') {
                $query->whereNotNull('customer_id');
            } else {
                $query->where('customer_id', $custId);
            }
        }

        if ($request->filled('grammage_id')) {
            $query->where('grammage_id', $request->input('grammage_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $tariffs = $query->orderByDesc('effective_date')->paginate(10)->withQueryString();

        $stats = [
            'total' => Tariff::count(),
            'active' => Tariff::where('status', 'ACTIVE')->count(),
            'inactive' => Tariff::where('status', 'INACTIVE')->count(),
            'default' => Tariff::whereNull('customer_id')->where('status', 'ACTIVE')->count(),
            'special' => Tariff::whereNotNull('customer_id')->where('status', 'ACTIVE')->count(),
        ];

        $customers = Customer::where('status', 'ACTIVE')->orderBy('customer_name')->get();
        $grammages = Grammage::where('status', 'ACTIVE')->orderBy('value_gram')->get();

        return view('master.tariffs.index', compact('tariffs', 'stats', 'customers', 'grammages'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'grammage_id' => ['required', 'exists:grammages,id'],
            'tariff_per_kg' => ['required', 'numeric', 'min:0'],
            'effective_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:effective_date'],
            'status' => ['required', 'in:ACTIVE,INACTIVE'],
            'notes' => ['nullable', 'string'],
        ]);

        // Jika customer_id kosong, pastikan tersimpan sebagai null (Tarif Default)
        $validated['customer_id'] = $request->filled('customer_id') ? $request->input('customer_id') : null;

        $tariff = Tariff::create($validated);

        $typeLabel = $tariff->isDefault() ? 'Tarif Default (Umum)' : 'Tarif Khusus Pelanggan';

        return redirect()->route('master.tariffs.index')
            ->with('success', "{$typeLabel} baru berhasil ditetapkan (Rp " . number_format($tariff->tariff_per_kg, 0, ',', '.') . "/kg).");
    }

    public function update(Request $request, Tariff $tariff): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'grammage_id' => ['required', 'exists:grammages,id'],
            'tariff_per_kg' => ['required', 'numeric', 'min:0'],
            'effective_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:effective_date'],
            'status' => ['required', 'in:ACTIVE,INACTIVE'],
            'notes' => ['nullable', 'string'],
        ]);

        $validated['customer_id'] = $request->filled('customer_id') ? $request->input('customer_id') : null;

        $tariff->update($validated);

        $typeLabel = $tariff->isDefault() ? 'Tarif Default (Umum)' : 'Tarif Khusus Pelanggan';

        return redirect()->route('master.tariffs.index')
            ->with('success', "{$typeLabel} berhasil diperbarui.");
    }

    public function destroy(Tariff $tariff): RedirectResponse
    {
        $hasContractDetails = DB::table('contract_bon_details')->where('tariff_per_kg', $tariff->tariff_per_kg)->exists();
        if ($hasContractDetails) {
            return redirect()->route('master.tariffs.index')
                ->with('error', "Tarif maklon telah digunakan dalam pembukuan kontrabon. Silakan ubah status menjadi INACTIVE.");
        }

        $tariff->delete();

        return redirect()->route('master.tariffs.index')
            ->with('success', "Tarif maklon berhasil dihapus.");
    }
}
