<?php

namespace App\Http\Controllers\Material;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Yarn;
use App\Models\YarnBatch;
use App\Models\YarnMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class YarnMovementController extends Controller
{
    /**
     * Menampilkan riwayat pergerakan material (Material Movement & History).
     */
    public function index(Request $request): View
    {
        $query = YarnMovement::with(['batch.customer', 'batch.yarn', 'creator']);

        // 1. Filter Jenis Mutasi
        if ($request->filled('type')) {
            $query->where('movement_type', $request->input('type'));
        }

        // 2. Filter Batch Tertentu
        if ($request->filled('batch_id')) {
            $query->where('yarn_batch_id', $request->input('batch_id'));
        }

        // 3. Pencarian (Batch Number, Catatan, Nama Customer, Nama Benang)
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('notes', 'LIKE', "%{$search}%")
                    ->orWhere('reference_type', 'LIKE', "%{$search}%")
                    ->orWhereHas('batch', function ($bq) use ($search) {
                        $bq->where('batch_number', 'LIKE', "%{$search}%")
                            ->orWhere('document_number', 'LIKE', "%{$search}%")
                            ->orWhereHas('customer', function ($cq) use ($search) {
                                $cq->where('customer_name', 'LIKE', "%{$search}%")
                                    ->orWhere('customer_code', 'LIKE', "%{$search}%");
                            })
                            ->orWhereHas('yarn', function ($yq) use ($search) {
                                $yq->where('yarn_name', 'LIKE', "%{$search}%")
                                    ->orWhere('yarn_code', 'LIKE', "%{$search}%");
                            });
                    });
            });
        }

        // 4. Filter Rentang Tanggal
        if ($request->filled('date_from')) {
            $query->whereDate('movement_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('movement_date', '<=', $request->input('date_to'));
        }

        $movements = $query->orderBy('movement_date', 'desc')->orderBy('id', 'desc')
            ->paginate(15)->withQueryString();

        // Statistik Mutasi Material
        $stats = [
            'total_movements' => YarnMovement::count(),
            'total_receipt_kg' => (float) YarnMovement::where('movement_type', YarnMovement::TYPE_RECEIPT)->sum('quantity_kg'),
            'total_usage_kg' => (float) YarnMovement::where('movement_type', YarnMovement::TYPE_USAGE)->sum('quantity_kg'),
            'total_return_kg' => (float) YarnMovement::where('movement_type', YarnMovement::TYPE_RETURN)->sum('quantity_kg'),
        ];

        $types = YarnMovement::TYPE_LABELS;
        $activeBatches = YarnBatch::where('status', '!=', YarnBatch::STATUS_DEPLETED)
            ->orderBy('batch_number')
            ->get(['id', 'batch_number', 'remaining_weight_kg']);

        return view('material.movements.index', compact('movements', 'stats', 'types', 'activeBatches'));
    }

    /**
     * Mencatat mutasi benang baru (Usage, Return, Adjustment).
     * Aturan Bisnis Wajib: Sisa stok benang (remaining_weight_kg) tidak boleh pernah bernilai negatif!
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'yarn_batch_id' => ['required', 'exists:yarn_batches,id'],
            'movement_type' => ['required', 'in:RECEIPT,USAGE,RETURN,ADJUSTMENT'],
            'quantity_kg' => ['required', 'numeric', 'gt:0'],
            'movement_date' => ['required', 'date'],
            'adjustment_direction' => ['nullable', 'in:add,subtract'],
            'reference_type' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'yarn_batch_id.required' => 'Batch benang wajib dipilih.',
            'movement_type.required' => 'Jenis mutasi wajib dipilih.',
            'quantity_kg.required' => 'Kuantitas benang (kg) wajib diisi.',
            'quantity_kg.gt' => 'Kuantitas benang harus lebih besar dari 0.',
        ]);

        return DB::transaction(function () use ($validated, $request) {
            // Lock batch row untuk mencegah race condition
            $batch = YarnBatch::lockForUpdate()->findOrFail($validated['yarn_batch_id']);
            $qty = (float) $validated['quantity_kg'];
            $type = $validated['movement_type'];
            $currentRemaining = (float) $batch->remaining_weight_kg;

            // Tentukan arah mutasi (pengurangan atau penambahan stok)
            $isSubtracting = in_array($type, [YarnMovement::TYPE_USAGE, YarnMovement::TYPE_RETURN]);
            if ($type === YarnMovement::TYPE_ADJUSTMENT && $request->input('adjustment_direction') === 'subtract') {
                $isSubtracting = true;
            }

            // ATURAN INTEGRITAS: Jangan mengizinkan remaining weight bernilai negatif
            if ($isSubtracting) {
                if ($qty > $currentRemaining) {
                    return back()->with('error', "Gagal mencatat mutasi: Sisa stok benang pada batch {$batch->batch_number} tidak mencukupi! Sisa saat ini: {$currentRemaining} kg, kuantitas yang diminta: {$qty} kg. Sistem tidak mengizinkan saldo remaining weight bernilai negatif.");
                }
                $newRemaining = round($currentRemaining - $qty, 3);
            } else {
                // Penambahan stok (RECEIPT atau ADJUSTMENT ADD)
                $newRemaining = round($currentRemaining + $qty, 3);
            }

            // Double check proteksi saldo negatif
            if ($newRemaining < 0) {
                return back()->with('error', "Gagal: Mutasi ini akan menyebabkan sisa stok bernilai negatif ({$newRemaining} kg), transaksi dibatalkan.");
            }

            // Update status batch sesuai sisa stok baru
            if ($newRemaining <= 0) {
                $newStatus = ($type === YarnMovement::TYPE_RETURN) 
                    ? YarnBatch::STATUS_RETURNED 
                    : YarnBatch::STATUS_DEPLETED;
            } elseif ($newRemaining > 0 && $newRemaining < (float) $batch->received_weight_kg) {
                $newStatus = YarnBatch::STATUS_IN_USE;
            } else {
                $newStatus = YarnBatch::STATUS_AVAILABLE;
            }

            $batch->update([
                'remaining_weight_kg' => $newRemaining,
                'status' => $newStatus,
            ]);

            // Catat log mutasi material
            YarnMovement::create([
                'yarn_batch_id' => $batch->id,
                'movement_type' => $type,
                'movement_date' => $validated['movement_date'],
                'quantity_kg' => $qty,
                'reference_type' => $validated['reference_type'] ?? $type,
                'reference_id' => null,
                'notes' => $validated['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $typeLabel = YarnMovement::TYPE_LABELS[$type] ?? $type;

            return back()->with('success', "Mutasi {$typeLabel} sebesar " . number_format($qty, 3) . " kg berhasil dicatat pada batch {$batch->batch_number}. Sisa stok saat ini: " . number_format($newRemaining, 3) . " kg.");
        });
    }
}
