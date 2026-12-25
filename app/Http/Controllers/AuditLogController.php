<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Tampilkan riwayat log audit aktivitas keamanan & operasional SIMANIS.
     */
    public function index(Request $request): View
    {
        $actionFilter = $request->query('action');
        $userFilter = $request->query('user_id');
        $search = $request->query('search');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $query = AuditLog::with('user.role');

        if ($actionFilter) {
            $query->where('action', strtoupper($actionFilter));
        }

        if ($userFilter) {
            $query->where('user_id', $userFilter);
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('table_name', 'LIKE', "%{$search}%")
                    ->orWhere('action', 'LIKE', "%{$search}%")
                    ->orWhere('ip_address', 'LIKE', "%{$search}%")
                    ->orWhere('record_id', 'LIKE', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('username', 'LIKE', "%{$search}%");
                    });
            });
        }

        $logs = $query->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(20)
            ->withQueryString();

        // Data filter
        $availableActions = AuditLog::ACTIONS;
        $users = User::with('role')->where('status', 'ACTIVE')->orderBy('username')->get();

        // Statistik Cepat Keamanan & Aktivitas
        $stats = [
            'total_logs' => AuditLog::count(),
            'total_logins' => AuditLog::where('action', AuditLog::ACTION_LOGIN)->count(),
            'total_critical' => AuditLog::whereIn('action', [
                AuditLog::ACTION_UPDATE,
                AuditLog::ACTION_APPROVE,
                AuditLog::ACTION_CONFIRM,
                AuditLog::ACTION_DELIVERY,
                AuditLog::ACTION_CONTRACT_BON,
            ])->count(),
            'today_activities' => AuditLog::whereDate('created_at', now()->toDateString())->count(),
        ];

        return view('audit_logs.index', compact(
            'logs',
            'availableActions',
            'users',
            'stats',
            'actionFilter',
            'userFilter',
            'search',
            'dateFrom',
            'dateTo'
        ));
    }

    /**
     * Tampilkan detail lengkap satu record audit log (mendukung AJAX modal / JSON).
     */
    public function show(AuditLog $auditLog): View|JsonResponse
    {
        $auditLog->load('user.role');

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'audit_log' => $auditLog,
            ]);
        }

        return view('audit_logs.show', compact('auditLog'));
    }
}
