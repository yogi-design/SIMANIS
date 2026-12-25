<?php

namespace App\Http\Controllers;

use App\Models\ContractBon;
use App\Models\ContractBonDetail;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\DeliveryDetail;
use App\Models\OrderItem;
use App\Models\ProductionRoll;
use App\Models\QualityControl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ContractBonController extends Controller
{
    /**
     * Tampilkan daftar Kontrabon (Contract Bons) dengan metrik dan filter status.
     */
    public function index(Request $request): View
    {
        $currentStatus = $request->query('status', 'all');
        $search = $request->query('search');
        $customerId = $request->query('customer_id');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $query = ContractBon::with(['customer', 'details', 'creator', 'approver']);

        // Filter Tab Status
        if (in_array(strtoupper($currentStatus), [
            ContractBon::STATUS_DRAFT,
            ContractBon::STATUS_REVIEW,
            ContractBon::STATUS_APPROVED,
            ContractBon::STATUS_CANCELLED,
        ])) {
            $query->where('status', strtoupper($currentStatus));
        }

        // Filter Pencarian Teks
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('contract_bon_number', 'LIKE', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('customer_name', 'LIKE', "%{$search}%")
                            ->orWhere('customer_code', 'LIKE', "%{$search}%");
                    });
            });
        }

        if ($customerId) {
            $query->where('customer_id', $customerId);
        }

        if ($dateFrom) {
            $query->whereDate('period_start', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('period_end', '<=', $dateTo);
        }

        $contractBons = $query->orderBy('period_end', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        // Ringkasan Statistik Kontrabon
        $stats = [
            'total_count' => ContractBon::count(),
            'draft_count' => ContractBon::where('status', ContractBon::STATUS_DRAFT)->count(),
            'review_count' => ContractBon::where('status', ContractBon::STATUS_REVIEW)->count(),
            'approved_count' => ContractBon::where('status', ContractBon::STATUS_APPROVED)->count(),
            'total_approved_amount' => (float) ContractBon::where('status', ContractBon::STATUS_APPROVED)->sum('total_amount'),
            'total_approved_weight' => (float) ContractBon::where('status', ContractBon::STATUS_APPROVED)->sum('total_weight_kg'),
            'cancelled_count' => ContractBon::where('status', ContractBon::STATUS_CANCELLED)->count(),
        ];

        $customers = Customer::where('status', 'ACTIVE')->orderBy('customer_name')->get();

        return view('contract_bons.index', compact('contractBons', 'stats', 'currentStatus', 'customers'));
    }

    /**
     * Tampilkan form pembuatan Kontrabon baru.
     * Hanya produksi yang:
     * 1. QC PASS
     * 2. Sudah masuk delivery
     * 3. Belum pernah masuk kontrabon
     */
    public function create(Request $request): View
    {
        $prospectiveNumber = ContractBon::generateContractBonNumber();
        $customers = Customer::where('status', 'ACTIVE')->orderBy('customer_name')->get();

        $selectedCustomerId = $request->query('customer_id');
        $periodStart = $request->query('period_start', now()->startOfMonth()->toDateString());
        $periodEnd = $request->query('period_end', now()->toDateString());

        $billableRolls = collect();
        if ($selectedCustomerId && $periodStart && $periodEnd) {
            $billableRolls = $this->queryBillableRolls((int) $selectedCustomerId, $periodStart, $periodEnd);
        }

        return view('contract_bons.create', compact(
            'prospectiveNumber',
            'customers',
            'selectedCustomerId',
            'periodStart',
            'periodEnd',
            'billableRolls'
        ));
    }

    /**
     * Simpan Kontrabon baru beserta rincian roll yang ditagihkan.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'rolls' => ['required', 'array', 'min:1'],
            'rolls.*' => ['required', 'exists:production_rolls,id'],
            'status' => ['nullable', 'in:DRAFT,REVIEW'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'customer_id.required' => 'Pelanggan (Customer) wajib dipilih.',
            'period_start.required' => 'Periode awal tagihan wajib diisi.',
            'period_end.required' => 'Periode akhir tagihan wajib diisi.',
            'period_end.after_or_equal' => 'Periode akhir harus sama atau setelah periode awal.',
            'rolls.required' => 'Minimal satu roll kain hasil produksi yang sudah terkirim harus dipilih.',
            'rolls.min' => 'Pilih minimal satu roll kain untuk ditagihkan.',
        ]);

        return DB::transaction(function () use ($validated) {
            $customerId = (int) $validated['customer_id'];
            $periodStart = $validated['period_start'];
            $periodEnd = $validated['period_end'];

            // Ambil roll yang dipilih dengan eager-loading relasi pendukung
            $selectedRolls = ProductionRoll::with(['orderItem', 'deliveryDetail.delivery', 'latestQc'])
                ->whereIn('id', $validated['rolls'])
                ->get();

            $totalWeightKg = 0;
            $totalAmount = 0;
            $billableDetails = [];

            foreach ($selectedRolls as $roll) {
                // ATURAN 1: QC PASS
                if (! $roll->isEligibleForDelivery()) {
                    return back()->withInput()->with('error', "Roll {$roll->roll_number} belum lolos QC PASS. Hanya roll dengan QC PASS yang dapat dibuatkan kontrabon!");
                }

                // ATURAN 2: SUDAH MASUK DELIVERY
                $deliveryDetail = $roll->deliveryDetail;
                if (! $deliveryDetail || ! $deliveryDetail->delivery) {
                    return back()->withInput()->with('error', "Roll {$roll->roll_number} belum masuk delivery / surat jalan. Jangan memasukkan produksi yang belum dikirim!");
                }

                $delivery = $deliveryDetail->delivery;
                if ($delivery->customer_id != $customerId) {
                    return back()->withInput()->with('error', "Roll {$roll->roll_number} pada Surat Jalan {$delivery->delivery_number} bukan milik pelanggan yang dipilih!");
                }

                if ($delivery->status === Delivery::STATUS_CANCELLED) {
                    return back()->withInput()->with('error', "Surat Jalan {$delivery->delivery_number} untuk roll {$roll->roll_number} telah dibatalkan!");
                }

                // ATURAN 3: BELUM PERNAH MASUK KONTRABON
                $alreadyInContractBon = ContractBonDetail::where('roll_id', $roll->id)
                    ->whereHas('contractBon', function ($cbq) {
                        $cbq->whereNotIn('status', [ContractBon::STATUS_CANCELLED]);
                    })
                    ->exists();

                if ($alreadyInContractBon) {
                    return back()->withInput()->with('error', "Roll {$roll->roll_number} sudah pernah ditagihkan dalam Kontrabon lain!");
                }

                // FORMULA: amount = weight_kg * tariff_per_kg
                $weightKg = (float) $roll->weight_kg;
                $tariffPerKg = (float) ($roll->orderItem?->tariff_per_kg ?? 0);
                $amount = round($weightKg * $tariffPerKg, 2);

                $totalWeightKg += $weightKg;
                $totalAmount += $amount;

                $billableDetails[] = [
                    'delivery_id' => $delivery->id,
                    'roll_id' => $roll->id,
                    'weight_kg' => $weightKg,
                    'tariff_per_kg' => $tariffPerKg,
                    'amount' => $amount,
                ];
            }

            // Nomor Kontrabon: KB-YYYYMM-XXXXX
            $contractBonNumber = ContractBon::generateContractBonNumber();
            $initialStatus = $validated['status'] ?? ContractBon::STATUS_DRAFT;

            $contractBon = ContractBon::create([
                'contract_bon_number' => $contractBonNumber,
                'customer_id' => $customerId,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'total_weight_kg' => $totalWeightKg,
                'total_amount' => $totalAmount,
                'status' => $initialStatus,
                'created_by' => Auth::id(),
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($billableDetails as $detail) {
                ContractBonDetail::create([
                    'contract_bon_id' => $contractBon->id,
                    'delivery_id' => $detail['delivery_id'],
                    'roll_id' => $detail['roll_id'],
                    'weight_kg' => $detail['weight_kg'],
                    'tariff_per_kg' => $detail['tariff_per_kg'],
                    'amount' => $detail['amount'],
                    'created_at' => now(),
                ]);
            }

            // Audit Log: CONTRACT_BON (Create)
            \App\Models\AuditLog::record(
                action: \App\Models\AuditLog::ACTION_CONTRACT_BON,
                tableName: 'contract_bons',
                recordId: $contractBon->id,
                oldValues: null,
                newValues: [
                    'contract_bon_number' => $contractBon->contract_bon_number,
                    'customer_id' => $contractBon->customer_id,
                    'status' => $contractBon->status,
                    'total_rolls' => count($billableDetails),
                    'total_weight_kg' => (float) $totalWeightKg,
                    'total_amount' => (float) $totalAmount,
                ],
                reason: 'Pembuatan dokumen Kontrabon Penagihan baru'
            );

            return redirect()->route('contract-bons.show', $contractBon)
                ->with('success', "Kontrabon {$contractBon->contract_bon_number} berhasil dibuat dengan total {$contractBon->total_rolls} roll (" . number_format($contractBon->total_weight_kg, 2) . " kg) senilai Rp " . number_format($contractBon->total_amount, 0, ',', '.') . "!");
        });
    }

    /**
     * Tampilkan detail dokumen Kontrabon resmi.
     */
    public function show(ContractBon $contractBon): View
    {
        $contractBon->load([
            'customer',
            'details.delivery',
            'details.roll.orderItem.grammage',
            'details.roll.orderItem.yarn',
            'details.roll.machine',
            'creator',
            'approver',
        ]);

        return view('contract_bons.show', compact('contractBon'));
    }

    /**
     * Tampilkan form edit Kontrabon (Hanya untuk DRAFT).
     */
    public function edit(ContractBon $contractBon): View|RedirectResponse
    {
        if (! $contractBon->canBeEdited()) {
            return redirect()->route('contract-bons.show', $contractBon)
                ->with('error', "Kontrabon {$contractBon->contract_bon_number} tidak dapat diubah karena berstatus {$contractBon->status_label}. Hanya DRAFT yang dapat diedit.");
        }

        $contractBon->load(['details.roll', 'customer']);

        $billableRolls = $this->queryBillableRolls(
            $contractBon->customer_id,
            $contractBon->period_start->toDateString(),
            $contractBon->period_end->toDateString(),
            $contractBon->id
        );

        $selectedRollIds = $contractBon->details->pluck('roll_id')->toArray();

        return view('contract_bons.edit', compact('contractBon', 'billableRolls', 'selectedRollIds'));
    }

    /**
     * Update Kontrabon dan sinkronisasi rincian roll (Hanya untuk DRAFT).
     */
    public function update(Request $request, ContractBon $contractBon): RedirectResponse
    {
        if (! $contractBon->canBeEdited()) {
            return redirect()->route('contract-bons.show', $contractBon)
                ->with('error', "Kontrabon {$contractBon->contract_bon_number} tidak dapat diubah.");
        }

        $validated = $request->validate([
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'rolls' => ['required', 'array', 'min:1'],
            'rolls.*' => ['required', 'exists:production_rolls,id'],
            'status' => ['nullable', 'in:DRAFT,REVIEW'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        return DB::transaction(function () use ($validated, $contractBon) {
            $selectedRolls = ProductionRoll::with(['orderItem', 'deliveryDetail.delivery', 'latestQc'])
                ->whereIn('id', $validated['rolls'])
                ->get();

            $totalWeightKg = 0;
            $totalAmount = 0;
            $billableDetails = [];

            foreach ($selectedRolls as $roll) {
                if (! $roll->isEligibleForDelivery()) {
                    return back()->withInput()->with('error', "Roll {$roll->roll_number} belum lolos QC PASS!");
                }

                $deliveryDetail = $roll->deliveryDetail;
                if (! $deliveryDetail || ! $deliveryDetail->delivery) {
                    return back()->withInput()->with('error', "Roll {$roll->roll_number} belum masuk pengiriman!");
                }

                // Cek bentrok dengan kontrabon aktif lain
                $alreadyInOther = ContractBonDetail::where('roll_id', $roll->id)
                    ->where('contract_bon_id', '!=', $contractBon->id)
                    ->whereHas('contractBon', function ($cbq) {
                        $cbq->whereNotIn('status', [ContractBon::STATUS_CANCELLED]);
                    })
                    ->exists();

                if ($alreadyInOther) {
                    return back()->withInput()->with('error', "Roll {$roll->roll_number} sudah dialokasikan ke Kontrabon lain!");
                }

                $weightKg = (float) $roll->weight_kg;
                $tariffPerKg = (float) ($roll->orderItem?->tariff_per_kg ?? 0);
                $amount = round($weightKg * $tariffPerKg, 2);

                $totalWeightKg += $weightKg;
                $totalAmount += $amount;

                $billableDetails[] = [
                    'delivery_id' => $deliveryDetail->delivery_id,
                    'roll_id' => $roll->id,
                    'weight_kg' => $weightKg,
                    'tariff_per_kg' => $tariffPerKg,
                    'amount' => $amount,
                ];
            }

            $contractBon->update([
                'period_start' => $validated['period_start'],
                'period_end' => $validated['period_end'],
                'total_weight_kg' => $totalWeightKg,
                'total_amount' => $totalAmount,
                'status' => $validated['status'] ?? $contractBon->status,
                'notes' => $validated['notes'] ?? null,
            ]);

            // Sinkronisasi item kontrabon
            $contractBon->details()->delete();
            foreach ($billableDetails as $detail) {
                ContractBonDetail::create([
                    'contract_bon_id' => $contractBon->id,
                    'delivery_id' => $detail['delivery_id'],
                    'roll_id' => $detail['roll_id'],
                    'weight_kg' => $detail['weight_kg'],
                    'tariff_per_kg' => $detail['tariff_per_kg'],
                    'amount' => $detail['amount'],
                    'created_at' => now(),
                ]);
            }

            return redirect()->route('contract-bons.show', $contractBon)
                ->with('success', "Kontrabon {$contractBon->contract_bon_number} berhasil diperbarui!");
        });
    }

    /**
     * Memperbarui status tahapan Kontrabon (Workflow: DRAFT -> REVIEW -> APPROVED / CANCELLED).
     */
    public function updateStatus(Request $request, ContractBon $contractBon): RedirectResponse
    {
        $allowedStatuses = [
            ContractBon::STATUS_DRAFT,
            ContractBon::STATUS_REVIEW,
            ContractBon::STATUS_APPROVED,
            ContractBon::STATUS_CANCELLED,
        ];

        $validated = $request->validate([
            'status' => ['required', 'in:' . implode(',', $allowedStatuses)],
        ]);

        $newStatus = $validated['status'];
        $oldStatus = $contractBon->status;
        $reason = $request->input('reason', "Pembaruan status Kontrabon ke {$newStatus}");

        return DB::transaction(function () use ($newStatus, $oldStatus, $reason, $contractBon) {
            $msg = '';
            if ($newStatus === ContractBon::STATUS_APPROVED) {
                $contractBon->update([
                    'status' => ContractBon::STATUS_APPROVED,
                    'approved_by' => Auth::id(),
                    'approved_at' => now(),
                ]);

                $msg = "Kontrabon {$contractBon->contract_bon_number} telah DISETUJUI (APPROVED) dan disahkan.";
            } elseif ($newStatus === ContractBon::STATUS_CANCELLED) {
                // Hapus rincian kontrabon agar roll kain terbebas dan dapat ditagihkan kembali jika diperlukan
                $contractBon->details()->delete();
                $contractBon->update([
                    'status' => ContractBon::STATUS_CANCELLED,
                ]);

                $msg = "Kontrabon {$contractBon->contract_bon_number} telah DIBATALKAN. Seluruh roll kain telah dibebaskan dari tagihan ini.";
            } else {
                $contractBon->update(['status' => $newStatus]);
                $msg = "Status Kontrabon {$contractBon->contract_bon_number} berhasil diubah menjadi {$contractBon->status_label}.";
            }

            // Audit Log: Perubahan kritis status contract_bon (old_value, new_value, user, timestamp, reason)
            \App\Models\AuditLog::logCriticalChange(
                action: \App\Models\AuditLog::ACTION_CONTRACT_BON,
                tableName: 'contract_bons',
                recordId: $contractBon->id,
                field: 'status',
                oldValue: $oldStatus,
                newValue: $newStatus,
                reason: $reason
            );

            if ($newStatus === ContractBon::STATUS_APPROVED) {
                \App\Models\AuditLog::record(
                    action: \App\Models\AuditLog::ACTION_APPROVE,
                    tableName: 'contract_bons',
                    recordId: $contractBon->id,
                    oldValues: ['status' => $oldStatus],
                    newValues: ['status' => $newStatus],
                    reason: "Persetujuan Kontrabon {$contractBon->contract_bon_number}"
                );
            }

            return back()->with('success', $msg);
        });
    }

    /**
     * API: Ambil daftar roll kain yang billable (QC PASS, sudah dikirim, belum pernah masuk kontrabon).
     */
    public function getBillableRolls(Request $request): JsonResponse
    {
        $customerId = (int) $request->query('customer_id');
        $periodStart = $request->query('period_start');
        $periodEnd = $request->query('period_end');

        if (! $customerId || ! $periodStart || ! $periodEnd) {
            return response()->json([]);
        }

        $rolls = $this->queryBillableRolls($customerId, $periodStart, $periodEnd);

        $data = $rolls->map(function ($r) {
            $weightKg = (float) $r->weight_kg;
            $tariffPerKg = (float) ($r->orderItem?->tariff_per_kg ?? 0);
            $amount = round($weightKg * $tariffPerKg, 2);

            return [
                'id' => $r->id,
                'roll_number' => $r->roll_number,
                'weight_kg' => $weightKg,
                'tariff_per_kg' => $tariffPerKg,
                'amount' => $amount,
                'delivery_id' => $r->deliveryDetail?->delivery_id,
                'delivery_number' => $r->deliveryDetail?->delivery?->delivery_number ?? '-',
                'delivery_date' => $r->deliveryDetail?->delivery?->delivery_date?->format('d/m/Y') ?? '-',
                'order_number' => $r->order?->order_number ?? '-',
                'grammage' => ($r->orderItem?->grammage?->value_gram ?? 0) . ' gr',
                'yarn' => $r->orderItem?->yarn?->yarn_name ?? '-',
            ];
        });

        return response()->json($data);
    }

    /**
     * Query roll produksi yang memenuhi syarat penagihan Kontrabon:
     * 1. QC PASS
     * 2. Sudah masuk delivery (status delivery bukan CANCELLED)
     * 3. Belum pernah masuk kontrabon aktif lain
     * 4. Sesuai customer dan rentang tanggal pengiriman
     */
    private function queryBillableRolls(int $customerId, string $periodStart, string $periodEnd, ?int $excludeContractBonId = null)
    {
        return ProductionRoll::with([
            'order',
            'orderItem.grammage',
            'orderItem.yarn',
            'machine',
            'latestQc',
            'deliveryDetail.delivery'
        ])
            // 1. Sudah masuk delivery aktif untuk customer dan tanggal pengiriman yang sesuai
            ->whereHas('deliveryDetail.delivery', function ($dq) use ($customerId, $periodStart, $periodEnd) {
                $dq->where('customer_id', $customerId)
                   ->whereDate('delivery_date', '>=', $periodStart)
                   ->whereDate('delivery_date', '<=', $periodEnd)
                   ->whereNotIn('status', [Delivery::STATUS_CANCELLED]);
            })
            // 2. QC PASS
            ->where(function ($q) {
                $q->whereHas('qualityControls', function ($qc) {
                    $qc->where('result', QualityControl::RESULT_PASS);
                })->orWhere('status', ProductionRoll::STATUS_PASSED);
            })
            // 3. Belum pernah masuk kontrabon lain
            ->where(function ($q) use ($excludeContractBonId) {
                $q->whereDoesntHave('contractBonDetail')
                  ->orWhereHas('contractBonDetail', function ($cbd) use ($excludeContractBonId) {
                      if ($excludeContractBonId) {
                          $cbd->where('contract_bon_id', $excludeContractBonId);
                      } else {
                          $cbd->whereHas('contractBon', function ($cb) {
                              $cb->where('status', ContractBon::STATUS_CANCELLED);
                          });
                      }
                  });
            })
            ->whereNotIn('status', ['REJECTED', 'CANCELLED'])
            ->get()
            ->filter(function ($roll) {
                return $roll->isEligibleForDelivery();
            })
            ->values();
    }
}
