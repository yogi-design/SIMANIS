<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ProductionRoll;
use App\Models\QualityControl;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QualityControlController extends Controller
{
    /**
     * Tampilkan daftar inspeksi Quality Control dan daftar roll yang menunggu QC (Pending QC).
     */
    public function index(Request $request): View
    {
        $currentTab = $request->query('tab', 'all'); // 'all', 'pending', 'pass', 'hold', 'reject', 'rework'
        $search = $request->query('search');
        $date = $request->query('date');

        // Ringkasan Statistik QC
        $stats = [
            'pending_count' => ProductionRoll::whereDoesntHave('qualityControls')->count(),
            'pending_kg' => (float) ProductionRoll::whereDoesntHave('qualityControls')->sum('weight_kg'),
            'passed_count' => QualityControl::where('result', QualityControl::RESULT_PASS)->count(),
            'passed_kg' => (float) ProductionRoll::whereHas('qualityControls', function ($q) {
                $q->where('result', QualityControl::RESULT_PASS);
            })->sum('weight_kg'),
            'hold_count' => QualityControl::where('result', QualityControl::RESULT_HOLD)->count(),
            'hold_kg' => (float) ProductionRoll::whereHas('qualityControls', function ($q) {
                $q->where('result', QualityControl::RESULT_HOLD);
            })->sum('weight_kg'),
            'rejected_count' => QualityControl::where('result', QualityControl::RESULT_REJECT)->count(),
            'rejected_kg' => (float) ProductionRoll::whereHas('qualityControls', function ($q) {
                $q->where('result', QualityControl::RESULT_REJECT);
            })->sum('weight_kg'),
            'rework_count' => QualityControl::where('result', QualityControl::RESULT_REWORK)->count(),
            'rework_kg' => (float) ProductionRoll::whereHas('qualityControls', function ($q) {
                $q->where('result', QualityControl::RESULT_REWORK);
            })->sum('weight_kg'),
        ];

        // Query untuk Tab PENDING QC (Roll yang belum diinspeksi)
        if ($currentTab === 'pending') {
            $pendingQuery = ProductionRoll::with([
                'order.customer',
                'orderItem.grammage',
                'orderItem.yarn',
                'machine',
                'shift',
                'operator'
            ])->whereDoesntHave('qualityControls');

            if ($search) {
                $pendingQuery->where(function ($q) use ($search) {
                    $q->where('roll_number', 'LIKE', "%{$search}%")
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

            if ($date) {
                $pendingQuery->whereDate('production_datetime', $date);
            }

            $items = $pendingQuery->orderBy('production_datetime', 'asc')->paginate(15)->withQueryString();

            return view('quality_controls.index', compact('items', 'stats', 'currentTab'));
        }

        // Query untuk Tab Hasil Inspeksi QC (Passed, Hold, Rejected, Rework, atau Semua)
        $qcQuery = QualityControl::with([
            'roll.order.customer',
            'roll.orderItem.grammage',
            'roll.orderItem.yarn',
            'roll.machine',
            'roll.shift',
            'roll.operator',
            'inspector'
        ]);

        if (in_array(strtoupper($currentTab), ['PASS', 'HOLD', 'REJECT', 'REWORK'])) {
            $qcQuery->where('result', strtoupper($currentTab));
        }

        if ($search) {
            $qcQuery->where(function ($q) use ($search) {
                $q->where('notes', 'LIKE', "%{$search}%")
                    ->orWhereHas('roll', function ($rq) use ($search) {
                        $rq->where('roll_number', 'LIKE', "%{$search}%")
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
            });
        }

        if ($date) {
            $qcQuery->whereDate('qc_date', $date);
        }

        $items = $qcQuery->orderBy('qc_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('quality_controls.index', compact('items', 'stats', 'currentTab'));
    }

    /**
     * Tampilkan form inspeksi Quality Control baru.
     * QC HANYA DAPAT DILAKUKAN TERHADAP PRODUCTION ROLL.
     */
    public function create(Request $request): View
    {
        // Ambil daftar roll yang memenuhi syarat inspeksi
        // Prioritaskan roll yang belum memiliki QC (Pending) atau roll tertentu yang diminta via query
        $selectedRollId = $request->query('roll_id');

        $candidateRolls = ProductionRoll::with([
            'order.customer',
            'orderItem.grammage',
            'orderItem.yarn',
            'machine',
            'shift',
            'operator'
        ])
        ->whereDoesntHave('qualityControls')
        ->orWhere('id', $selectedRollId)
        ->orderBy('production_datetime', 'desc')
        ->get();

        $selectedRoll = null;
        if ($selectedRollId) {
            $selectedRoll = ProductionRoll::with([
                'order.customer',
                'orderItem.grammage',
                'orderItem.yarn',
                'machine',
                'shift',
                'operator'
            ])->find($selectedRollId);
        }

        if (! $selectedRoll && $candidateRolls->isNotEmpty()) {
            $selectedRoll = $candidateRolls->first();
            $selectedRollId = $selectedRoll->id;
        }

        $results = QualityControl::RESULTS;
        $inspectors = User::where('status', 'ACTIVE')->orderBy('username')->get();

        return view('quality_controls.create', compact(
            'candidateRolls',
            'selectedRoll',
            'selectedRollId',
            'results',
            'inspectors'
        ));
    }

    /**
     * Simpan hasil inspeksi Quality Control baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'roll_id' => ['required', 'exists:production_rolls,id'],
            'qc_date' => ['required', 'date'],
            'qc_by' => ['nullable', 'exists:users,id'],
            'hole_count' => ['nullable', 'integer', 'min:0'],
            'broken_needle_length' => ['nullable', 'numeric', 'min:0'],
            'result' => ['required', 'in:HOLD,PASS,REJECT,REWORK'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'roll_id.required' => 'Roll produksi wajib dipilih.',
            'roll_id.exists' => 'Roll produksi tidak valid dalam database.',
            'qc_date.required' => 'Tanggal inspeksi QC wajib diisi.',
            'result.required' => 'Hasil keputusan QC (PASS/HOLD/REJECT/REWORK) wajib dipilih.',
            'result.in' => 'Hasil keputusan QC harus berupa HOLD, PASS, REJECT, atau REWORK.',
            'hole_count.min' => 'Jumlah lubang cacat tidak boleh negatif.',
            'broken_needle_length.min' => 'Panjang garis jarum patah tidak boleh negatif.',
        ]);

        return DB::transaction(function () use ($validated) {
            $roll = ProductionRoll::with('order')->findOrFail($validated['roll_id']);

            $qc = QualityControl::create([
                'roll_id' => $roll->id,
                'qc_date' => $validated['qc_date'],
                'qc_by' => $validated['qc_by'] ?? Auth::id(),
                'hole_count' => $validated['hole_count'] ?? 0,
                'broken_needle_length' => $validated['broken_needle_length'] ?? 0.00,
                'result' => $validated['result'],
                'notes' => $validated['notes'] ?? null,
            ]);

            // Sinkronisasi status pada tabel production_rolls
            $newRollStatus = match ($validated['result']) {
                QualityControl::RESULT_PASS => ProductionRoll::STATUS_PASSED,
                QualityControl::RESULT_REJECT => ProductionRoll::STATUS_REJECTED,
                default => ProductionRoll::STATUS_INSPECTED,
            };

            $roll->update(['status' => $newRollStatus]);

            // Workflow: Majukan status order ke QC jika order saat ini masih IN_PRODUCTION
            if ($roll->order && $roll->order->status === Order::STATUS_IN_PRODUCTION) {
                $roll->order->update(['status' => Order::STATUS_QC]);
            }

            // Audit Log: QC Inspeksi Baru
            \App\Models\AuditLog::record(
                action: \App\Models\AuditLog::ACTION_QC,
                tableName: 'quality_controls',
                recordId: $qc->id,
                oldValues: null,
                newValues: [
                    'roll_id' => $qc->roll_id,
                    'roll_number' => $roll->roll_number,
                    'result' => $qc->result,
                    'hole_count' => $qc->hole_count,
                    'broken_needle_length' => $qc->broken_needle_length,
                ],
                reason: 'Pemeriksaan uji mutu kain roll baru'
            );

            $message = match ($validated['result']) {
                QualityControl::RESULT_PASS => "Roll {$roll->roll_number} dinyatakan Lolos QC (PASS) dan SIAP untuk proses pengiriman (delivery).",
                QualityControl::RESULT_HOLD => "Roll {$roll->roll_number} masuk status HOLD (Karantina). DILARANG masuk proses pengiriman normal.",
                QualityControl::RESULT_REJECT => "Roll {$roll->roll_number} berstatus REJECT (Ditolak). DILARANG masuk proses pengiriman normal.",
                QualityControl::RESULT_REWORK => "Roll {$roll->roll_number} berstatus REWORK (Perlu Penanganan). DILARANG masuk proses pengiriman normal.",
            };

            return redirect()->route('quality-controls.show', $qc)->with('success', $message);
        });
    }

    /**
     * Tampilkan detail hasil inspeksi QC lengkap.
     */
    public function show(QualityControl $qualityControl): View
    {
        $qualityControl->load([
            'roll.order.customer',
            'roll.orderItem.grammage',
            'roll.orderItem.yarn',
            'roll.machine',
            'roll.shift',
            'roll.operator',
            'roll.yarnBatch',
            'inspector'
        ]);

        return view('quality_controls.show', compact('qualityControl'));
    }

    /**
     * Tampilkan form edit hasil inspeksi QC.
     */
    public function edit(QualityControl $qualityControl): View
    {
        $qualityControl->load(['roll.order.customer', 'roll.machine', 'inspector']);
        $results = QualityControl::RESULTS;
        $inspectors = User::where('status', 'ACTIVE')->orderBy('username')->get();

        return view('quality_controls.edit', compact('qualityControl', 'results', 'inspectors'));
    }

    /**
     * Perbarui evaluasi hasil inspeksi QC.
     */
    public function update(Request $request, QualityControl $qualityControl): RedirectResponse
    {
        $validated = $request->validate([
            'qc_date' => ['required', 'date'],
            'qc_by' => ['nullable', 'exists:users,id'],
            'hole_count' => ['nullable', 'integer', 'min:0'],
            'broken_needle_length' => ['nullable', 'numeric', 'min:0'],
            'result' => ['required', 'in:HOLD,PASS,REJECT,REWORK'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        return DB::transaction(function () use ($validated, $qualityControl, $request) {
            $oldResult = $qualityControl->result;
            $newResult = $validated['result'];
            $reason = $validated['reason'] ?? $validated['notes'] ?? 'Pembaruan hasil evaluasi inspeksi QC';

            $qualityControl->update([
                'qc_date' => $validated['qc_date'],
                'qc_by' => $validated['qc_by'] ?? Auth::id(),
                'hole_count' => $validated['hole_count'] ?? 0,
                'broken_needle_length' => $validated['broken_needle_length'] ?? 0.00,
                'result' => $newResult,
                'notes' => $validated['notes'] ?? null,
            ]);

            // Sinkronisasi status roll
            $roll = $qualityControl->roll;
            if ($roll) {
                $newRollStatus = match ($newResult) {
                    QualityControl::RESULT_PASS => ProductionRoll::STATUS_PASSED,
                    QualityControl::RESULT_REJECT => ProductionRoll::STATUS_REJECTED,
                    default => ProductionRoll::STATUS_INSPECTED,
                };
                $roll->update(['status' => $newRollStatus]);
            }

            // Audit Log: Perubahan penting quality_controls.result
            \App\Models\AuditLog::logCriticalChange(
                action: \App\Models\AuditLog::ACTION_QC,
                tableName: 'quality_controls',
                recordId: $qualityControl->id,
                field: 'result',
                oldValue: $oldResult,
                newValue: $newResult,
                reason: $reason
            );

            return redirect()->route('quality-controls.show', $qualityControl)
                ->with('success', "Data hasil QC roll {$qualityControl->roll?->roll_number} berhasil diperbarui.");
        });
    }

    /**
     * API: Ambil spesifikasi roll untuk preview interaktif form (AJAX/Alpine).
     */
    public function getRollDetails(ProductionRoll $productionRoll): JsonResponse
    {
        $productionRoll->load([
            'order.customer',
            'orderItem.grammage',
            'orderItem.yarn',
            'machine',
            'shift',
            'operator'
        ]);

        return response()->json([
            'id' => $productionRoll->id,
            'roll_number' => $productionRoll->roll_number,
            'weight_kg' => (float) $productionRoll->weight_kg,
            'order_number' => $productionRoll->order?->order_number ?? '-',
            'customer_name' => $productionRoll->order?->customer?->customer_name ?? '-',
            'customer_code' => $productionRoll->order?->customer?->customer_code ?? '-',
            'machine_code' => $productionRoll->machine?->machine_code ?? '-',
            'machine_name' => $productionRoll->machine?->machine_name ?? '-',
            'shift_name' => $productionRoll->shift?->shift_name ?? '-',
            'operator_name' => $productionRoll->operator?->employee_name ?? 'Belum Ditentukan',
            'grammage' => ($productionRoll->orderItem?->grammage?->value_gram ?? 0) . ' gr (' . ($productionRoll->orderItem?->grammage?->grammage_code ?? '-') . ')',
            'yarn' => $productionRoll->orderItem?->yarn?->yarn_name ?? 'Bebas / Sesuai Pasokan',
            'production_date' => $productionRoll->production_datetime?->format('d/m/Y H:i') ?? '-',
        ]);
    }
}
