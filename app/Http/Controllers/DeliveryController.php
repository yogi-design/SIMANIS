<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Delivery;
use App\Models\DeliveryDetail;
use App\Models\Order;
use App\Models\ProductionRoll;
use App\Models\QualityControl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DeliveryController extends Controller
{
    /**
     * Tampilkan daftar Surat Jalan (Deliveries) dengan filter status (Draft, Ready, Delivered, Cancelled).
     */
    public function index(Request $request): View
    {
        $currentStatus = $request->query('status', 'all');
        $search = $request->query('search');
        $date = $request->query('date');
        $customerId = $request->query('customer_id');

        $query = Delivery::with(['customer', 'order', 'details.roll', 'creator']);

        // Filter Status Tab
        if (in_array(strtoupper($currentStatus), [
            Delivery::STATUS_DRAFT,
            Delivery::STATUS_READY,
            Delivery::STATUS_DELIVERED,
            Delivery::STATUS_CANCELLED
        ])) {
            $query->where('status', strtoupper($currentStatus));
        }

        // Pencarian Teks
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('delivery_number', 'LIKE', "%{$search}%")
                    ->orWhere('vehicle_number', 'LIKE', "%{$search}%")
                    ->orWhere('driver_name', 'LIKE', "%{$search}%")
                    ->orWhere('received_by_name', 'LIKE', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('customer_name', 'LIKE', "%{$search}%");
                    })
                    ->orWhereHas('order', function ($oq) use ($search) {
                        $oq->where('order_number', 'LIKE', "%{$search}%");
                    });
            });
        }

        if ($date) {
            $query->whereDate('delivery_date', $date);
        }

        if ($customerId) {
            $query->where('customer_id', $customerId);
        }

        $deliveries = $query->orderBy('delivery_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        // Ringkasan Statistik
        $stats = [
            'total_count' => Delivery::count(),
            'draft_count' => Delivery::where('status', Delivery::STATUS_DRAFT)->count(),
            'ready_count' => Delivery::where('status', Delivery::STATUS_READY)->count(),
            'delivered_count' => Delivery::where('status', Delivery::STATUS_DELIVERED)->count(),
            'delivered_kg' => (float) DB::table('delivery_details')
                ->join('deliveries', 'delivery_details.delivery_id', '=', 'deliveries.id')
                ->where('deliveries.status', Delivery::STATUS_DELIVERED)
                ->sum('delivery_details.weight_kg'),
            'cancelled_count' => Delivery::where('status', Delivery::STATUS_CANCELLED)->count(),
        ];

        $customers = Customer::where('status', 'ACTIVE')->orderBy('customer_name')->get();

        return view('deliveries.index', compact('deliveries', 'stats', 'currentStatus', 'customers'));
    }

    /**
     * Tampilkan form pembuatan Surat Jalan baru.
     * Satu delivery hanya untuk satu order.
     * Hanya roll dengan QC PASS yang dapat dipilih.
     */
    public function create(Request $request): View
    {
        $prospectiveDeliveryNumber = Delivery::generateDeliveryNumber();

        // Ambil daftar customer yang memiliki order aktif
        $customers = Customer::where('status', 'ACTIVE')->orderBy('customer_name')->get();

        $selectedCustomerId = $request->query('customer_id');
        $selectedOrderId = $request->query('order_id');

        // Ambil order yang terkait jika customer dipilih
        $orders = collect();
        if ($selectedCustomerId) {
            $orders = Order::where('customer_id', $selectedCustomerId)
                ->whereNotIn('status', [Order::STATUS_CANCELLED])
                ->orderBy('created_at', 'desc')
                ->get();
        }

        // Ambil roll yang memenuhi syarat (QC PASS & belum pernah masuk surat jalan)
        $eligibleRolls = collect();
        if ($selectedOrderId) {
            $eligibleRolls = $this->queryEligibleRolls($selectedOrderId);
        }

        return view('deliveries.create', compact(
            'prospectiveDeliveryNumber',
            'customers',
            'orders',
            'eligibleRolls',
            'selectedCustomerId',
            'selectedOrderId'
        ));
    }

    /**
     * Simpan Surat Jalan baru beserta rincian roll yang dipilih.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'order_id' => ['required', 'exists:orders,id'],
            'delivery_date' => ['required', 'date'],
            'vehicle_number' => ['nullable', 'string', 'max:30'],
            'driver_name' => ['nullable', 'string', 'max:150'],
            'rolls' => ['required', 'array', 'min:1'],
            'rolls.*' => ['required', 'exists:production_rolls,id'],
            'status' => ['nullable', 'in:DRAFT,READY'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'customer_id.required' => 'Pelanggan (Customer) wajib dipilih.',
            'order_id.required' => 'Pesanan (Order) wajib dipilih.',
            'delivery_date.required' => 'Tanggal pengiriman wajib diisi.',
            'rolls.required' => 'Minimal satu roll kain berstatus QC PASS harus dipilih.',
            'rolls.min' => 'Pilih minimal satu roll kain untuk dikirim.',
        ]);

        return DB::transaction(function () use ($validated, $request) {
            $order = Order::findOrFail($validated['order_id']);

            // Validasi: Satu delivery hanya untuk satu order, dan order harus milik customer terpilih
            if ($order->customer_id != $validated['customer_id']) {
                return back()->withInput()->with('error', 'Order tidak sesuai dengan customer yang dipilih!');
            }

            // Validasi Kritis: Hanya roll dengan QC PASS yang dapat dipilih & tidak boleh double delivery
            $selectedRolls = ProductionRoll::with('latestQc')
                ->whereIn('id', $validated['rolls'])
                ->get();

            foreach ($selectedRolls as $roll) {
                // 1. Cek kepemilikan order
                if ($roll->order_id != $order->id) {
                    return back()->withInput()->with('error', "Roll {$roll->roll_number} tidak terdaftar pada order ini!");
                }

                // 2. Cek status QC PASS
                if (! $roll->isEligibleForDelivery()) {
                    return back()->withInput()->with('error', "Roll {$roll->roll_number} belum lolos QC (Hasil bukan PASS). Hanya roll dengan QC PASS yang dapat dikirim!");
                }

                // 3. Cek apakah roll sudah pernah masuk surat jalan yang aktif
                $alreadyInDelivery = DeliveryDetail::where('roll_id', $roll->id)
                    ->whereHas('delivery', function ($dq) {
                        $dq->whereNotIn('status', [Delivery::STATUS_CANCELLED]);
                    })
                    ->exists();

                if ($alreadyInDelivery) {
                    return back()->withInput()->with('error', "Roll {$roll->roll_number} sudah dialokasikan ke Surat Jalan lain! Roll tidak boleh dikirim lagi.");
                }
            }

            // Generate nomor Surat Jalan unik: SJ-YYYY-XXXXX
            $deliveryNumber = Delivery::generateDeliveryNumber();
            $initialStatus = $validated['status'] ?? Delivery::STATUS_DRAFT;

            $delivery = Delivery::create([
                'delivery_number' => $deliveryNumber,
                'customer_id' => $validated['customer_id'],
                'order_id' => $validated['order_id'],
                'delivery_date' => $validated['delivery_date'],
                'vehicle_number' => $validated['vehicle_number'] ?? null,
                'driver_name' => $validated['driver_name'] ?? null,
                'status' => $initialStatus,
                'created_by' => Auth::id(),
                'notes' => $validated['notes'] ?? null,
            ]);

            // Simpan rincian roll ke delivery_details
            foreach ($selectedRolls as $roll) {
                DeliveryDetail::create([
                    'delivery_id' => $delivery->id,
                    'roll_id' => $roll->id,
                    'weight_kg' => $roll->weight_kg,
                    'created_at' => now(),
                ]);
            }

            // Update status Order jika order sebelumnya masih di QC atau IN_PRODUCTION
            if (in_array($order->status, [Order::STATUS_IN_PRODUCTION, Order::STATUS_QC])) {
                $order->update(['status' => Order::STATUS_READY_TO_SHIP]);
            }

            // Audit Log: DELIVERY (Create)
            \App\Models\AuditLog::record(
                action: \App\Models\AuditLog::ACTION_DELIVERY,
                tableName: 'deliveries',
                recordId: $delivery->id,
                oldValues: null,
                newValues: [
                    'delivery_number' => $delivery->delivery_number,
                    'order_id' => $delivery->order_id,
                    'customer_id' => $delivery->customer_id,
                    'status' => $delivery->status,
                    'total_rolls' => count($selectedRolls),
                    'total_weight_kg' => (float) $delivery->total_weight_kg,
                ],
                reason: 'Pembuatan Surat Jalan Pengiriman baru'
            );

            return redirect()->route('deliveries.show', $delivery)
                ->with('success', "Surat Jalan {$delivery->delivery_number} berhasil dibuat dengan {$delivery->total_rolls} roll (" . number_format($delivery->total_weight_kg, 2) . " kg)!");
        });
    }

    /**
     * Tampilkan detail Surat Jalan dan daftar roll yang dimuat.
     */
    public function show(Delivery $delivery): View
    {
        $delivery->load([
            'customer',
            'order.items.grammage',
            'order.items.yarn',
            'details.roll.machine',
            'details.roll.shift',
            'details.roll.latestQc',
            'creator'
        ]);

        return view('deliveries.show', compact('delivery'));
    }

    /**
     * Tampilkan form edit Surat Jalan (Hanya untuk DRAFT).
     */
    public function edit(Delivery $delivery): View|RedirectResponse
    {
        if (! $delivery->canBeEdited()) {
            return redirect()->route('deliveries.show', $delivery)
                ->with('error', "Surat Jalan {$delivery->delivery_number} tidak dapat diubah karena status saat ini adalah {$delivery->status}. Hanya DRAFT yang dapat diedit.");
        }

        $delivery->load(['details.roll', 'order', 'customer']);

        // Ambil roll yang saat ini terpilih plus roll lain yang masih tersedia untuk order ini
        $eligibleRolls = $this->queryEligibleRolls($delivery->order_id, $delivery->id);

        $selectedRollIds = $delivery->details->pluck('roll_id')->toArray();

        return view('deliveries.edit', compact('delivery', 'eligibleRolls', 'selectedRollIds'));
    }

    /**
     * Update Surat Jalan dan perbarui daftar roll (Hanya untuk DRAFT).
     */
    public function update(Request $request, Delivery $delivery): RedirectResponse
    {
        if (! $delivery->canBeEdited()) {
            return redirect()->route('deliveries.show', $delivery)
                ->with('error', "Surat Jalan {$delivery->delivery_number} tidak dapat diubah.");
        }

        $validated = $request->validate([
            'delivery_date' => ['required', 'date'],
            'vehicle_number' => ['nullable', 'string', 'max:30'],
            'driver_name' => ['nullable', 'string', 'max:150'],
            'rolls' => ['required', 'array', 'min:1'],
            'rolls.*' => ['required', 'exists:production_rolls,id'],
            'status' => ['nullable', 'in:DRAFT,READY'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        return DB::transaction(function () use ($validated, $delivery) {
            $selectedRolls = ProductionRoll::with('latestQc')
                ->whereIn('id', $validated['rolls'])
                ->get();

            foreach ($selectedRolls as $roll) {
                if ($roll->order_id != $delivery->order_id) {
                    return back()->withInput()->with('error', "Roll {$roll->roll_number} tidak terdaftar pada order ini!");
                }

                if (! $roll->isEligibleForDelivery()) {
                    return back()->withInput()->with('error', "Roll {$roll->roll_number} belum lolos QC PASS!");
                }

                // Cek bentrok dengan delivery lain
                $alreadyInOtherDelivery = DeliveryDetail::where('roll_id', $roll->id)
                    ->where('delivery_id', '!=', $delivery->id)
                    ->whereHas('delivery', function ($dq) {
                        $dq->whereNotIn('status', [Delivery::STATUS_CANCELLED]);
                    })
                    ->exists();

                if ($alreadyInOtherDelivery) {
                    return back()->withInput()->with('error', "Roll {$roll->roll_number} sudah dialokasikan ke Surat Jalan lain!");
                }
            }

            $delivery->update([
                'delivery_date' => $validated['delivery_date'],
                'vehicle_number' => $validated['vehicle_number'] ?? null,
                'driver_name' => $validated['driver_name'] ?? null,
                'status' => $validated['status'] ?? $delivery->status,
                'notes' => $validated['notes'] ?? null,
            ]);

            // Sinkronisasi rincian roll
            $delivery->details()->delete();
            foreach ($selectedRolls as $roll) {
                DeliveryDetail::create([
                    'delivery_id' => $delivery->id,
                    'roll_id' => $roll->id,
                    'weight_kg' => $roll->weight_kg,
                    'created_at' => now(),
                ]);
            }

            return redirect()->route('deliveries.show', $delivery)
                ->with('success', "Surat Jalan {$delivery->delivery_number} berhasil diperbarui!");
        });
    }

    /**
     * Memperbarui status tahapan Surat Jalan (DRAFT -> READY -> DELIVERED / CANCELLED).
     * Aturan Bisnis: Setelah delivery dikonfirmasi (DELIVERED), roll tidak boleh dikirim lagi.
     */
    public function updateStatus(Request $request, Delivery $delivery): RedirectResponse
    {
        $allowedStatuses = [Delivery::STATUS_READY, Delivery::STATUS_DELIVERED, Delivery::STATUS_CANCELLED];

        $validated = $request->validate([
            'status' => ['required', 'in:' . implode(',', $allowedStatuses)],
            'received_by_name' => ['nullable', 'string', 'max:150'],
        ]);

        $newStatus = $validated['status'];
        $oldStatus = $delivery->status;

        return DB::transaction(function () use ($newStatus, $oldStatus, $validated, $delivery, $request) {
            if ($newStatus === Delivery::STATUS_DELIVERED) {
                $delivery->update([
                    'status' => Delivery::STATUS_DELIVERED,
                    'received_by_name' => $validated['received_by_name'] ?? $delivery->received_by_name ?? 'Pelanggan',
                    'received_at' => now(),
                ]);

                // Cek apakah seluruh roll dari order ini sudah terkirim (DELIVERED)
                $order = $delivery->order;
                if ($order) {
                    $totalOrderRolls = ProductionRoll::where('order_id', $order->id)
                        ->whereNotIn('status', ['REJECTED', 'CANCELLED'])
                        ->count();

                    $deliveredOrderRolls = DeliveryDetail::whereIn('roll_id', function ($rq) use ($order) {
                        $rq->select('id')->from('production_rolls')->where('order_id', $order->id);
                    })->whereHas('delivery', function ($dq) {
                        $dq->where('status', Delivery::STATUS_DELIVERED);
                    })->count();

                    if ($totalOrderRolls > 0 && $deliveredOrderRolls >= $totalOrderRolls) {
                        $order->update(['status' => Order::STATUS_COMPLETED]);
                    }
                }

                $returnMsg = "Surat Jalan {$delivery->delivery_number} telah dikonfirmasi TERKIRIM (DELIVERED). Seluruh roll di dalamnya terkunci permanen.";
            } elseif ($newStatus === Delivery::STATUS_CANCELLED) {
                // Batalkan pengiriman dan bebaskan roll dari delivery_details agar dapat dijadwalkan ulang
                $delivery->details()->delete();
                $delivery->update(['status' => Delivery::STATUS_CANCELLED]);
                $returnMsg = "Surat Jalan {$delivery->delivery_number} berhasil dibatalkan. Roll kain telah dibebaskan.";
            } else {
                $delivery->update(['status' => $newStatus]);
                $returnMsg = "Status Surat Jalan {$delivery->delivery_number} berhasil diubah menjadi {$delivery->status_label}.";
            }

            // Audit Log: Perubahan kritis status delivery (old_value, new_value, user, timestamp, reason)
            $reason = $request->input('reason', "Pembaruan status pengiriman Surat Jalan ke {$newStatus}");
            \App\Models\AuditLog::logCriticalChange(
                action: \App\Models\AuditLog::ACTION_DELIVERY,
                tableName: 'deliveries',
                recordId: $delivery->id,
                field: 'status',
                oldValue: $oldStatus,
                newValue: $newStatus,
                reason: $reason
            );

            return back()->with('success', $returnMsg ?? "Status Surat Jalan berhasil diperbarui.");
        });
    }

    /**
     * API: Ambil daftar Order yang dimiliki Customer tertentu.
     */
    public function getCustomerOrders(Customer $customer): JsonResponse
    {
        $orders = Order::where('customer_id', $customer->id)
            ->whereNotIn('status', [Order::STATUS_CANCELLED])
            ->orderBy('created_at', 'desc')
            ->get(['id', 'order_number', 'order_date', 'status']);

        return response()->json($orders);
    }

    /**
     * API: Ambil daftar roll yang memenuhi syarat (QC PASS & belum pernah dikirim) untuk suatu Order.
     */
    public function getOrderEligibleRolls(Order $order): JsonResponse
    {
        $rolls = $this->queryEligibleRolls($order->id);

        $data = $rolls->map(function ($r) {
            return [
                'id' => $r->id,
                'roll_number' => $r->roll_number,
                'weight_kg' => (float) $r->weight_kg,
                'grammage' => ($r->orderItem?->grammage?->value_gram ?? 0) . ' gr',
                'yarn' => $r->orderItem?->yarn?->yarn_name ?? '-',
                'machine' => $r->machine?->machine_code ?? '-',
                'shift' => $r->shift?->shift_name ?? '-',
                'qc_result' => $r->latestQc?->result ?? 'PASS',
                'qc_date' => $r->latestQc?->qc_date?->format('d/m/Y H:i') ?? '-',
            ];
        });

        return response()->json($data);
    }

    /**
     * Query roll kain yang memenuhi syarat delivery untuk sebuah Order:
     * 1. Order ID sesuai
     * 2. Hasil QC adalah PASS
     * 3. Belum pernah masuk ke surat jalan lain yang aktif
     */
    private function queryEligibleRolls(int $orderId, ?int $excludeDeliveryId = null)
    {
        return ProductionRoll::with(['orderItem.grammage', 'orderItem.yarn', 'machine', 'shift', 'latestQc'])
            ->where('order_id', $orderId)
            ->where(function ($q) {
                $q->whereHas('qualityControls', function ($qc) {
                    $qc->where('result', QualityControl::RESULT_PASS);
                })->orWhere('status', ProductionRoll::STATUS_PASSED);
            })
            ->where(function ($q) use ($excludeDeliveryId) {
                $q->whereDoesntHave('deliveryDetail')
                  ->orWhereHas('deliveryDetail', function ($dq) use ($excludeDeliveryId) {
                      if ($excludeDeliveryId) {
                          $dq->where('delivery_id', $excludeDeliveryId);
                      } else {
                          // Jika delivery sebelumnya CANCELLED
                          $dq->whereHas('delivery', function ($d) {
                              $d->where('status', Delivery::STATUS_CANCELLED);
                          });
                      }
                  });
            })
            ->whereNotIn('status', ['REJECTED', 'CANCELLED'])
            ->orderBy('id', 'asc')
            ->get()
            ->filter(function ($roll) {
                return $roll->isEligibleForDelivery();
            })
            ->values();
    }
}
