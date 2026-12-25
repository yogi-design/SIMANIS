<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Machine;
use App\Models\MachineDowntime;
use App\Models\MachineMaintenance;
use App\Models\ProductionIssue;
use App\Models\ProductionPlan;
use App\Models\ProductionRoll;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MachineMaintenanceController extends Controller
{
    /**
     * Dashboard Perawatan & Status Mesin (Maintenance Control Center).
     */
    public function index(Request $request): View
    {
        $currentTab = $request->query('tab', 'schedule'); // schedule, history, downtime, issues
        $machineFilter = $request->query('machine_id');

        // 1. Data Mesin & Visual Status (RUNNING, MAINTENANCE, DOWN, INACTIVE)
        $machines = Machine::with([
            'latestMaintenance',
            'nextScheduledMaintenance',
            'activeDowntime'
        ])->orderBy('machine_code')->get();

        // 2. Metrik Dashboard Maintenance
        // - Last Maintenance
        $lastMaintenance = MachineMaintenance::with('machine')
            ->where('status', MachineMaintenance::STATUS_COMPLETED)
            ->orderBy('maintenance_date', 'desc')
            ->orderBy('id', 'desc')
            ->first();

        // - Next Maintenance terdekat
        $nextMaintenance = MachineMaintenance::with('machine')
            ->whereNotNull('next_maintenance_date')
            ->where('next_maintenance_date', '>=', now()->toDateString())
            ->where('status', '!=', MachineMaintenance::STATUS_CANCELLED)
            ->orderBy('next_maintenance_date', 'asc')
            ->first();

        // - Downtime Today (Total menit hari ini)
        $todayDowntimes = MachineDowntime::whereDate('start_datetime', now()->toDateString())->get();
        $downtimeTodayMinutes = $todayDowntimes->sum(function ($dt) {
            return $dt->duration_minutes ?? $dt->calculateDuration();
        });

        // - Downtime This Month (Total menit bulan ini)
        $monthDowntimes = MachineDowntime::whereMonth('start_datetime', now()->month)
            ->whereYear('start_datetime', now()->year)
            ->get();
        $downtimeMonthMinutes = $monthDowntimes->sum(function ($dt) {
            return $dt->duration_minutes ?? $dt->calculateDuration();
        });

        // 3. Peringatan Jadwal Maintenance (Warning jika maintenance mendekati jadwal <= 7 hari atau overdue)
        $approachingMaintenances = MachineMaintenance::with('machine')
            ->whereNotNull('next_maintenance_date')
            ->where('status', '!=', MachineMaintenance::STATUS_CANCELLED)
            ->where('next_maintenance_date', '<=', now()->addDays(7)->toDateString())
            ->orderBy('next_maintenance_date', 'asc')
            ->get();

        $overdueCount = $approachingMaintenances->filter(fn($m) => $m->isOverdue())->count();
        $approachingCount = $approachingMaintenances->filter(fn($m) => ! $m->isOverdue())->count();

        // 4. Data untuk Tab Konten
        // Tab A: Maintenance Schedule (Terjadwal & Mendatang)
        $schedulesQuery = MachineMaintenance::with(['machine', 'creator'])
            ->whereIn('status', [MachineMaintenance::STATUS_SCHEDULED, MachineMaintenance::STATUS_IN_PROGRESS]);
        if ($machineFilter) {
            $schedulesQuery->where('machine_id', $machineFilter);
        }
        $schedules = $schedulesQuery->orderBy('maintenance_date', 'asc')->paginate(10, ['*'], 'schedules_page');

        // Tab B: Maintenance History (Riwayat Selesai)
        $historyQuery = MachineMaintenance::with(['machine', 'creator'])
            ->whereIn('status', [MachineMaintenance::STATUS_COMPLETED, MachineMaintenance::STATUS_CANCELLED]);
        if ($machineFilter) {
            $historyQuery->where('machine_id', $machineFilter);
        }
        $histories = $historyQuery->orderBy('maintenance_date', 'desc')->paginate(10, ['*'], 'history_page');

        // Tab C: Downtime Tracking
        $downtimeQuery = MachineDowntime::with(['machine', 'reporter']);
        if ($machineFilter) {
            $downtimeQuery->where('machine_id', $machineFilter);
        }
        $downtimes = $downtimeQuery->orderBy('start_datetime', 'desc')->paginate(10, ['*'], 'downtime_page');

        // Tab D: Production Issues
        $issuesQuery = ProductionIssue::with(['machine', 'roll', 'plan', 'reporter', 'resolver']);
        if ($machineFilter) {
            $issuesQuery->where('machine_id', $machineFilter);
        }
        $issues = $issuesQuery->orderBy('issue_date', 'desc')->paginate(10, ['*'], 'issues_page');

        return view('maintenance.index', compact(
            'machines',
            'lastMaintenance',
            'nextMaintenance',
            'todayDowntimes',
            'downtimeTodayMinutes',
            'downtimeMonthMinutes',
            'approachingMaintenances',
            'overdueCount',
            'approachingCount',
            'schedules',
            'histories',
            'downtimes',
            'issues',
            'currentTab',
            'machineFilter'
        ));
    }

    /**
     * Simpan jadwal / pelaksanaan perawatan mesin baru (Machine Maintenance).
     */
    public function storeMaintenance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'machine_id' => ['required', 'exists:machines,id'],
            'maintenance_date' => ['required', 'date'],
            'maintenance_type' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'technician' => ['nullable', 'string', 'max:150'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'next_maintenance_date' => ['nullable', 'date', 'after:maintenance_date'],
            'status' => ['required', 'in:SCHEDULED,IN_PROGRESS,COMPLETED'],
            'update_machine_status' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'machine_id.required' => 'Mesin wajib dipilih.',
            'maintenance_date.required' => 'Tanggal perawatan wajib diisi.',
            'maintenance_type.required' => 'Jenis perawatan wajib dipilih.',
            'next_maintenance_date.after' => 'Jadwal berikutnya harus setelah tanggal perawatan saat ini.',
        ]);

        return DB::transaction(function () use ($validated, $request) {
            $maintenance = MachineMaintenance::create([
                'machine_id' => $validated['machine_id'],
                'maintenance_date' => $validated['maintenance_date'],
                'maintenance_type' => $validated['maintenance_type'],
                'description' => $validated['description'] ?? null,
                'technician' => $validated['technician'] ?? null,
                'cost' => $validated['cost'] ?? 0.00,
                'next_maintenance_date' => $validated['next_maintenance_date'] ?? null,
                'status' => $validated['status'],
                'created_by' => Auth::id(),
                'notes' => $validated['notes'] ?? null,
            ]);

            // Sinkronisasi status mesin jika sedang berjalan (IN_PROGRESS) atau jika diminta
            $machine = Machine::findOrFail($validated['machine_id']);
            if ($validated['status'] === MachineMaintenance::STATUS_IN_PROGRESS) {
                $machine->update(['status' => Machine::STATUS_MAINTENANCE]);
            } elseif ($validated['status'] === MachineMaintenance::STATUS_COMPLETED && $machine->status === Machine::STATUS_MAINTENANCE) {
                $machine->update(['status' => Machine::STATUS_RUNNING]);
            }

            // Audit Log: MAINTENANCE (store)
            AuditLog::record(
                action: AuditLog::ACTION_MAINTENANCE,
                tableName: 'machine_maintenance',
                recordId: $maintenance->id,
                oldValues: null,
                newValues: [
                    'machine_id' => $maintenance->machine_id,
                    'machine_code' => $machine->machine_code,
                    'maintenance_type' => $maintenance->maintenance_type,
                    'status' => $maintenance->status,
                    'maintenance_date' => is_string($maintenance->maintenance_date) ? $maintenance->maintenance_date : $maintenance->maintenance_date?->toDateString(),
                ],
                reason: 'Pencatatan jadwal / pelaksanaan perawatan mesin'
            );

            return back()->with('success', "Catatan perawatan mesin {$machine->machine_code} berhasil disimpan!");
        });
    }

    /**
     * Update status tahapan perawatan (misal dari SCHEDULED -> IN_PROGRESS -> COMPLETED).
     */
    public function updateMaintenanceStatus(Request $request, MachineMaintenance $maintenance): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:SCHEDULED,IN_PROGRESS,COMPLETED,CANCELLED'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'technician' => ['nullable', 'string', 'max:150'],
            'next_maintenance_date' => ['nullable', 'date'],
        ]);

        $oldStatus = $maintenance->status;

        return DB::transaction(function () use ($validated, $oldStatus, $maintenance) {
            $updateData = ['status' => $validated['status']];

            if (isset($validated['cost'])) {
                $updateData['cost'] = $validated['cost'];
            }
            if (isset($validated['technician'])) {
                $updateData['technician'] = $validated['technician'];
            }
            if (isset($validated['next_maintenance_date'])) {
                $updateData['next_maintenance_date'] = $validated['next_maintenance_date'];
            }

            $maintenance->update($updateData);

            // Sinkronisasi status mesin
            $machine = $maintenance->machine;
            if ($machine) {
                if ($validated['status'] === MachineMaintenance::STATUS_IN_PROGRESS) {
                    $machine->update(['status' => Machine::STATUS_MAINTENANCE]);
                } elseif ($validated['status'] === MachineMaintenance::STATUS_COMPLETED && $machine->status === Machine::STATUS_MAINTENANCE) {
                    $machine->update(['status' => Machine::STATUS_RUNNING]);
                }
            }

            // Audit Log: MAINTENANCE (update status)
            AuditLog::record(
                action: AuditLog::ACTION_MAINTENANCE,
                tableName: 'machine_maintenance',
                recordId: $maintenance->id,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => $validated['status']],
                reason: "Pembaruan status perawatan mesin {$machine?->machine_code} ke {$validated['status']}"
            );

            return back()->with('success', "Status perawatan mesin {$machine?->machine_code} berhasil diperbarui menjadi {$maintenance->status_label}!");
        });
    }

    /**
     * Catat kejadian Downtime baru (Mesin Berhenti / Rusak / DOWN).
     */
    public function storeDowntime(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'machine_id' => ['required', 'exists:machines,id'],
            'start_datetime' => ['required', 'date'],
            'end_datetime' => ['nullable', 'date', 'after:start_datetime'],
            'reason' => ['required', 'string', 'max:255'],
            'action_taken' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'machine_id.required' => 'Mesin wajib dipilih.',
            'start_datetime.required' => 'Waktu mulai downtime wajib diisi.',
            'reason.required' => 'Alasan / penyebab downtime wajib diisi.',
            'end_datetime.after' => 'Waktu selesai harus setelah waktu mulai downtime.',
        ]);

        return DB::transaction(function () use ($validated) {
            $machine = Machine::findOrFail($validated['machine_id']);

            $start = Carbon::parse($validated['start_datetime']);
            $end = ! empty($validated['end_datetime']) ? Carbon::parse($validated['end_datetime']) : null;
            $duration = $end ? max(0, (int) $start->diffInMinutes($end)) : null;

            $status = $end ? MachineDowntime::STATUS_RESOLVED : MachineDowntime::STATUS_OPEN;

            $downtime = MachineDowntime::create([
                'machine_id' => $machine->id,
                'start_datetime' => $start,
                'end_datetime' => $end,
                'duration_minutes' => $duration,
                'reason' => $validated['reason'],
                'action_taken' => $validated['action_taken'] ?? null,
                'status' => $status,
                'reported_by' => Auth::id(),
                'notes' => $validated['notes'] ?? null,
            ]);

            // Jika downtime masih OPEN, otomatis ubah status mesin ke DOWN!
            if ($status === MachineDowntime::STATUS_OPEN) {
                $machine->update(['status' => Machine::STATUS_DOWN]);
            }

            // Audit Log: MAINTENANCE (store downtime)
            AuditLog::record(
                action: AuditLog::ACTION_MAINTENANCE,
                tableName: 'machine_downtime',
                recordId: $downtime->id,
                oldValues: null,
                newValues: [
                    'machine_id' => $machine->id,
                    'machine_code' => $machine->machine_code,
                    'start_datetime' => $start->toDateTimeString(),
                    'reason' => $validated['reason'],
                    'status' => $status,
                ],
                reason: "Pencatatan downtime mesin: {$validated['reason']}"
            );

            return back()->with('success', "Downtime mesin {$machine->machine_code} berhasil dicatat!");
        });
    }

    /**
     * Selesaikan kejadian downtime (Resolve Downtime -> kembalikan status mesin ke RUNNING).
     */
    public function resolveDowntime(Request $request, MachineDowntime $downtime): RedirectResponse
    {
        $validated = $request->validate([
            'end_datetime' => ['required', 'date', 'after:' . $downtime->start_datetime],
            'action_taken' => ['nullable', 'string', 'max:1000'],
        ], [
            'end_datetime.required' => 'Waktu selesai pemulihan wajib diisi.',
            'end_datetime.after' => 'Waktu selesai harus setelah waktu mulai downtime.',
        ]);

        return DB::transaction(function () use ($validated, $downtime) {
            $end = Carbon::parse($validated['end_datetime']);
            $duration = max(0, (int) $downtime->start_datetime->diffInMinutes($end));

            $downtime->update([
                'end_datetime' => $end,
                'duration_minutes' => $duration,
                'action_taken' => $validated['action_taken'] ?? $downtime->action_taken,
                'status' => MachineDowntime::STATUS_RESOLVED,
            ]);

            // Cek apakah mesin masih memiliki downtime terbuka lain
            $machine = $downtime->machine;
            if ($machine) {
                $hasOtherOpen = MachineDowntime::where('machine_id', $machine->id)
                    ->where('id', '!=', $downtime->id)
                    ->where('status', MachineDowntime::STATUS_OPEN)
                    ->exists();

                if (! $hasOtherOpen && $machine->status === Machine::STATUS_DOWN) {
                    $machine->update(['status' => Machine::STATUS_RUNNING]);
                }
            }

            // Audit Log: MAINTENANCE (resolve downtime)
            AuditLog::record(
                action: AuditLog::ACTION_MAINTENANCE,
                tableName: 'machine_downtime',
                recordId: $downtime->id,
                oldValues: ['status' => MachineDowntime::STATUS_OPEN],
                newValues: [
                    'status' => MachineDowntime::STATUS_RESOLVED,
                    'end_datetime' => $end->toDateTimeString(),
                    'duration_minutes' => $duration,
                    'action_taken' => $validated['action_taken'] ?? null,
                ],
                reason: "Penyelesaian downtime mesin {$machine?->machine_code}"
            );

            return back()->with('success', "Downtime mesin {$machine?->machine_code} berhasil diselesaikan ({$downtime->formatted_duration})!");
        });
    }

    /**
     * Catat kendala produksi baru (Production Issue).
     */
    public function storeIssue(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'machine_id' => ['nullable', 'exists:machines,id'],
            'production_roll_id' => ['nullable', 'exists:production_rolls,id'],
            'production_plan_id' => ['nullable', 'exists:production_plans,id'],
            'issue_date' => ['required', 'date'],
            'issue_type' => ['required', 'string', 'max:100'],
            'severity' => ['required', 'in:LOW,MEDIUM,HIGH,CRITICAL'],
            'description' => ['nullable', 'string', 'max:1000'],
            'action_taken' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', 'in:OPEN,INVESTIGATING,RESOLVED,CLOSED'],
        ], [
            'issue_date.required' => 'Tanggal & waktu kendala wajib diisi.',
            'issue_type.required' => 'Jenis kendala produksi wajib diisi.',
            'severity.required' => 'Tingkat keparahan kendala wajib dipilih.',
        ]);

        $issue = ProductionIssue::create([
            'machine_id' => $validated['machine_id'] ?? null,
            'production_roll_id' => $validated['production_roll_id'] ?? null,
            'production_plan_id' => $validated['production_plan_id'] ?? null,
            'issue_date' => $validated['issue_date'],
            'issue_type' => $validated['issue_type'],
            'severity' => $validated['severity'],
            'description' => $validated['description'] ?? null,
            'action_taken' => $validated['action_taken'] ?? null,
            'status' => $validated['status'] ?? ProductionIssue::STATUS_OPEN,
            'reported_by' => Auth::id(),
        ]);

        // Audit Log: MAINTENANCE (store issue)
        AuditLog::record(
            action: AuditLog::ACTION_MAINTENANCE,
            tableName: 'production_issues',
            recordId: $issue->id,
            oldValues: null,
            newValues: [
                'issue_type' => $validated['issue_type'],
                'severity' => $validated['severity'],
                'machine_id' => $validated['machine_id'] ?? null,
                'description' => $validated['description'] ?? null,
            ],
            reason: "Pencatatan kendala produksi: {$validated['issue_type']}"
        );

        return back()->with('success', "Kendala produksi berhasil dicatat!");
    }

    /**
     * Selesaikan kendala produksi (Resolve Production Issue).
     */
    public function resolveIssue(Request $request, ProductionIssue $issue): RedirectResponse
    {
        $validated = $request->validate([
            'action_taken' => ['required', 'string', 'max:1000'],
            'status' => ['required', 'in:RESOLVED,CLOSED'],
        ], [
            'action_taken.required' => 'Tindakan penanganan / perbaikan wajib diisi.',
        ]);

        $oldStatus = $issue->status;
        $issue->update([
            'action_taken' => $validated['action_taken'],
            'status' => $validated['status'],
            'resolved_by' => Auth::id(),
            'resolved_at' => now(),
        ]);

        // Audit Log: MAINTENANCE (resolve issue)
        AuditLog::record(
            action: AuditLog::ACTION_MAINTENANCE,
            tableName: 'production_issues',
            recordId: $issue->id,
            oldValues: ['status' => $oldStatus],
            newValues: [
                'status' => $validated['status'],
                'action_taken' => $validated['action_taken'],
            ],
            reason: "Penyelesaian kendala produksi #{$issue->id}"
        );

        return back()->with('success', "Kendala produksi berhasil diselesaikan!");
    }

    /**
     * Ubah status mesin secara manual (RUNNING, MAINTENANCE, DOWN, INACTIVE).
     */
    public function updateMachineStatus(Request $request, Machine $machine): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:RUNNING,ACTIVE,MAINTENANCE,DOWN,INACTIVE'],
        ]);

        $oldStatus = $machine->status;
        $newStatus = $validated['status'] === 'RUNNING' ? Machine::STATUS_RUNNING : $validated['status'];
        $machine->update(['status' => $newStatus]);

        // Audit Log: MAINTENANCE (update machine status)
        AuditLog::record(
            action: AuditLog::ACTION_MAINTENANCE,
            tableName: 'machines',
            recordId: $machine->id,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $newStatus],
            reason: "Pembaruan manual status mesin {$machine->machine_code} ke {$newStatus}"
        );

        return back()->with('success', "Status mesin {$machine->machine_code} berhasil diubah menjadi {$machine->status_label}!");
    }
}
