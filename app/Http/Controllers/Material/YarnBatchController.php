<?php

namespace App\Http\Controllers\Material;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Yarn;
use App\Models\YarnBatch;
use App\Models\YarnMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class YarnBatchController extends Controller
{
    /**
     * Menampilkan daftar Batch Penerimaan Benang & Saldo Stok (Material Balance).
     */
    public function index(Request $request): View
    {
        $query = YarnBatch::with(['customer', 'order', 'yarn', 'receiver']);

        // 1. Pencarian (Batch Number, No. Surat Jalan / Dokumen, Catatan, Customer, Benang)
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('batch_number', 'LIKE', "%{$search}%")
                    ->orWhere('document_number', 'LIKE', "%{$search}%")
                    ->orWhere('notes', 'LIKE', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('customer_name', 'LIKE', "%{$search}%")
                            ->orWhere('customer_code', 'LIKE', "%{$search}%");
                    })
                    ->orWhereHas('yarn', function ($yq) use ($search) {
                        $yq->where('yarn_name', 'LIKE', "%{$search}%")
                            ->orWhere('yarn_code', 'LIKE', "%{$search}%");
                    });
            });
        }

        // 2. Filter Customer
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->input('customer_id'));
        }

        // 3. Filter Master Benang
        if ($request->filled('yarn_id')) {
            $query->where('yarn_id', $request->input('yarn_id'));
        }

        // 4. Filter Status
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $batches = $query->orderBy('created_at', 'desc')->paginate(12)->withQueryString();

        // Rekapitulasi Material Balance Keseluruhan
        $totalReceived = (float) YarnBatch::sum('received_weight_kg');
        $totalRemaining = (float) YarnBatch::sum('remaining_weight_kg');
        $totalUsed = max(0.0, round($totalReceived - $totalRemaining, 3));

        $stats = [
            'total_batches' => YarnBatch::count(),
            'available_batches' => YarnBatch::where('status', YarnBatch::STATUS_AVAILABLE)->count(),
            'in_use_batches' => YarnBatch::where('status', YarnBatch::STATUS_IN_USE)->count(),
            'depleted_batches' => YarnBatch::where('status', YarnBatch::STATUS_DEPLETED)->count(),
            'received_weight_kg' => $totalReceived,
            'used_weight_kg' => $totalUsed,
            'remaining_weight_kg' => $totalRemaining,
        ];

        $customers = Customer::orderBy('customer_name')->get(['id', 'customer_code', 'customer_name']);
        $yarns = Yarn::orderBy('yarn_name')->get(['id', 'yarn_code', 'yarn_name']);
        $statuses = YarnBatch::STATUS_LABELS;

        return view('material.batches.index', compact('batches', 'stats', 'customers', 'yarns', 'statuses'));
    }

    /**
     * Menampilkan form penerimaan benang baru (Yarn Receipt).
     */
    public function create(Request $request): View
    {
        $prospectiveBatchNumber = YarnBatch::generateBatchNumber();
        $customers = Customer::where('status', 'ACTIVE')->orderBy('customer_name')->get();
        $yarns = Yarn::where('status', 'ACTIVE')->orderBy('yarn_name')->get();

        // Jika customer_id diteruskan dari query
        $selectedCustomerId = $request->query('customer_id');
        $selectedOrderId = $request->query('order_id');

        $orders = collect();
        if ($selectedCustomerId) {
            $orders = Order::where('customer_id', $selectedCustomerId)
                ->whereNotIn('status', [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED])
                ->orderBy('created_at', 'desc')
                ->get(['id', 'order_number', 'order_date', 'status']);
        }

        return view('material.batches.create', compact(
            'prospectiveBatchNumber',
            'customers',
            'yarns',
            'orders',
            'selectedCustomerId',
            'selectedOrderId'
        ));
    }

    /**
     * Menyimpan data penerimaan benang baru dan membuat mutasi RECEIPT.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'yarn_id' => ['required', 'exists:yarns,id'],
            'order_id' => ['nullable', 'exists:orders,id'],
            'order_item_id' => ['nullable', 'exists:order_items,id'],
            'received_date' => ['required', 'date'],
            'received_weight_kg' => ['required', 'numeric', 'gt:0'],
            'document_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'customer_id.required' => 'Customer pengirim benang wajib dipilih.',
            'yarn_id.required' => 'Jenis master benang wajib dipilih.',
            'received_weight_kg.required' => 'Berat benang yang diterima (kg) wajib diisi.',
            'received_weight_kg.gt' => 'Berat benang yang diterima harus lebih besar dari 0.',
        ]);

        return DB::transaction(function () use ($validated) {
            $batchNumber = YarnBatch::generateBatchNumber();
            $weight = (float) $validated['received_weight_kg'];

            // 1. Buat Batch Benang Baru
            $batch = YarnBatch::create([
                'batch_number' => $batchNumber,
                'customer_id' => $validated['customer_id'],
                'yarn_id' => $validated['yarn_id'],
                'order_id' => !empty($validated['order_id']) ? $validated['order_id'] : null,
                'order_item_id' => !empty($validated['order_item_id']) ? $validated['order_item_id'] : null,
                'received_date' => $validated['received_date'],
                'received_weight_kg' => $weight,
                'remaining_weight_kg' => $weight, // Awalnya remaining = received
                'status' => YarnBatch::STATUS_AVAILABLE,
                'received_by' => Auth::id(),
                'document_number' => $validated['document_number'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            // 2. Catat Mutasi Masuk Pertama (RECEIPT)
            YarnMovement::create([
                'yarn_batch_id' => $batch->id,
                'movement_type' => YarnMovement::TYPE_RECEIPT,
                'movement_date' => now(),
                'quantity_kg' => $weight,
                'reference_type' => 'RECEIPT',
                'reference_id' => $batch->id,
                'notes' => "Penerimaan awal pasokan benang batch {$batch->batch_number}" . 
                    ($batch->document_number ? " (No. SJ: {$batch->document_number})" : ""),
                'created_by' => Auth::id(),
            ]);

            return redirect()->route('material.batches.show', $batch)
                ->with('success', "Penerimaan benang berhasil didaftarkan dengan Nomor Batch {$batch->batch_number}!");
        });
    }

    /**
     * Menampilkan detail batch benang, saldo material, dan riwayat mutasi (Material History).
     */
    public function show(YarnBatch $batch): View
    {
        $batch->load([
            'customer',
            'order',
            'orderItem.grammage',
            'yarn',
            'receiver',
            'movements.creator'
        ]);

        return view('material.batches.show', compact('batch'));
    }

    /**
     * Menghapus batch benang (Hanya jika belum ada pemakaian atau mutasi produksi).
     */
    public function destroy(YarnBatch $batch): RedirectResponse
    {
        if (! $batch->canBeDeleted()) {
            return back()->with('error', "Batch {$batch->batch_number} tidak dapat dihapus karena sudah memiliki histori pemakaian atau keterikatan transaksi produksi.");
        }

        return DB::transaction(function () use ($batch) {
            $batchNumber = $batch->batch_number;
            $batch->movements()->delete();
            $batch->delete();

            return redirect()->route('material.batches.index')
                ->with('success', "Batch {$batchNumber} dan riwayat penerimaannya berhasil dihapus.");
        });
    }

    /**
     * Menampilkan ringkasan Saldo Material (Material Balance) per jenis benang dan per customer.
     */
    public function balance(): View
    {
        // Saldo per Jenis Benang
        $yarns = Yarn::with(['batches'])->get()->map(function ($yarn) {
            $received = (float) $yarn->batches->sum('received_weight_kg');
            $remaining = (float) $yarn->batches->sum('remaining_weight_kg');
            $used = max(0.0, round($received - $remaining, 3));
            $batchCount = $yarn->batches->count();
            $activeBatchCount = $yarn->batches->where('status', YarnBatch::STATUS_AVAILABLE)->count();

            return (object) [
                'id' => $yarn->id,
                'yarn_code' => $yarn->yarn_code,
                'yarn_name' => $yarn->yarn_name,
                'brand' => $yarn->brand,
                'yarn_type' => $yarn->yarn_type,
                'unit' => $yarn->unit,
                'status' => $yarn->status,
                'batch_count' => $batchCount,
                'active_batch_count' => $activeBatchCount,
                'received_weight_kg' => $received,
                'used_weight_kg' => $used,
                'remaining_weight_kg' => $remaining,
            ];
        });

        // Rekapitulasi Global
        $totalReceived = (float) YarnBatch::sum('received_weight_kg');
        $totalRemaining = (float) YarnBatch::sum('remaining_weight_kg');
        $totalUsed = max(0.0, round($totalReceived - $totalRemaining, 3));

        $stats = [
            'total_yarns' => Yarn::count(),
            'total_batches' => YarnBatch::count(),
            'received_weight_kg' => $totalReceived,
            'used_weight_kg' => $totalUsed,
            'remaining_weight_kg' => $totalRemaining,
        ];

        return view('material.balance.index', compact('yarns', 'stats'));
    }

    /**
     * API: Ambil daftar Order milik Customer tertentu untuk dynamic select.
     */
    public function getCustomerOrders(Customer $customer): JsonResponse
    {
        $orders = Order::where('customer_id', $customer->id)
            ->whereNotIn('status', [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED])
            ->orderBy('created_at', 'desc')
            ->get(['id', 'order_number', 'order_date', 'status']);

        return response()->json($orders);
    }

    /**
     * API: Ambil daftar Items dari Order tertentu untuk dynamic select.
     */
    public function getOrderItems(Order $order): JsonResponse
    {
        $items = $order->items()->with(['grammage', 'yarn'])->get()->map(function ($item) {
            return [
                'id' => $item->id,
                'item_number' => $item->item_number,
                'grammage_name' => ($item->grammage?->value_gram ?? 0) . ' gr (' . ($item->grammage?->grammage_code ?? '-') . ')',
                'yarn_id' => $item->yarn_id,
                'yarn_name' => $item->yarn ? ($item->yarn->yarn_code . ' - ' . $item->yarn->yarn_name) : 'Bebas / Standar',
                'target_kg' => (float) $item->target_kg,
            ];
        });

        return response()->json($items);
    }
}
