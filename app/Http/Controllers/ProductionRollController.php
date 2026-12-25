<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Machine;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductionPlan;
use App\Models\ProductionRoll;
use App\Models\Shift;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductionRollController extends Controller
{
    /**
     * Tampilan daftar seluruh Roll Produksi (Monitoring & Audit Log).
     */
    public function index(Request $request): View
    {
        $query = ProductionRoll::with([
            'productionPlan',
            'order.customer',
            'orderItem.grammage',
            'orderItem.yarn',
            'machine',
            'shift',
            'operator',
            'yarnBatch',
            'creator'
        ]);

        // Filter Tanggal
        if ($date = $request->query('date')) {
            $query->whereDate('production_datetime', $date);
        }

        // Filter Mesin
        if ($machineId = $request->query('machine_id')) {
            $query->where('machine_id', $machineId);
        }

        // Filter Shift
        if ($shiftId = $request->query('shift_id')) {
            $query->where('shift_id', $shiftId);
        }

        // Pencarian (Nomor Roll, Order Number, atau Customer)
        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('roll_number', 'LIKE', "%{$search}%")
                    ->orWhere('notes', 'LIKE', "%{$search}%")
                    ->orWhereHas('order', function ($oq) use ($search) {
                        $oq->where('order_number', 'LIKE', "%{$search}%")
                            ->orWhereHas('customer', function ($cq) use ($search) {
                                $cq->where('customer_name', 'LIKE', "%{$search}%");
                            });
                    })
                    ->orWhereHas('machine', function ($mq) use ($search) {
                        $mq->where('machine_code', 'LIKE', "%{$search}%");
                    });
            });
        }

        $rolls = $query->orderBy('production_datetime', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        // Ringkasan Statistik
        $today = today()->toDateString();
        $stats = [
            'total_rolls' => ProductionRoll::count(),
            'today_rolls' => ProductionRoll::whereDate('production_datetime', $today)->count(),
            'today_kg' => (float) ProductionRoll::whereDate('production_datetime', $today)->sum('weight_kg'),
            'total_kg' => (float) ProductionRoll::sum('weight_kg'),
        ];

        $machines = Machine::where('status', '!=', 'INACTIVE')->orderBy('machine_code')->get();
        $shifts = Shift::orderBy('shift_code')->get();

        return view('production_rolls.index', compact('rolls', 'stats', 'machines', 'shifts'));
    }

    /**
     * Tampilan form input roll produksi khusus operator (Mobile-Friendly & High-Speed Input).
     */
    public function create(Request $request): View
    {
        // Ambil daftar Rencana Produksi (Production Plan) yang aktif
        // Operator HANYA boleh memilih order melalui Production Plan (tidak boleh order bebas)
        $plans = ProductionPlan::with([
            'order.customer',
            'orderItem.grammage',
            'orderItem.yarn',
            'machine',
            'shift',
            'operator',
            'yarnBatch.yarn'
        ])
        ->whereIn('status', [ProductionPlan::STATUS_PLANNED, ProductionPlan::STATUS_IN_PROGRESS])
        ->orderBy('planned_date', 'desc')
        ->orderBy('machine_id', 'asc')
        ->get();

        // Deteksi plan yang dipilih (dari query param atau sesi sebelumnya untuk kontinuitas penimbangan)
        $selectedPlanId = $request->query('plan_id', session('active_plan_id'));
        $selectedPlan = null;

        if ($selectedPlanId) {
            $selectedPlan = $plans->firstWhere('id', (int) $selectedPlanId);
            if (! $selectedPlan) {
                // Fallback jika plan berstatus lain tapi diminta
                $selectedPlan = ProductionPlan::with([
                    'order.customer',
                    'orderItem.grammage',
                    'orderItem.yarn',
                    'machine',
                    'shift',
                    'operator',
                    'yarnBatch.yarn'
                ])->find($selectedPlanId);
            }
        }

        // Jika belum ada yang dipilih, ambil plan pertama yang tersedia
        if (! $selectedPlan && $plans->isNotEmpty()) {
            $selectedPlan = $plans->first();
            $selectedPlanId = $selectedPlan->id;
        }

        // Kalkulasi Statistik Progress Real-Time untuk Plan Terpilih
        $planStats = $this->calculatePlanStats($selectedPlan);

        // Nomor Roll prospective berikutnya
        $prospectiveRollNumber = ProductionRoll::generateRollNumber();

        // 5 Roll terakhir yang baru saja diinput (Live Feed Lantai Pabrik)
        $recentRolls = ProductionRoll::with(['machine', 'shift', 'operator', 'order'])
            ->orderBy('id', 'desc')
            ->limit(5)
            ->get();

        // Operator karyawan aktif untuk fallback jika plan belum memiliki operator
        $operators = Employee::where('status', 'ACTIVE')->orderBy('employee_name')->get();

        return view('production_rolls.create', compact(
            'plans',
            'selectedPlan',
            'selectedPlanId',
            'planStats',
            'prospectiveRollNumber',
            'recentRolls',
            'operators'
        ));
    }

    /**
     * Simpan rekaman roll produksi baru dengan validasi ketat.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'production_plan_id' => ['required', 'exists:production_plans,id'],
            'weight_kg' => ['required', 'numeric', 'gt:0'],
            'production_datetime' => ['required', 'date'],
            'operator_id' => ['nullable', 'exists:employees,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'production_plan_id.required' => 'Rencana produksi (SPK Plan) wajib dipilih.',
            'production_plan_id.exists' => 'Rencana produksi yang dipilih tidak valid.',
            'weight_kg.required' => 'Berat roll (kg) wajib diisi.',
            'weight_kg.numeric' => 'Berat roll harus berupa angka.',
            'weight_kg.gt' => 'Berat roll wajib lebih besar dari 0 kg.',
            'production_datetime.required' => 'Waktu produksi wajib diisi.',
        ]);

        return DB::transaction(function () use ($validated, $request) {
            // Ambil Production Plan terkait (Kunci Integritas: Order, Mesin, Shift, Operator harus berasal dari plan)
            $plan = ProductionPlan::with(['order', 'orderItem'])->findOrFail($validated['production_plan_id']);

            // Tentukan operator: Utamakan dari plan, fallback ke input, fallback ke employee_id user yang login
            $operatorId = $plan->operator_id 
                ?? (!empty($validated['operator_id']) ? $validated['operator_id'] : null)
                ?? Auth::user()->employee_id;

            // Generate nomor roll unik: ROLL-YYYYMMDD-XXXXX
            $rollDate = date('Y-m-d', strtotime($validated['production_datetime']));
            $rollNumber = ProductionRoll::generateRollNumber($rollDate);

            // Simpan Roll Produksi
            $roll = ProductionRoll::create([
                'roll_number' => $rollNumber,
                'production_plan_id' => $plan->id,
                'order_id' => $plan->order_id,
                'order_item_id' => $plan->order_item_id,
                'yarn_batch_id' => $plan->yarn_batch_id,
                'machine_id' => $plan->machine_id,
                'shift_id' => $plan->shift_id,
                'operator_id' => $operatorId,
                'production_datetime' => $validated['production_datetime'],
                'weight_kg' => $validated['weight_kg'],
                'status' => ProductionRoll::STATUS_PRODUCED,
                'notes' => $validated['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            // Pembaruan Status Workflow Otomatis:
            // 1. Jika status plan masih PLANNED, majukan ke IN_PROGRESS
            if ($plan->status === ProductionPlan::STATUS_PLANNED) {
                $plan->update(['status' => ProductionPlan::STATUS_IN_PROGRESS]);
            }

            // 2. Jika status order masih PLANNED atau CONFIRMED, majukan ke IN_PRODUCTION
            if ($plan->order && in_array($plan->order->status, [Order::STATUS_PLANNED, Order::STATUS_CONFIRMED])) {
                $plan->order->update(['status' => Order::STATUS_IN_PRODUCTION]);
            }

            // Audit Log: CREATE roll
            \App\Models\AuditLog::record(
                action: \App\Models\AuditLog::ACTION_CREATE,
                tableName: 'production_rolls',
                recordId: $roll->id,
                oldValues: null,
                newValues: [
                    'roll_number' => $roll->roll_number,
                    'weight_kg' => (float) $roll->weight_kg,
                    'order_id' => $roll->order_id,
                    'machine_id' => $roll->machine_id,
                    'shift_id' => $roll->shift_id,
                ],
                reason: 'Input hasil penimbangan roll rajut baru'
            );

            // Simpan active plan id ke session agar operator dapat langsung menimbang roll berikutnya untuk plan yang sama
            session(['active_plan_id' => $plan->id]);

            $formattedWeight = number_format($roll->weight_kg, 2, ',', '.');

            return redirect()->route('production-rolls.create', ['plan_id' => $plan->id])
                ->with('success', "Roll berhasil disimpan!")
                ->with('last_roll_number', $roll->roll_number)
                ->with('last_roll_weight', $formattedWeight);
        });
    }

    /**
     * Koreksi / Update berat roll (Perubahan Kritis: production_rolls.weight_kg).
     * Aturan Phase 13: simpan old_value, new_value, user, timestamp, reason.
     */
    public function updateWeight(Request $request, ProductionRoll $productionRoll): RedirectResponse
    {
        $validated = $request->validate([
            'weight_kg' => ['required', 'numeric', 'gt:0'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'weight_kg.required' => 'Berat roll wajib diisi.',
            'weight_kg.gt' => 'Berat roll harus lebih besar dari 0.',
            'reason.required' => 'Alasan perubahan berat roll wajib dicantumkan.',
        ]);

        $oldWeight = (float) $productionRoll->weight_kg;
        $newWeight = (float) $validated['weight_kg'];

        $productionRoll->weight_kg = $newWeight;
        $productionRoll->save();

        // Audit Log khusus perubahan kritis weight_kg
        \App\Models\AuditLog::logCriticalChange(
            action: \App\Models\AuditLog::ACTION_UPDATE,
            tableName: 'production_rolls',
            recordId: $productionRoll->id,
            field: 'weight_kg',
            oldValue: $oldWeight,
            newValue: $newWeight,
            reason: $validated['reason']
        );

        return back()->with('success', "Berat roll {$productionRoll->roll_number} berhasil dikoreksi dari {$oldWeight} kg menjadi {$newWeight} kg.");
    }

    /**
     * Detail informasi satu roll produksi.
     */
    public function show(ProductionRoll $productionRoll): View
    {
        $productionRoll->load([
            'productionPlan',
            'order.customer',
            'orderItem.grammage',
            'orderItem.yarn',
            'machine',
            'shift',
            'operator',
            'yarnBatch.yarn',
            'creator'
        ]);

        return view('production_rolls.show', compact('productionRoll'));
    }

    /**
     * API: Ambil statistik progress real-time untuk Rencana Produksi (Dynamic AJAX/Alpine).
     */
    public function getPlanStats(ProductionPlan $productionPlan): JsonResponse
    {
        $productionPlan->load([
            'order.customer',
            'orderItem.grammage',
            'orderItem.yarn',
            'machine',
            'shift',
            'operator',
            'yarnBatch.yarn'
        ]);

        $stats = $this->calculatePlanStats($productionPlan);

        return response()->json([
            'plan_id' => $productionPlan->id,
            'plan_number' => $productionPlan->plan_number,
            'order_number' => $productionPlan->order?->order_number,
            'customer_name' => $productionPlan->order?->customer?->customer_name,
            'item_number' => $productionPlan->orderItem?->item_number,
            'grammage' => ($productionPlan->orderItem?->grammage?->value_gram ?? 0) . ' gr (' . ($productionPlan->orderItem?->grammage?->grammage_code ?? '-') . ')',
            'yarn' => $productionPlan->orderItem?->yarn?->yarn_name ?? 'Bebas / Sesuai Pasokan',
            'machine' => $productionPlan->machine ? ($productionPlan->machine->machine_code . ' - ' . $productionPlan->machine->machine_name) : '-',
            'shift' => $productionPlan->shift ? ($productionPlan->shift->shift_name . ' (' . substr($productionPlan->shift->start_time, 0, 5) . ' - ' . substr($productionPlan->shift->end_time, 0, 5) . ')') : '-',
            'operator' => $productionPlan->operator?->employee_name ?? 'Belum Ditentukan',
            'yarn_batch' => $productionPlan->yarnBatch ? ($productionPlan->yarnBatch->batch_number . ' (' . number_format($productionPlan->yarnBatch->remaining_weight_kg, 1) . ' kg sisa)') : 'Tanpa Batch Tertaut',
            'stats' => $stats,
        ]);
    }

    /**
     * Hitung metrik Target Order, Realisasi Aktual, Sisa Target, dan Progress %.
     */
    private function calculatePlanStats(?ProductionPlan $plan): array
    {
        if (! $plan) {
            return [
                'target_order_kg' => 0.0,
                'target_plan_kg' => 0.0,
                'production_actual_kg' => 0.0,
                'remaining_target_kg' => 0.0,
                'progress_percent' => 0.0,
                'plan_actual_kg' => 0.0,
                'plan_rolls_count' => 0,
            ];
        }

        $targetOrderKg = (float) ($plan->orderItem?->target_kg ?? 0);
        $targetPlanKg = (float) $plan->planned_weight_kg;

        // Total akumulasi aktual untuk Item Order ini dari seluruh roll yang valid
        $itemActualKg = (float) DB::table('production_rolls')
            ->where('order_item_id', $plan->order_item_id)
            ->whereNotIn('status', ['REJECTED', 'CANCELLED'])
            ->sum('weight_kg');

        // Total roll dan berat khusus untuk SPK / Plan ini
        $planActualKg = (float) DB::table('production_rolls')
            ->where('production_plan_id', $plan->id)
            ->whereNotIn('status', ['REJECTED', 'CANCELLED'])
            ->sum('weight_kg');

        $planRollsCount = (int) DB::table('production_rolls')
            ->where('production_plan_id', $plan->id)
            ->whereNotIn('status', ['REJECTED', 'CANCELLED'])
            ->count();

        $remainingTargetKg = max(0.0, round($targetOrderKg - $itemActualKg, 3));
        $progressPercent = $targetOrderKg > 0 ? round(min(100.0, ($itemActualKg / $targetOrderKg) * 100), 1) : 0.0;

        return [
            'target_order_kg' => $targetOrderKg,
            'target_plan_kg' => $targetPlanKg,
            'production_actual_kg' => round($itemActualKg, 3),
            'remaining_target_kg' => $remainingTargetKg,
            'progress_percent' => $progressPercent,
            'plan_actual_kg' => round($planActualKg, 3),
            'plan_rolls_count' => $planRollsCount,
        ];
    }
}
