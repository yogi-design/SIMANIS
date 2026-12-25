<?php

namespace App\Http\Controllers;

use App\Models\Machine;
use App\Models\ProductionPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan Dashboard Utama SIMANIS Production Control Center.
     */
    public function index(Request $request): View
    {
        // -------------------------------------------------------------
        // 1. FILTER PERIODE WAKTU (Today, This Week, This Month, Custom)
        // -------------------------------------------------------------
        $filter = $request->query('filter', 'this_month');
        $startDateParam = $request->query('start_date');
        $endDateParam = $request->query('end_date');

        switch ($filter) {
            case 'today':
                $startDate = now()->startOfDay();
                $endDate = now()->endOfDay();
                $filterLabel = 'Hari Ini (' . now()->translatedFormat('d M Y') . ')';
                break;
            case 'this_week':
                $startDate = now()->startOfWeek();
                $endDate = now()->endOfWeek();
                $filterLabel = 'Minggu Ini (' . $startDate->translatedFormat('d M') . ' - ' . $endDate->translatedFormat('d M Y') . ')';
                break;
            case 'custom':
                if ($startDateParam && $endDateParam) {
                    $startDate = Carbon::parse($startDateParam)->startOfDay();
                    $endDate = Carbon::parse($endDateParam)->endOfDay();
                    $filterLabel = $startDate->translatedFormat('d M Y') . ' - ' . $endDate->translatedFormat('d M Y');
                } else {
                    $filter = 'this_month';
                    $startDate = now()->startOfMonth();
                    $endDate = now()->endOfMonth();
                    $filterLabel = 'Bulan Ini (' . now()->translatedFormat('F Y') . ')';
                }
                break;
            case 'this_month':
            default:
                $filter = 'this_month';
                $startDate = now()->startOfMonth();
                $endDate = now()->endOfMonth();
                $filterLabel = 'Bulan Ini (' . now()->translatedFormat('F Y') . ')';
                break;
        }

        // -------------------------------------------------------------
        // 2. 12 CORE KPI METRICS (DATA REAL DARI DATABASE)
        // -------------------------------------------------------------

        // 1. Active Orders (Pesanan aktif: belum COMPLETED / CANCELLED)
        $activeOrdersCount = DB::table('orders')
            ->whereNotIn('status', ['COMPLETED', 'CANCELLED'])
            ->count();

        // 2. Production Today (Produksi hari ini)
        $productionTodayData = DB::table('production_rolls')
            ->whereDate('production_datetime', today())
            ->whereNotIn('status', ['CANCELLED', 'REJECTED'])
            ->selectRaw('COALESCE(SUM(weight_kg), 0) as total_kg, COUNT(*) as total_rolls')
            ->first();
        $productionTodayKg = (float) ($productionTodayData->total_kg ?? 0);
        $productionTodayRolls = (int) ($productionTodayData->total_rolls ?? 0);

        // 3. Production This Month (Produksi bulan ini)
        $productionThisMonthData = DB::table('production_rolls')
            ->whereYear('production_datetime', now()->year)
            ->whereMonth('production_datetime', now()->month)
            ->whereNotIn('status', ['CANCELLED', 'REJECTED'])
            ->selectRaw('COALESCE(SUM(weight_kg), 0) as total_kg, COUNT(*) as total_rolls')
            ->first();
        $productionThisMonthKg = (float) ($productionThisMonthData->total_kg ?? 0);
        $productionThisMonthRolls = (int) ($productionThisMonthData->total_rolls ?? 0);

        // Produksi berdasarkan filter periode aktif
        $productionPeriodData = DB::table('production_rolls')
            ->whereBetween('production_datetime', [$startDate, $endDate])
            ->whereNotIn('status', ['CANCELLED', 'REJECTED'])
            ->selectRaw('COALESCE(SUM(weight_kg), 0) as total_kg, COUNT(*) as total_rolls')
            ->first();
        $productionPeriodKg = (float) ($productionPeriodData->total_kg ?? 0);
        $productionPeriodRolls = (int) ($productionPeriodData->total_rolls ?? 0);

        // 4. Total Target (Target kuantiti kg dari seluruh order aktif)
        $totalTargetKg = (float) DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotIn('orders.status', ['CANCELLED'])
            ->sum('order_items.target_kg');

        // Total akumulasi actual kg seluruh order
        $totalActualKg = (float) DB::table('production_rolls')
            ->whereNotIn('status', ['CANCELLED', 'REJECTED'])
            ->sum('weight_kg');

        // 5. Target Achievement (%)
        $targetAchievementPercent = $totalTargetKg > 0 ? round(($totalActualKg / $totalTargetKg) * 100, 1) : 0.0;

        // 6. Remaining Target (Kg)
        $remainingTargetKg = max(0, $totalTargetKg - $totalActualKg);

        // 7. Running Machines & 8. Machines Down
        $runningMachinesCount = DB::table('machines')
            ->whereIn('status', ['RUNNING', 'ACTIVE'])
            ->count();
        $totalMachinesCount = DB::table('machines')->count();

        $machinesDownCount = DB::table('machines')
            ->where('status', 'DOWN')
            ->count();
        $machinesMaintenanceCount = DB::table('machines')
            ->where('status', 'MAINTENANCE')
            ->count();

        // 9. Pending QC (Roll yang belum diperiksa QC)
        $pendingQcRolls = DB::table('production_rolls')
            ->whereNotIn('status', ['CANCELLED'])
            ->whereNotIn('id', function ($query) {
                $query->select('roll_id')->from('quality_controls');
            });
        $pendingQcCount = $pendingQcRolls->count();
        $pendingQcKg = (float) $pendingQcRolls->sum('weight_kg');

        // 10. Ready to Ship (Roll QC PASS dan belum dimuat ke surat jalan pengiriman)
        $readyToShipQuery = DB::table('quality_controls')
            ->join('production_rolls', 'production_rolls.id', '=', 'quality_controls.roll_id')
            ->whereIn('quality_controls.result', ['PASS', 'PASSED', 'OK', 'GRADE A'])
            ->whereNotIn('production_rolls.status', ['CANCELLED', 'REJECTED'])
            ->whereNotIn('quality_controls.roll_id', function ($query) {
                $query->select('roll_id')->from('delivery_details');
            });
        $readyToShipCount = $readyToShipQuery->count();
        $readyToShipKg = (float) $readyToShipQuery->sum('production_rolls.weight_kg');

        // 11. Material Balance (Saldo sisa benang tersedia di gudang)
        $materialBalanceKg = (float) DB::table('yarn_batches')
            ->whereNotIn('status', ['EXHAUSTED', 'RETURNED'])
            ->sum('remaining_weight_kg');
        $materialReceivedKg = (float) DB::table('yarn_batches')->sum('received_weight_kg');
        $materialUsedKg = max(0, $materialReceivedKg - $materialBalanceKg);

        // 12. Contract Bon This Month (Nominal dan total berat penagihan bulan ini)
        $contractBonThisMonthData = DB::table('contract_bons')
            ->whereYear('period_start', now()->year)
            ->whereMonth('period_start', now()->month)
            ->whereNotIn('status', ['CANCELLED'])
            ->selectRaw('COALESCE(SUM(total_amount), 0) as total_amount, COALESCE(SUM(total_weight_kg), 0) as total_weight, COUNT(*) as total_bons')
            ->first();
        $contractBonThisMonthAmount = (float) ($contractBonThisMonthData->total_amount ?? 0);
        $contractBonThisMonthWeight = (float) ($contractBonThisMonthData->total_weight ?? 0);
        $contractBonThisMonthCount = (int) ($contractBonThisMonthData->total_bons ?? 0);

        // -------------------------------------------------------------
        // 3. 8 ANALYTICAL BREAKDOWNS (DATA REAL BERDASARKAN FILTER)
        // -------------------------------------------------------------

        // A. PRODUCTION BY CUSTOMER
        $productionByCustomer = DB::table('customers')
            ->leftJoin('orders', 'orders.customer_id', '=', 'customers.id')
            ->leftJoin('production_rolls', function ($join) use ($startDate, $endDate) {
                $join->on('production_rolls.order_id', '=', 'orders.id')
                     ->whereNotIn('production_rolls.status', ['CANCELLED', 'REJECTED'])
                     ->whereBetween('production_rolls.production_datetime', [$startDate, $endDate]);
            })
            ->select(
                'customers.id',
                'customers.customer_code',
                'customers.customer_name',
                DB::raw('COUNT(DISTINCT orders.id) as orders_count'),
                DB::raw('COUNT(production_rolls.id) as rolls_count'),
                DB::raw('COALESCE(SUM(production_rolls.weight_kg), 0) as total_kg')
            )
            ->groupBy('customers.id', 'customers.customer_code', 'customers.customer_name')
            ->orderByDesc('total_kg')
            ->take(8)
            ->get();

        // B. PRODUCTION BY MACHINE
        $productionByMachine = DB::table('machines')
            ->leftJoin('production_rolls', function ($join) use ($startDate, $endDate) {
                $join->on('production_rolls.machine_id', '=', 'machines.id')
                     ->whereNotIn('production_rolls.status', ['CANCELLED', 'REJECTED'])
                     ->whereBetween('production_rolls.production_datetime', [$startDate, $endDate]);
            })
            ->select(
                'machines.id',
                'machines.machine_code',
                'machines.machine_name',
                'machines.brand',
                'machines.status',
                'machines.capacity_kg_day',
                DB::raw('COUNT(production_rolls.id) as rolls_count'),
                DB::raw('COALESCE(SUM(production_rolls.weight_kg), 0) as total_kg')
            )
            ->groupBy('machines.id', 'machines.machine_code', 'machines.machine_name', 'machines.brand', 'machines.status', 'machines.capacity_kg_day')
            ->orderBy('machines.machine_code')
            ->get();

        // C. PRODUCTION BY SHIFT
        $productionByShift = DB::table('shifts')
            ->leftJoin('production_rolls', function ($join) use ($startDate, $endDate) {
                $join->on('production_rolls.shift_id', '=', 'shifts.id')
                     ->whereNotIn('production_rolls.status', ['CANCELLED', 'REJECTED'])
                     ->whereBetween('production_rolls.production_datetime', [$startDate, $endDate]);
            })
            ->select(
                'shifts.id',
                'shifts.shift_code',
                'shifts.shift_name',
                DB::raw('COUNT(production_rolls.id) as rolls_count'),
                DB::raw('COALESCE(SUM(production_rolls.weight_kg), 0) as total_kg')
            )
            ->groupBy('shifts.id', 'shifts.shift_code', 'shifts.shift_name')
            ->orderBy('shifts.shift_code')
            ->get();

        // D. ORDER PROGRESS
        $orderProgress = DB::table('orders')
            ->join('customers', 'customers.id', '=', 'orders.customer_id')
            ->select(
                'orders.id',
                'orders.order_number',
                'orders.order_date',
                'orders.deadline',
                'orders.status',
                'customers.customer_name',
                DB::raw('(SELECT COALESCE(SUM(target_kg), 0) FROM order_items WHERE order_items.order_id = orders.id) as target_kg'),
                DB::raw('(SELECT COALESCE(SUM(weight_kg), 0) FROM production_rolls WHERE production_rolls.order_id = orders.id AND production_rolls.status NOT IN ("CANCELLED", "REJECTED")) as actual_kg'),
                DB::raw('(SELECT COUNT(*) FROM production_rolls WHERE production_rolls.order_id = orders.id AND production_rolls.status NOT IN ("CANCELLED", "REJECTED")) as rolls_count')
            )
            ->whereNotIn('orders.status', ['CANCELLED'])
            ->orderByDesc('orders.id')
            ->take(8)
            ->get()
            ->map(function ($ord) {
                $ord->target_kg = (float) $ord->target_kg;
                $ord->actual_kg = (float) $ord->actual_kg;
                $ord->remaining_kg = max(0, $ord->target_kg - $ord->actual_kg);
                $ord->progress_percent = $ord->target_kg > 0 ? min(100, round(($ord->actual_kg / $ord->target_kg) * 100, 1)) : 0;
                return $ord;
            });

        // E. MACHINE STATUS (M01 - M08)
        $machines = DB::table('machines')
            ->select(
                'machines.id',
                'machines.machine_code',
                'machines.machine_name',
                'machines.brand',
                'machines.capacity_kg_day',
                'machines.status',
                'machines.location',
                DB::raw('(SELECT COUNT(*) FROM machine_downtime WHERE machine_downtime.machine_id = machines.id AND machine_downtime.status = "OPEN") as active_downtimes'),
                DB::raw('(SELECT next_maintenance_date FROM machine_maintenance WHERE machine_maintenance.machine_id = machines.id AND machine_maintenance.status != "CANCELLED" AND next_maintenance_date IS NOT NULL ORDER BY next_maintenance_date ASC LIMIT 1) as next_maintenance'),
                DB::raw('(SELECT COALESCE(SUM(weight_kg), 0) FROM production_rolls WHERE production_rolls.machine_id = machines.id AND DATE(production_datetime) = CURDATE() AND status NOT IN ("CANCELLED", "REJECTED")) as today_kg'),
                DB::raw('(SELECT COUNT(*) FROM production_rolls WHERE production_rolls.machine_id = machines.id AND DATE(production_datetime) = CURDATE() AND status NOT IN ("CANCELLED", "REJECTED")) as today_rolls')
            )
            ->orderBy('machines.machine_code')
            ->get();

        $todayRollsByMachine = $machines->keyBy('id')->map(function ($m) {
            return (object) [
                'machine_id' => $m->id,
                'rolls_count' => (int) $m->today_rolls,
                'total_kg' => (float) $m->today_kg,
            ];
        });

        // F. QC STATUS
        $qcBreakdown = DB::table('quality_controls')
            ->join('production_rolls', 'production_rolls.id', '=', 'quality_controls.roll_id')
            ->whereBetween('quality_controls.qc_date', [$startDate, $endDate])
            ->select(
                'quality_controls.result',
                DB::raw('COUNT(*) as total_inspections'),
                DB::raw('COALESCE(SUM(production_rolls.weight_kg), 0) as total_kg')
            )
            ->groupBy('quality_controls.result')
            ->get()
            ->keyBy('result');

        $totalQcInspections = $qcBreakdown->sum('total_inspections');
        $totalQcPass = $qcBreakdown->get('PASS')?->total_inspections ?? ($qcBreakdown->get('PASSED')?->total_inspections ?? 0);
        $qcPassRate = $totalQcInspections > 0 ? round(($totalQcPass / $totalQcInspections) * 100, 1) : 0;

        // G. DELIVERY STATUS
        $deliveryBreakdown = DB::table('v_delivery_summary')
            ->whereBetween('delivery_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->select(
                'status',
                DB::raw('COUNT(*) as deliveries_count'),
                DB::raw('COALESCE(SUM(total_roll), 0) as total_rolls'),
                DB::raw('COALESCE(SUM(total_weight_kg), 0) as total_kg')
            )
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $deliveryTotals = [
            'count' => $deliveryBreakdown->sum('deliveries_count'),
            'rolls' => $deliveryBreakdown->sum('total_rolls'),
            'weight_kg' => (float) $deliveryBreakdown->sum('total_kg'),
        ];

        // H. CONTRACT BON SUMMARY
        $contractBonSummary = DB::table('contract_bons')
            ->whereBetween('contract_bons.period_start', [$startDate->toDateString(), $endDate->toDateString()])
            ->select(
                'contract_bons.status',
                DB::raw('COUNT(*) as bons_count'),
                DB::raw('COALESCE(SUM(total_weight_kg), 0) as total_kg'),
                DB::raw('COALESCE(SUM(total_amount), 0) as total_amount')
            )
            ->groupBy('contract_bons.status')
            ->get()
            ->keyBy('status');

        $contractBonPeriodTotals = [
            'count' => $contractBonSummary->sum('bons_count'),
            'total_kg' => (float) $contractBonSummary->sum('total_kg'),
            'total_amount' => (float) $contractBonSummary->sum('total_amount'),
        ];

        return view('dashboard.index', [
            'user' => Auth::user()->load('role'),
            'headerTitle' => 'PUSAT KENDALI PRODUKSI MAKLON',
            'filter' => $filter,
            'filterLabel' => $filterLabel,
            'startDate' => $startDate->toDateString(),
            'endDate' => $endDate->toDateString(),

            // 12 Core KPI Metrics
            'metrics' => [
                'active_orders' => $activeOrdersCount,
                'production_today_kg' => $productionTodayKg,
                'production_today_rolls' => $productionTodayRolls,
                'production_this_month_kg' => $productionThisMonthKg,
                'production_this_month_rolls' => $productionThisMonthRolls,
                'production_period_kg' => $productionPeriodKg,
                'production_period_rolls' => $productionPeriodRolls,
                'total_target_kg' => $totalTargetKg,
                'target_achievement_percent' => $targetAchievementPercent,
                'remaining_target_kg' => $remainingTargetKg,
                'running_machines' => $runningMachinesCount,
                'machines_down' => $machinesDownCount,
                'machines_maintenance' => $machinesMaintenanceCount,
                'total_machines' => $totalMachinesCount,
                'pending_qc' => $pendingQcCount,
                'pending_qc_kg' => $pendingQcKg,
                'ready_to_ship' => $readyToShipCount,
                'ready_to_ship_kg' => $readyToShipKg,
                'material_balance_kg' => $materialBalanceKg,
                'material_received_kg' => $materialReceivedKg,
                'material_used_kg' => $materialUsedKg,
                'contract_bon_month_amount' => $contractBonThisMonthAmount,
                'contract_bon_month_weight' => $contractBonThisMonthWeight,
                'contract_bon_month_count' => $contractBonThisMonthCount,
            ],

            // Compatibility for existing tests and monitoring section
            'monitoring' => [
                'target_kg' => $totalTargetKg,
                'actual_kg' => $totalActualKg,
                'remaining_kg' => $remainingTargetKg,
                'progress_percent' => $targetAchievementPercent,
            ],

            // 8 Visual Breakdowns
            'productionByCustomer' => $productionByCustomer,
            'productionByMachine' => $productionByMachine,
            'productionByShift' => $productionByShift,
            'orderProgress' => $orderProgress,
            'machines' => $machines,
            'todayRollsByMachine' => $todayRollsByMachine,
            'qcBreakdown' => $qcBreakdown,
            'totalQcInspections' => $totalQcInspections,
            'qcPassRate' => $qcPassRate,
            'deliveryBreakdown' => $deliveryBreakdown,
            'deliveryTotals' => $deliveryTotals,
            'contractBonSummary' => $contractBonSummary,
            'contractBonPeriodTotals' => $contractBonPeriodTotals,
        ]);
    }

    /**
     * Tampilkan Laporan Eksekutif Pemilik (menggunakan data dashboard lengkap).
     */
    public function ownerReports(Request $request): View
    {
        return $this->index($request)->with('headerTitle', 'LAPORAN EKSEKUTIF PEMILIK');
    }

    /**
     * Tampilkan Dashboard Operasional khusus Operator.
     */
    public function operator(): View
    {
        $machines = DB::table('machines')
            ->select(
                'machines.*',
                DB::raw('(SELECT COUNT(*) FROM machine_downtime WHERE machine_downtime.machine_id = machines.id AND machine_downtime.status = "OPEN") as active_downtimes')
            )
            ->orderBy('machine_code')
            ->get();

        $totalMachines = $machines->count();
        $runningMachines = $machines->filter(fn ($m) => in_array(strtoupper($m->status), ['RUNNING', 'ACTIVE']) && (int) $m->active_downtimes === 0)->count();
        $downMachines = $machines->filter(fn ($m) => strtoupper($m->status) === 'DOWN' || (int) $m->active_downtimes > 0)->count();
        $maintenanceMachines = $machines->filter(fn ($m) => strtoupper($m->status) === 'MAINTENANCE')->count();

        $productionTodayRolls = DB::table('production_rolls')
            ->whereDate('production_datetime', today())
            ->whereNotIn('status', ['CANCELLED', 'REJECTED'])
            ->count();

        $activePlans = ProductionPlan::with(['order.customer', 'machine', 'shift', 'orderItem.grammage'])
            ->whereIn('status', [ProductionPlan::STATUS_PLANNED, ProductionPlan::STATUS_IN_PROGRESS])
            ->orderBy('planned_date', 'desc')
            ->orderBy('machine_id', 'asc')
            ->limit(6)
            ->get();

        return view('dashboard.operator', [
            'user' => Auth::user()->load('role'),
            'headerTitle' => 'LANTAI PRODUKSI (OPERATOR)',
            'machines' => $machines,
            'totalMachines' => $totalMachines,
            'runningMachines' => $runningMachines,
            'downMachines' => $downMachines,
            'maintenanceMachines' => $maintenanceMachines,
            'todayRolls' => $productionTodayRolls,
            'activePlans' => $activePlans,
        ]);
    }
}
