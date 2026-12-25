<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerController extends Controller
{
    /**
     * Tampilkan daftar customer dengan fitur search, filter status, dan pagination.
     */
    public function index(Request $request): View
    {
        $query = Customer::query();

        // Fitur Pencarian (customer_code, customer_name, phone, email, address)
        if ($request->filled('q')) {
            $search = trim($request->input('q'));
            $query->where(function ($q) use ($search) {
                $q->where('customer_code', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        // Fitur Filter Status (ACTIVE / INACTIVE)
        if ($request->filled('status') && in_array($request->input('status'), ['ACTIVE', 'INACTIVE'])) {
            $query->where('status', $request->input('status'));
        }

        // Urutkan berdasarkan nama customer dan lakukan paginasi
        $customers = $query->orderBy('customer_name')->paginate(10)->withQueryString();

        // Hitung statistik ringkas untuk overview kartu control center
        $stats = [
            'total' => Customer::count(),
            'active' => Customer::where('status', 'ACTIVE')->count(),
            'inactive' => Customer::where('status', 'INACTIVE')->count(),
        ];

        return view('master.customers.index', compact('customers', 'stats'));
    }

    /**
     * Tampilkan data detail customer untuk View Customer Modal / API.
     */
    public function show(Customer $customer, Request $request): JsonResponse|View
    {
        $ordersCount = DB::table('orders')->where('customer_id', $customer->id)->count();
        $tariffsCount = $customer->tariffs()->count();
        $deliveriesCount = DB::table('deliveries')->where('customer_id', $customer->id)->count();

        $data = [
            'id' => $customer->id,
            'customer_code' => $customer->customer_code,
            'customer_name' => $customer->customer_name,
            'address' => $customer->address ?: '-',
            'phone' => $customer->phone ?: '-',
            'email' => $customer->email ?: '-',
            'status' => $customer->status,
            'notes' => $customer->notes ?: '-',
            'created_at' => $customer->created_at ? $customer->created_at->format('d M Y H:i') : '-',
            'updated_at' => $customer->updated_at ? $customer->updated_at->format('d M Y H:i') : '-',
            'metrics' => [
                'orders_count' => $ordersCount,
                'tariffs_count' => $tariffsCount,
                'deliveries_count' => $deliveriesCount,
                'has_transactions' => ($ordersCount > 0 || $tariffsCount > 0 || $deliveriesCount > 0),
            ]
        ];

        if ($request->wantsJson()) {
            return response()->json($data);
        }

        return view('master.customers.show', compact('customer', 'data'));
    }

    /**
     * Simpan data customer baru dengan validasi server-side.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_code' => ['required', 'string', 'max:30', 'unique:customers,customer_code'],
            'customer_name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'status' => ['required', 'in:ACTIVE,INACTIVE'],
            'notes' => ['nullable', 'string'],
        ], [
            'customer_code.required' => 'Kode customer wajib diisi.',
            'customer_code.unique' => 'Kode customer sudah digunakan, mohon gunakan kode lain.',
            'customer_name.required' => 'Nama customer wajib diisi.',
            'status.required' => 'Status customer wajib dipilih.',
            'status.in' => 'Status customer harus bernilai ACTIVE atau INACTIVE.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $customer = Customer::create($validated);

        return redirect()->route('master.customers.index')
            ->with('success', "Customer {$customer->customer_name} ({$customer->customer_code}) berhasil ditambahkan.");
    }

    /**
     * Perbarui data customer dengan validasi server-side.
     */
    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validate([
            'customer_code' => ['required', 'string', 'max:30', 'unique:customers,customer_code,' . $customer->id],
            'customer_name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'status' => ['required', 'in:ACTIVE,INACTIVE'],
            'notes' => ['nullable', 'string'],
        ], [
            'customer_code.required' => 'Kode customer wajib diisi.',
            'customer_code.unique' => 'Kode customer sudah digunakan customer lain.',
            'customer_name.required' => 'Nama customer wajib diisi.',
            'status.required' => 'Status customer wajib dipilih.',
            'status.in' => 'Status customer harus bernilai ACTIVE atau INACTIVE.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $customer->update($validated);

        return redirect()->route('master.customers.index')
            ->with('success', "Data customer {$customer->customer_name} berhasil diperbarui.");
    }

    /**
     * Aktifkan / Nonaktifkan (Activate / Deactivate) customer secara soft melalui field status.
     */
    public function toggleStatus(Customer $customer): RedirectResponse
    {
        $newStatus = $customer->status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';
        $customer->update(['status' => $newStatus]);

        $statusLabel = $newStatus === 'ACTIVE' ? 'diaktifkan kembali' : 'dinonaktifkan (Deactivated)';

        return redirect()->route('master.customers.index')
            ->with('success', "Status customer {$customer->customer_name} berhasil {$statusLabel}.");
    }

    /**
     * Hapus customer dengan aturan integritas bisnis:
     * Dilarang hard delete customer yang sudah memiliki order atau transaksi apapun.
     */
    public function destroy(Customer $customer): RedirectResponse
    {
        // Aturan Bisnis: Cek apakah customer sudah memiliki transaksi/order
        if ($customer->hasTransactions()) {
            return redirect()->route('master.customers.index')
                ->with('error', "Customer {$customer->customer_name} telah memiliki riwayat pesanan/transaksi dan TIDAK DAPAT dihapus demi integritas data audit. Silakan gunakan fitur Nonaktifkan (Deactivate).");
        }

        $customerName = $customer->customer_name;
        $customer->delete();

        return redirect()->route('master.customers.index')
            ->with('success', "Customer {$customerName} berhasil dihapus dari sistem.");
    }
}
