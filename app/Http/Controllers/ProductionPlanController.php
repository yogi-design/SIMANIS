<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Machine;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductionPlan;
use App\Models\Shift;
use App\Models\YarnBatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductionPlanController extends Controller
{
    /**
     * Menampilkan daftar Rencana Produksi (Production Plans) & Jadwal per Tanggal.
     */
    public function index(Request $request): View
    {
        $query = ProductionPlan::with([
            'order.customer',
            'orderItem.grammage',
            'machine',
            'shift',
            'operator',
            'yarnBatch.yarn',
            'creator'
        ]);

        // 1. Filter Tanggal Perencanaan
        if ($request->filled('date')) {
            $query->whereDate('planned_date', $request->input('date'));
        }

        // 2. Filter Mesin
        if ($request->filled('machine_id')) {
            $query->where('machine_id', $request->input('machine_id'));
        }

        // 3. Filter Shift
        if ($request->filled('shift_id')) {
            $query->where('shift_id', $request->input('shift_id'));
        }

        // 4. Filter Status Planning
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // 5. Pencarian (Plan Number, Order Number, Customer, Mesin, Catatan)
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('plan_number', 'LIKE', "%{$search}%")
                    ->orWhere('notes', 'LIKE', "%{$search}%")
                    ->orWhereHas('order', function ($oq) use ($search) {
                        $oq->where('order_number', 'LIKE', "%{$search}%")
                            ->orWhereHas('customer', function ($cq) use ($search) {
                                $cq->where('customer_name', 'LIKE', "%{$search}%");
                            });
                    })
                    ->orWhereHas('machine', function ($mq) use ($search) {
                        $mq->where('machine_code', 'LIKE', "%{$search}%")
                            ->orWhere('machine_name', 'LIKE', "%{$search}%");
                    });
            });
        }

        $plans = $query->orderBy('planned_date', 'desc')
            ->orderBy('shift_id', 'asc')
            ->orderBy('machine_id', 'asc')
            ->paginate(12)
            ->withQueryString();

        // Data Ringkasan Statistik
        $stats = [
            'total_plans' => ProductionPlan::count(),
            'planned_count' => ProductionPlan::where('status', ProductionPlan::STATUS_PLANNED)->count(),
            'in_progress_count' => ProductionPlan::where('status', ProductionPlan::STATUS_IN_PROGRESS)->count(),
            'completed_count' => ProductionPlan::where('status', ProductionPlan::STATUS_COMPLETED)->count(),
            'total_planned_weight_kg' => (float) ProductionPlan::whereNotIn('status', [ProductionPlan::STATUS_CANCELLED])->sum('planned_weight_kg'),
        ];

        $machines = Machine::where('status', '!=', 'INACTIVE')->orderBy('machine_code')->get();
        $shifts = Shift::orderBy('shift_code')->get();
        $statuses = ProductionPlan::STATUS_LABELS;

        return view('production_plans.index', compact('plans', 'stats', 'machines', 'shifts', 'statuses'));
    }

    /**
     * Menampilkan form pembuatan Rencana Produksi (Production Plan) baru.
     */
    public function create(Request $request): View
    {
        $prospectivePlanNumber = ProductionPlan::generatePlanNumber();

        // Hanya tampilkan Order yang sudah dikonfirmasi / dalam perencanaan
        $orders = Order::with(['customer', 'items.grammage', 'items.yarn'])
            ->whereIn('status', [Order::STATUS_CONFIRMED, Order::STATUS_PLANNED, Order::STATUS_IN_PRODUCTION])
            ->orderBy('created_at', 'desc')
            ->get();

        $machines = Machine::where('status', 'ACTIVE')->orderBy('machine_code')->get();
        $shifts = Shift::orderBy('shift_code')->get();
        $operators = Employee::where('status', 'ACTIVE')->orderBy('employee_name')->get();
        $yarnBatches = YarnBatch::with(['customer', 'yarn'])
            ->where('status', '!=', YarnBatch::STATUS_DEPLETED)
            ->where('remaining_weight_kg', '>', 0)
            ->orderBy('batch_number')
            ->get();

        $selectedOrderId = $request->query('order_id');
        $selectedDate = $request->query('date', date('Y-m-d'));
        $selectedCustomerId = $request->query('customer_id');

        // Jika selectedOrderId ada dan customer_id belum diset, ambil customer_id dari order
        if ($selectedOrderId && ! $selectedCustomerId) {
            $selectedOrder = $orders->firstWhere('id', $selectedOrderId);
            if ($selectedOrder) {
                $selectedCustomerId = $selectedOrder->customer_id;
            }
        }

        // Ambil daftar customer yang memiliki order aktif/terkonfirmasi
        $customersWithOrders = Customer::whereIn('id', $orders->pluck('customer_id')->filter()->unique())
            ->orderBy('customer_name')
            ->get();

        return view('production_plans.create', compact(
            'prospectivePlanNumber',
            'orders',
            'machines',
            'shifts',
            'operators',
            'yarnBatches',
            'selectedOrderId',
            'selectedDate',
            'selectedCustomerId',
            'customersWithOrders'
        ));
    }

    /**
     * Menyimpan Rencana Produksi baru dengan validasi anti-bentrok mesin & shift.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_id' => ['required', 'exists:orders,id'],
            'order_item_id' => ['required', 'exists:order_items,id'],
            'machine_id' => ['required', 'exists:machines,id'],
            'shift_id' => ['required', 'exists:shifts,id'],
            'operator_id' => ['nullable', 'exists:employees,id'],
            'yarn_batch_id' => ['nullable', 'exists:yarn_batches,id'],
            'planned_date' => ['required', 'date'],
            'planned_weight_kg' => ['required', 'numeric', 'gt:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'order_id.required' => 'Order maklon wajib dipilih.',
            'order_item_id.required' => 'Item order kain wajib dipilih.',
            'machine_id.required' => 'Mesin rajut wajib dipilih.',
            'shift_id.required' => 'Shift kerja wajib dipilih.',
            'planned_date.required' => 'Tanggal rencana produksi wajib diisi.',
            'planned_weight_kg.required' => 'Target berat rencana (kg) wajib diisi.',
            'planned_weight_kg.gt' => 'Target berat rencana harus lebih besar dari 0.',
        ]);

        // ATURAN INTEGRITAS: Validasi agar satu mesin tidak mendapatkan planning yang bentrok pada waktu/shift yang sama
        $conflict = ProductionPlan::where('planned_date', $validated['planned_date'])
            ->where('machine_id', $validated['machine_id'])
            ->where('shift_id', $validated['shift_id'])
            ->whereNotIn('status', [ProductionPlan::STATUS_CANCELLED])
            ->first();

        if ($conflict) {
            $machine = Machine::find($validated['machine_id']);
            $shift = Shift::find($validated['shift_id']);
            $dateFormatted = date('d/m/Y', strtotime($validated['planned_date']));

            return back()->withInput()->with('error', 
                "Bentrok Jadwal Terdeteksi: Mesin {$machine->machine_code} ({$machine->machine_name}) sudah dijadwalkan pada tanggal {$dateFormatted} Shift {$shift->shift_name} (Plan: {$conflict->plan_number}). Satu mesin tidak dapat dijadwalkan pada waktu/shift yang sama!"
            );
        }

        return DB::transaction(function () use ($validated) {
            $planNumber = ProductionPlan::generatePlanNumber();

            $plan = ProductionPlan::create([
                'plan_number' => $planNumber,
                'order_id' => $validated['order_id'],
                'order_item_id' => $validated['order_item_id'],
                'machine_id' => $validated['machine_id'],
                'shift_id' => $validated['shift_id'],
                'operator_id' => !empty($validated['operator_id']) ? $validated['operator_id'] : null,
                'yarn_batch_id' => !empty($validated['yarn_batch_id']) ? $validated['yarn_batch_id'] : null,
                'planned_date' => $validated['planned_date'],
                'planned_weight_kg' => $validated['planned_weight_kg'],
                'status' => ProductionPlan::STATUS_PLANNED,
                'created_by' => Auth::id(),
                'notes' => $validated['notes'] ?? null,
            ]);

            // Jika Order sebelumnya berstatus CONFIRMED, majukan statusnya ke PLANNED
            $order = Order::find($validated['order_id']);
            if ($order && $order->status === Order::STATUS_CONFIRMED) {
                $order->update(['status' => Order::STATUS_PLANNED]);
            }

            return redirect()->route('production-plans.show', $plan)
                ->with('success', "Rencana Produksi {$plan->plan_number} berhasil dibuat dan dijadwalkan!");
        });
    }

    /**
     * Menampilkan detail rencana produksi, alokasi mesin, dan informasi benang.
     */
    public function show(ProductionPlan $productionPlan): View
    {
        $productionPlan->load([
            'order.customer',
            'orderItem.grammage',
            'orderItem.yarn',
            'machine',
            'shift',
            'operator',
            'yarnBatch.yarn',
            'creator'
        ]);

        return view('production_plans.show', compact('productionPlan'));
    }

    /**
     * Menampilkan form edit rencana produksi (Hanya sebelum produksi dimulai).
     */
    public function edit(ProductionPlan $productionPlan): View|RedirectResponse
    {
        if (! $productionPlan->canBeEdited()) {
            return redirect()->route('production-plans.show', $productionPlan)
                ->with('error', "Planning {$productionPlan->plan_number} tidak dapat diubah karena proses produksi telah berjalan.");
        }

        $productionPlan->load(['order.items', 'orderItem']);

        $orders = Order::with(['customer', 'items.grammage', 'items.yarn'])
            ->whereIn('status', [Order::STATUS_CONFIRMED, Order::STATUS_PLANNED, Order::STATUS_IN_PRODUCTION])
            ->orWhere('id', $productionPlan->order_id)
            ->orderBy('created_at', 'desc')
            ->get();

        $machines = Machine::where('status', 'ACTIVE')->orWhere('id', $productionPlan->machine_id)->orderBy('machine_code')->get();
        $shifts = Shift::orderBy('shift_code')->get();
        $operators = Employee::where('status', 'ACTIVE')->orWhere('id', $productionPlan->operator_id)->orderBy('employee_name')->get();
        $yarnBatches = YarnBatch::with(['customer', 'yarn'])
            ->where(function ($q) use ($productionPlan) {
                $q->where('remaining_weight_kg', '>', 0)
                  ->orWhere('id', $productionPlan->yarn_batch_id);
            })
            ->when($productionPlan->order?->customer_id, function ($q, $customerId) use ($productionPlan) {
                $q->where(function ($sq) use ($customerId, $productionPlan) {
                    $sq->where('customer_id', $customerId)
                      ->orWhere('id', $productionPlan->yarn_batch_id);
                });
            })
            ->orderBy('batch_number')
            ->get();

        return view('production_plans.edit', compact(
            'productionPlan',
            'orders',
            'machines',
            'shifts',
            'operators',
            'yarnBatches'
        ));
    }

    /**
     * Memperbarui data rencana produksi sebelum produksi dimulai.
     */
    public function update(Request $request, ProductionPlan $productionPlan): RedirectResponse
    {
        if (! $productionPlan->canBeEdited()) {
            return redirect()->route('production-plans.show', $productionPlan)
                ->with('error', "Planning {$productionPlan->plan_number} tidak dapat diubah karena produksi sudah dimulai.");
        }

        $validated = $request->validate([
            'order_id' => ['required', 'exists:orders,id'],
            'order_item_id' => ['required', 'exists:order_items,id'],
            'machine_id' => ['required', 'exists:machines,id'],
            'shift_id' => ['required', 'exists:shifts,id'],
            'operator_id' => ['nullable', 'exists:employees,id'],
            'yarn_batch_id' => ['nullable', 'exists:yarn_batches,id'],
            'planned_date' => ['required', 'date'],
            'planned_weight_kg' => ['required', 'numeric', 'gt:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        // Cek bentrok jadwal pada mesin & shift yang sama (mengecualikan ID planning ini sendiri)
        $conflict = ProductionPlan::where('planned_date', $validated['planned_date'])
            ->where('machine_id', $validated['machine_id'])
            ->where('shift_id', $validated['shift_id'])
            ->where('id', '!=', $productionPlan->id)
            ->whereNotIn('status', [ProductionPlan::STATUS_CANCELLED])
            ->first();

        if ($conflict) {
            $machine = Machine::find($validated['machine_id']);
            $shift = Shift::find($validated['shift_id']);
            $dateFormatted = date('d/m/Y', strtotime($validated['planned_date']));

            return back()->withInput()->with('error', 
                "Bentrok Jadwal Terdeteksi: Mesin {$machine->machine_code} ({$machine->machine_name}) sudah dialokasikan untuk Planning {$conflict->plan_number} pada tanggal {$dateFormatted} Shift {$shift->shift_name}."
            );
        }

        $productionPlan->update([
            'order_id' => $validated['order_id'],
            'order_item_id' => $validated['order_item_id'],
            'machine_id' => $validated['machine_id'],
            'shift_id' => $validated['shift_id'],
            'operator_id' => !empty($validated['operator_id']) ? $validated['operator_id'] : null,
            'yarn_batch_id' => !empty($validated['yarn_batch_id']) ? $validated['yarn_batch_id'] : null,
            'planned_date' => $validated['planned_date'],
            'planned_weight_kg' => $validated['planned_weight_kg'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('production-plans.show', $productionPlan)
            ->with('success', "Rencana Produksi {$productionPlan->plan_number} berhasil diperbarui.");
    }

    /**
     * Memperbarui status tahapan rencana produksi.
     */
    public function updateStatus(Request $request, ProductionPlan $productionPlan): RedirectResponse
    {
        $allowedStatuses = array_keys(ProductionPlan::STATUS_LABELS);

        $validated = $request->validate([
            'status' => ['required', 'in:' . implode(',', $allowedStatuses)],
        ]);

        $productionPlan->update(['status' => $validated['status']]);

        return back()->with('success', "Status Planning {$productionPlan->plan_number} berhasil diubah menjadi {$productionPlan->status_badge['label']}.");
    }

    /**
     * Menghapus rencana produksi sebelum ada rekaman hasil produksi.
     */
    public function destroy(ProductionPlan $productionPlan): RedirectResponse
    {
        if (! $productionPlan->canBeDeleted()) {
            return back()->with('error', "Planning {$productionPlan->plan_number} tidak dapat dihapus karena sudah memiliki rekaman roll produksi atau masalah mesin terkait.");
        }

        $planNumber = $productionPlan->plan_number;
        $productionPlan->delete();

        return redirect()->route('production-plans.index')
            ->with('success', "Rencana Produksi {$planNumber} berhasil dihapus.");
    }

    /**
     * API: Ambil items dari Order untuk dynamic dropdown planning.
     */
    public function getOrderItems(Order $order): JsonResponse
    {
        $items = $order->items()->with(['grammage', 'yarn'])->get()->map(function ($item) {
            $totalPlanned = (float) ProductionPlan::where('order_item_id', $item->id)
                ->whereNotIn('status', [ProductionPlan::STATUS_CANCELLED])
                ->sum('planned_weight_kg');

            return [
                'id' => $item->id,
                'item_number' => $item->item_number,
                'grammage_name' => ($item->grammage?->value_gram ?? 0) . ' gr (' . ($item->grammage?->grammage_code ?? '-') . ')',
                'yarn_id' => $item->yarn_id,
                'yarn_name' => $item->yarn ? ($item->yarn->yarn_code . ' - ' . $item->yarn->yarn_name) : 'Bebas',
                'target_kg' => (float) $item->target_kg,
                'total_planned_kg' => $totalPlanned,
                'remaining_to_plan_kg' => max(0.0, round((float) $item->target_kg - $totalPlanned, 3)),
            ];
        });

        return response()->json($items);
    }

    /**
     * API: Cek bentrok jadwal mesin & shift secara real-time.
     */
    public function checkConflict(Request $request): JsonResponse
    {
        $date = $request->query('date');
        $machineId = $request->query('machine_id');
        $shiftId = $request->query('shift_id');
        $excludeId = $request->query('exclude_id');

        if (! $date || ! $machineId || ! $shiftId) {
            return response()->json(['conflict' => false]);
        }

        $query = ProductionPlan::where('planned_date', $date)
            ->where('machine_id', $machineId)
            ->where('shift_id', $shiftId)
            ->whereNotIn('status', [ProductionPlan::STATUS_CANCELLED]);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        $conflict = $query->first();

        if ($conflict) {
            return response()->json([
                'conflict' => true,
                'plan_number' => $conflict->plan_number,
                'message' => "Mesin sudah memiliki planning ({$conflict->plan_number}) pada tanggal dan shift ini.",
            ]);
        }

        return response()->json(['conflict' => false]);
    }
}
