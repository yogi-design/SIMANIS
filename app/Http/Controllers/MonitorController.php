<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ProductionPlan;
use App\Models\ProductionRoll;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MonitorController extends Controller
{
    /**
     * Halaman Production Monitor (Real-Time Output & SPK Aktif).
     */
    public function production(): View
    {
        $today = today()->toDateString();

        $todayStats = DB::table('production_rolls')
            ->whereDate('production_datetime', $today)
            ->whereNotIn('status', ['CANCELLED', 'REJECTED'])
            ->selectRaw('COALESCE(SUM(weight_kg), 0) as total_kg, COUNT(*) as total_rolls')
            ->first();

        $activePlans = ProductionPlan::with(['order.customer', 'orderItem.grammage', 'machine', 'shift', 'operator'])
            ->whereIn('status', [ProductionPlan::STATUS_PLANNED, ProductionPlan::STATUS_IN_PROGRESS])
            ->orderBy('planned_date', 'desc')
            ->orderBy('machine_id', 'asc')
            ->get();

        $activeOrders = Order::with(['customer', 'items'])
            ->whereIn('status', [
                Order::STATUS_CONFIRMED,
                Order::STATUS_PLANNED,
                Order::STATUS_IN_PRODUCTION,
                Order::STATUS_QC,
                Order::STATUS_READY_TO_SHIP,
            ])
            ->orderBy('deadline', 'asc')
            ->limit(10)
            ->get();

        $recentRolls = ProductionRoll::with(['order.customer', 'machine', 'shift', 'operator', 'orderItem.grammage'])
            ->orderBy('production_datetime', 'desc')
            ->orderBy('id', 'desc')
            ->limit(15)
            ->get();

        $shiftSummary = DB::table('shifts')
            ->leftJoin('production_rolls', function ($join) use ($today) {
                $join->on('production_rolls.shift_id', '=', 'shifts.id')
                    ->whereDate('production_rolls.production_datetime', $today)
                    ->whereNotIn('production_rolls.status', ['CANCELLED', 'REJECTED']);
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

        return view('monitor.production', [
            'headerTitle' => 'MONITOR PRODUKSI HARIAN',
            'todayKg' => (float) ($todayStats->total_kg ?? 0),
            'todayRolls' => (int) ($todayStats->total_rolls ?? 0),
            'activePlans' => $activePlans,
            'activeOrders' => $activeOrders,
            'recentRolls' => $recentRolls,
            'shiftSummary' => $shiftSummary,
        ]);
    }

    /**
     * Halaman Machine Monitor (Status & Utilisasi Seluruh Mesin).
     */
    public function machines(): View
    {
        $today = today()->toDateString();

        $machines = DB::table('machines')
            ->select(
                'machines.*',
                DB::raw('(SELECT COUNT(*) FROM machine_downtime WHERE machine_downtime.machine_id = machines.id AND machine_downtime.status = "OPEN") as active_downtimes'),
                DB::raw('(SELECT COUNT(*) FROM production_issues WHERE production_issues.machine_id = machines.id AND production_issues.status = "OPEN") as open_issues'),
                DB::raw('(SELECT next_maintenance_date FROM machine_maintenance WHERE machine_maintenance.machine_id = machines.id AND machine_maintenance.status != "CANCELLED" AND next_maintenance_date IS NOT NULL ORDER BY next_maintenance_date ASC LIMIT 1) as next_maintenance'),
                DB::raw("(SELECT COALESCE(SUM(weight_kg), 0) FROM production_rolls WHERE production_rolls.machine_id = machines.id AND DATE(production_datetime) = '{$today}' AND status NOT IN ('CANCELLED', 'REJECTED')) as today_kg"),
                DB::raw("(SELECT COUNT(*) FROM production_rolls WHERE production_rolls.machine_id = machines.id AND DATE(production_datetime) = '{$today}' AND status NOT IN ('CANCELLED', 'REJECTED')) as today_rolls")
            )
            ->orderBy('machines.machine_code')
            ->get();

        $activePlansByMachine = ProductionPlan::with(['order.customer', 'shift', 'operator'])
            ->whereDate('planned_date', $today)
            ->whereIn('status', [ProductionPlan::STATUS_PLANNED, ProductionPlan::STATUS_IN_PROGRESS])
            ->get()
            ->groupBy('machine_id');

        $summary = [
            'total' => $machines->count(),
            'running' => $machines->filter(fn ($m) => in_array(strtoupper($m->status), ['RUNNING', 'ACTIVE']) && $m->active_downtimes == 0)->count(),
            'maintenance' => $machines->filter(fn ($m) => strtoupper($m->status) === 'MAINTENANCE')->count(),
            'down' => $machines->filter(fn ($m) => strtoupper($m->status) === 'DOWN' || $m->active_downtimes > 0)->count(),
        ];

        return view('monitor.machines', [
            'headerTitle' => 'MONITOR MESIN RAJUT',
            'machines' => $machines,
            'activePlansByMachine' => $activePlansByMachine,
            'summary' => $summary,
        ]);
    }
}
