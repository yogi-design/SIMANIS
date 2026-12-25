<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Grammage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Tariff;
use App\Models\Yarn;
use App\Models\YarnBatch;
use App\Models\YarnMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * Menampilkan daftar order maklon dengan filter & pencarian.
     */
    public function index(Request $request): View
    {
        $query = Order::with(['customer', 'creator', 'approver', 'items.grammage', 'items.yarn']);

        // 1. Pencarian (Nomor Order, Nama Customer, Catatan)
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'LIKE', "%{$search}%")
                    ->orWhere('notes', 'LIKE', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('customer_name', 'LIKE', "%{$search}%")
                            ->orWhere('customer_code', 'LIKE', "%{$search}%");
                    });
            });
        }

        // 2. Filter Customer
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->input('customer_id'));
        }

        // 3. Filter Status
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // Urutkan terbaru berdasarkan order_date dan id
        $orders = $query->orderBy('created_at', 'desc')->paginate(12)->withQueryString();

        // Data Ringkasan untuk Kartu Statistik
        $stats = [
            'total' => Order::count(),
            'draft' => Order::where('status', Order::STATUS_DRAFT)->count(),
            'active' => Order::whereIn('status', [
                Order::STATUS_CONFIRMED,
                Order::STATUS_PLANNED,
                Order::STATUS_IN_PRODUCTION,
                Order::STATUS_QC,
                Order::STATUS_READY_TO_SHIP,
            ])->count(),
            'completed' => Order::where('status', Order::STATUS_COMPLETED)->count(),
        ];

        // Master data untuk dropdown filter
        $customers = Customer::orderBy('customer_name')->get(['id', 'customer_code', 'customer_name']);
        $statuses = Order::STATUS_LABELS;

        return view('orders.index', compact('orders', 'stats', 'customers', 'statuses'));
    }

    /**
     * Menampilkan form pembuatan Order baru beserta repeater item.
     */
    public function create(): View
    {
        $prospectiveOrderNumber = Order::generateOrderNumber();
        $customers = Customer::where('status', 'ACTIVE')->orderBy('customer_name')->get();
        $grammages = Grammage::where('status', 'ACTIVE')->orderBy('value_gram')->get();
        $yarns = Yarn::where('status', 'ACTIVE')->orderBy('yarn_code')->get();

        // Preload active tariffs untuk mapping instan di JavaScript frontend
        $activeTariffs = Tariff::where('status', 'ACTIVE')
            ->get(['id', 'customer_id', 'grammage_id', 'tariff_per_kg']);

        $prospectiveBatchNumber = YarnBatch::generateBatchNumber();

        return view('orders.create', compact(
            'prospectiveOrderNumber',
            'prospectiveBatchNumber',
            'customers',
            'grammages',
            'yarns',
            'activeTariffs'
        ));
    }

    /**
     * Menyimpan Order baru beserta snapshot tariff per item.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'order_date' => ['required', 'date'],
            'deadline' => ['nullable', 'date', 'after_or_equal:order_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'status_action' => ['nullable', 'in:draft,confirm'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.grammage_id' => ['required', 'exists:grammages,id'],
            'items.*.yarn_id' => ['nullable', 'exists:yarns,id'],
            'items.*.target_kg' => ['required', 'numeric', 'gt:0'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
            // Opsional: Penerimaan Benang Bersamaan (Mitigasi Order + Yarn Receipt dalam 1 form)
            'include_yarn_receipt' => ['nullable', 'boolean'],
            'yarn_receipts' => ['exclude_unless:include_yarn_receipt,1', 'required', 'array', 'min:1'],
            'yarn_receipts.*.yarn_id' => ['exclude_unless:include_yarn_receipt,1', 'required', 'exists:yarns,id'],
            'yarn_receipts.*.received_date' => ['exclude_unless:include_yarn_receipt,1', 'required', 'date'],
            'yarn_receipts.*.received_weight_kg' => ['exclude_unless:include_yarn_receipt,1', 'required', 'numeric', 'gt:0'],
            'yarn_receipts.*.document_number' => ['exclude_unless:include_yarn_receipt,1', 'nullable', 'string', 'max:100'],
            'yarn_receipts.*.order_item_index' => ['exclude_unless:include_yarn_receipt,1', 'nullable', 'integer', 'min:0'],
            'yarn_receipts.*.notes' => ['exclude_unless:include_yarn_receipt,1', 'nullable', 'string', 'max:1000'],
        ], [
            'items.required' => 'Minimal satu item order kain harus ditambahkan.',
            'items.min' => 'Minimal satu item order kain harus ditambahkan.',
            'items.*.grammage_id.required' => 'Gramasi wajib dipilih untuk setiap item.',
            'items.*.target_kg.required' => 'Target produksi (kg) wajib diisi.',
            'items.*.target_kg.gt' => 'Target produksi (kg) harus lebih besar dari 0.',
            'deadline.after_or_equal' => 'Tanggal deadline tidak boleh sebelum tanggal order.',
            'yarn_receipts.required' => 'Minimal satu penerimaan batch benang wajib diisi jika opsi penerimaan benang diaktifkan.',
            'yarn_receipts.*.yarn_id.required' => 'Jenis benang wajib dipilih untuk setiap penerimaan benang.',
            'yarn_receipts.*.received_date.required' => 'Tanggal terima benang wajib diisi.',
            'yarn_receipts.*.received_weight_kg.required' => 'Berat benang diterima (kg) wajib diisi.',
            'yarn_receipts.*.received_weight_kg.gt' => 'Berat benang diterima (kg) harus lebih besar dari 0.',
        ]);

        return DB::transaction(function () use ($validated, $request) {
            $orderNumber = Order::generateOrderNumber();
            $initialStatus = ($request->input('status_action') === 'confirm') 
                ? Order::STATUS_CONFIRMED 
                : Order::STATUS_DRAFT;

            $order = Order::create([
                'order_number' => $orderNumber,
                'customer_id' => $validated['customer_id'],
                'order_date' => $validated['order_date'],
                'deadline' => $validated['deadline'] ?? null,
                'status' => $initialStatus,
                'notes' => $validated['notes'] ?? null,
                'created_by' => Auth::id(),
                'approved_by' => null,
                'approved_at' => null,
            ]);

            // Buat Order Items dengan snapshot tarif dari master
            $itemSequence = 1;
            $createdItems = [];
            foreach ($validated['items'] as $itemData) {
                // Ambil snapshot tarif dari master tariffs (cek tarif khusus customer, fallback ke default umum)
                $tariff = Tariff::resolveTariff($order->customer_id, $itemData['grammage_id']);

                $tariffPerKg = $tariff ? (float) $tariff->tariff_per_kg : 0.00;
                $tariffId = $tariff ? $tariff->id : null;

                $createdItems[] = $order->items()->create([
                    'item_number' => $itemSequence++,
                    'grammage_id' => $itemData['grammage_id'],
                    'yarn_id' => !empty($itemData['yarn_id']) ? $itemData['yarn_id'] : null,
                    'tariff_id' => $tariffId,
                    'target_kg' => $itemData['target_kg'],
                    'tariff_per_kg' => $tariffPerKg,
                    'status' => 'OPEN',
                    'notes' => $itemData['notes'] ?? null,
                ]);
            }

            // Opsional: Catat Penerimaan Benang Bersamaan (YarnBatch + YarnMovement RECEIPT)
            $createdBatchesCount = 0;
            if ($request->boolean('include_yarn_receipt') && !empty($validated['yarn_receipts'])) {
                foreach ($validated['yarn_receipts'] as $receipt) {
                    $batchNumber = YarnBatch::generateBatchNumber();
                    $weight = (float) $receipt['received_weight_kg'];
                    $linkedItem = (isset($receipt['order_item_index']) && $receipt['order_item_index'] !== '' && isset($createdItems[(int) $receipt['order_item_index']]))
                        ? $createdItems[(int) $receipt['order_item_index']]
                        : null;

                    $batch = YarnBatch::create([
                        'batch_number' => $batchNumber,
                        'customer_id' => $order->customer_id,
                        'yarn_id' => $receipt['yarn_id'],
                        'order_id' => $order->id,
                        'order_item_id' => $linkedItem?->id,
                        'received_date' => $receipt['received_date'],
                        'received_weight_kg' => $weight,
                        'remaining_weight_kg' => $weight,
                        'status' => YarnBatch::STATUS_AVAILABLE,
                        'received_by' => Auth::id(),
                        'document_number' => $receipt['document_number'] ?? null,
                        'notes' => $receipt['notes'] ?? "Penerimaan benang bersamaan saat pembuatan order {$order->order_number}",
                    ]);

                    YarnMovement::create([
                        'yarn_batch_id' => $batch->id,
                        'movement_type' => YarnMovement::TYPE_RECEIPT,
                        'movement_date' => now(),
                        'quantity_kg' => $weight,
                        'reference_type' => 'RECEIPT',
                        'reference_id' => $batch->id,
                        'notes' => "Penerimaan awal batch {$batch->batch_number} bersamaan dengan Order {$order->order_number}" .
                            ($batch->document_number ? " (No. SJ: {$batch->document_number})" : ''),
                        'created_by' => Auth::id(),
                    ]);

                    $createdBatchesCount++;
                }
            }

            // Catat audit log CREATE atau CONFIRM
            \App\Models\AuditLog::record(
                action: ($initialStatus === Order::STATUS_CONFIRMED) ? \App\Models\AuditLog::ACTION_CONFIRM : \App\Models\AuditLog::ACTION_CREATE,
                tableName: 'orders',
                recordId: $order->id,
                oldValues: null,
                newValues: [
                    'order_number' => $order->order_number,
                    'customer_id' => $order->customer_id,
                    'status' => $order->status,
                    'order_date' => $order->order_date,
                    'items_count' => count($validated['items']),
                    'yarn_batches_count' => $createdBatchesCount,
                ],
                reason: ($initialStatus === Order::STATUS_CONFIRMED) ? 'Pembuatan order baru langsung konfirmasi' : 'Pembuatan draft order baru'
            );

            $msg = ($initialStatus === Order::STATUS_CONFIRMED)
                ? "Order {$order->order_number} berhasil dibuat dan dikonfirmasi!"
                : "Order {$order->order_number} berhasil disimpan sebagai DRAFT.";

            if ($createdBatchesCount > 0) {
                $msg .= " Sekaligus mencatat {$createdBatchesCount} batch penerimaan benang.";
            }

            return redirect()->route('orders.show', $order)->with('success', $msg);
        });
    }

    /**
     * Menampilkan detail order, status workflow timeline, items, dan progres.
     */
    public function show(Order $order): View
    {
        $order->load(['customer', 'creator', 'approver', 'items.grammage', 'items.yarn', 'items.tariff', 'yarnBatches.yarn', 'yarnBatches.receiver']);

        return view('orders.show', compact('order'));
    }

    /**
     * Menampilkan form edit order (Hanya untuk order berstatus DRAFT).
     */
    public function edit(Order $order): View|RedirectResponse
    {
        if (! $order->canBeEdited()) {
            return redirect()->route('orders.show', $order)
                ->with('error', "Order {$order->order_number} tidak dapat diubah karena status saat ini adalah {$order->status}. Hanya order DRAFT yang dapat diedit.");
        }

        $order->load(['items.grammage', 'items.yarn', 'items.tariff']);
        $customers = Customer::where('status', 'ACTIVE')->orWhere('id', $order->customer_id)->orderBy('customer_name')->get();
        $grammages = Grammage::where('status', 'ACTIVE')->orderBy('value_gram')->get();
        $yarns = Yarn::where('status', 'ACTIVE')->orderBy('yarn_code')->get();

        $activeTariffs = Tariff::where('status', 'ACTIVE')
            ->get(['id', 'customer_id', 'grammage_id', 'tariff_per_kg']);

        return view('orders.edit', compact(
            'order',
            'customers',
            'grammages',
            'yarns',
            'activeTariffs'
        ));
    }

    /**
     * Memperbarui order dan daftar item (Hanya untuk DRAFT).
     */
    public function update(Request $request, Order $order): RedirectResponse
    {
        if (! $order->canBeEdited()) {
            return redirect()->route('orders.show', $order)
                ->with('error', "Order {$order->order_number} tidak dapat diubah karena status bukan DRAFT.");
        }

        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'order_date' => ['required', 'date'],
            'deadline' => ['nullable', 'date', 'after_or_equal:order_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'status_action' => ['nullable', 'in:draft,confirm'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.grammage_id' => ['required', 'exists:grammages,id'],
            'items.*.yarn_id' => ['nullable', 'exists:yarns,id'],
            'items.*.target_kg' => ['required', 'numeric', 'gt:0'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ], [
            'items.required' => 'Minimal satu item order kain harus diisi.',
            'items.*.grammage_id.required' => 'Gramasi wajib dipilih untuk setiap item.',
            'items.*.target_kg.required' => 'Target produksi (kg) wajib diisi.',
            'deadline.after_or_equal' => 'Tanggal deadline tidak boleh sebelum tanggal order.',
        ]);

        return DB::transaction(function () use ($validated, $request, $order) {
            $oldStatus = $order->status;
            $newStatus = ($request->input('status_action') === 'confirm')
                ? Order::STATUS_CONFIRMED
                : Order::STATUS_DRAFT;

            $order->update([
                'customer_id' => $validated['customer_id'],
                'order_date' => $validated['order_date'],
                'deadline' => $validated['deadline'] ?? null,
                'status' => $newStatus,
                'notes' => $validated['notes'] ?? null,
            ]);

            // Hapus items lama dan buat ulang dengan snapshot tarif terbaru
            $order->items()->delete();

            $itemSequence = 1;
            foreach ($validated['items'] as $itemData) {
                $tariff = Tariff::resolveTariff($order->customer_id, $itemData['grammage_id']);

                $tariffPerKg = $tariff ? (float) $tariff->tariff_per_kg : 0.00;
                $tariffId = $tariff ? $tariff->id : null;

                $order->items()->create([
                    'item_number' => $itemSequence++,
                    'grammage_id' => $itemData['grammage_id'],
                    'yarn_id' => !empty($itemData['yarn_id']) ? $itemData['yarn_id'] : null,
                    'tariff_id' => $tariffId,
                    'target_kg' => $itemData['target_kg'],
                    'tariff_per_kg' => $tariffPerKg,
                    'status' => 'OPEN',
                    'notes' => $itemData['notes'] ?? null,
                ]);
            }

            // Audit Log: UPDATE
            \App\Models\AuditLog::record(
                action: ($newStatus === Order::STATUS_CONFIRMED) ? \App\Models\AuditLog::ACTION_CONFIRM : \App\Models\AuditLog::ACTION_UPDATE,
                tableName: 'orders',
                recordId: $order->id,
                oldValues: ['status' => $oldStatus, 'notes' => $order->getOriginal('notes')],
                newValues: ['status' => $order->status, 'notes' => $order->notes],
                reason: ($newStatus === Order::STATUS_CONFIRMED) ? 'Pembaruan dan konfirmasi order' : 'Pembaruan data draft order'
            );

            $msg = ($newStatus === Order::STATUS_CONFIRMED)
                ? "Order {$order->order_number} berhasil diperbarui dan dikonfirmasi!"
                : "Order {$order->order_number} berhasil diperbarui.";

            return redirect()->route('orders.show', $order)->with('success', $msg);
        });
    }

    /**
     * Konfirmasi order (DRAFT -> CONFIRMED).
     */
    public function confirm(Order $order): RedirectResponse
    {
        if (! $order->canBeConfirmed()) {
            return back()->with('error', "Order {$order->order_number} tidak dapat dikonfirmasi karena status saat ini adalah {$order->status}.");
        }

        $oldStatus = $order->status;
        $order->status = Order::STATUS_CONFIRMED;
        $order->save();

        // Audit Log: CONFIRM
        \App\Models\AuditLog::record(
            action: \App\Models\AuditLog::ACTION_CONFIRM,
            tableName: 'orders',
            recordId: $order->id,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => Order::STATUS_CONFIRMED],
            reason: 'Konfirmasi order siap diproses'
        );

        return back()->with('success', "Order {$order->order_number} berhasil dikonfirmasi (CONFIRMED) dan siap untuk proses approval / planning.");
    }

    /**
     * Menyetujui order (Approval oleh Supervisor / Owner / Admin).
     */
    public function approve(Order $order): RedirectResponse
    {
        if (! in_array(Auth::user()->role?->role_code, ['OWNER', 'SUPERVISOR', 'SUPERADMIN', 'ADMIN'])) {
            return back()->with('error', 'Anda tidak memiliki hak akses otoritas untuk menyetujui order ini.');
        }

        if (! $order->canBeApproved()) {
            return back()->with('error', "Order {$order->order_number} sudah disetujui sebelumnya atau tidak dalam status yang dapat di-approve.");
        }

        $oldStatus = $order->status;
        $order->approved_by = Auth::id();
        $order->approved_at = now();

        // Jika sebelumnya masih DRAFT, otomatis naikkan ke CONFIRMED
        if ($order->status === Order::STATUS_DRAFT) {
            $order->status = Order::STATUS_CONFIRMED;
        }

        $order->save();

        // Audit Log: APPROVE
        \App\Models\AuditLog::record(
            action: \App\Models\AuditLog::ACTION_APPROVE,
            tableName: 'orders',
            recordId: $order->id,
            oldValues: ['status' => $oldStatus, 'approved_by' => null],
            newValues: ['status' => $order->status, 'approved_by' => Auth::id()],
            reason: 'Persetujuan resmi order oleh pimpinan/supervisor'
        );

        return back()->with('success', "Order {$order->order_number} telah berhasil disetujui (APPROVED) oleh " . Auth::user()->username . ".");
    }

    /**
     * Memperbarui status tahapan workflow order.
     */
    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $allowedStatuses = array_keys(Order::STATUS_LABELS);

        $validated = $request->validate([
            'status' => ['required', 'in:' . implode(',', $allowedStatuses)],
        ]);

        $oldStatus = $order->status;
        $newStatus = $validated['status'];

        // Cek jika status diubah menjadi CANCELLED
        if ($newStatus === Order::STATUS_CANCELLED && $order->actual_production_kg > 0) {
            return back()->with('error', "Order {$order->order_number} tidak dapat dibatalkan karena sudah memiliki catatan produksi aktual.");
        }

        $order->status = $newStatus;
        $order->save();

        // Update status order_items jika order COMPLETED atau CANCELLED
        if ($newStatus === Order::STATUS_COMPLETED) {
            $order->items()->update(['status' => 'COMPLETED']);
        } elseif ($newStatus === Order::STATUS_CANCELLED) {
            $order->items()->update(['status' => 'CANCELLED']);
        }

        // Audit Log: UPDATE status
        \App\Models\AuditLog::record(
            action: \App\Models\AuditLog::ACTION_UPDATE,
            tableName: 'orders',
            recordId: $order->id,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $newStatus],
            reason: 'Pembaruan status workflow pesanan'
        );

        return back()->with('success', "Status Order {$order->order_number} berhasil diperbarui menjadi {$order->status_badge['label']}.");
    }

    /**
     * Menghapus draft order yang belum memiliki keterkaitan data transaksi.
     */
    public function destroy(Order $order): RedirectResponse
    {
        if (! $order->canBeDeleted()) {
            return back()->with('error', "Order {$order->order_number} tidak dapat dihapus karena status bukan DRAFT atau sudah memiliki data transaksi terkait.");
        }

        return DB::transaction(function () use ($order) {
            $orderId = $order->id;
            $orderNumber = $order->order_number;
            $oldData = [
                'order_number' => $orderNumber,
                'customer_id' => $order->customer_id,
                'status' => $order->status,
            ];

            $order->items()->delete();
            $order->delete();

            // Audit Log: DELETE
            \App\Models\AuditLog::record(
                action: \App\Models\AuditLog::ACTION_DELETE,
                tableName: 'orders',
                recordId: $orderId,
                oldValues: $oldData,
                newValues: null,
                reason: "Penghapusan draft order {$orderNumber}"
            );

            return redirect()->route('orders.index')->with('success', "Order {$orderNumber} berhasil dihapus.");
        });
    }

    /**
     * API Lookup Tarif aktif berdasarkan Customer dan Gramasi.
     * Menggunakan hierarki: Khusus Customer -> Fallback ke Tarif Default (Umum).
     */
    public function lookupTariff(Request $request): JsonResponse
    {
        $customerId = $request->query('customer_id');
        $grammageId = $request->query('grammage_id');

        if (! $grammageId) {
            return response()->json([
                'success' => false,
                'message' => 'Parameter grammage_id diperlukan.',
            ], 422);
        }

        $tariff = Tariff::resolveTariff($customerId ? (int) $customerId : null, (int) $grammageId);

        if ($tariff) {
            $isSpecial = $tariff->isSpecial();
            $customerName = $tariff->customer ? $tariff->customer->customer_name : null;
            $tariffLabel = $isSpecial
                ? "💎 Tarif Khusus Customer ({$customerName})"
                : "⭐ Tarif Standar Default (Umum)";

            return response()->json([
                'success' => true,
                'tariff_id' => $tariff->id,
                'tariff_per_kg' => (float) $tariff->tariff_per_kg,
                'formatted_tariff' => 'Rp ' . number_format($tariff->tariff_per_kg, 0, ',', '.'),
                'is_default' => $tariff->isDefault(),
                'is_special' => $isSpecial,
                'tariff_type' => $isSpecial ? 'special' : 'default',
                'tariff_label' => $tariffLabel,
            ]);
        }

        return response()->json([
            'success' => false,
            'tariff_id' => null,
            'tariff_per_kg' => 0.00,
            'formatted_tariff' => 'Rp 0',
            'is_default' => false,
            'is_special' => false,
            'tariff_type' => 'none',
            'tariff_label' => 'Belum ada tarif',
            'message' => 'Belum ada tarif aktif (khusus maupun default umum) di Master Tarif untuk gramasi ini.',
        ]);
    }
}
