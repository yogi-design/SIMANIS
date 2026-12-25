<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tariff extends Model
{
    use HasFactory;

    protected $table = 'tariffs';

    protected $fillable = [
        'customer_id',
        'grammage_id',
        'tariff_per_kg',
        'effective_date',
        'end_date',
        'status',
        'notes',
    ];

    protected $casts = [
        'tariff_per_kg' => 'decimal:2',
        'effective_date' => 'date',
        'end_date' => 'date',
    ];

    /**
     * Relasi ke Customer.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /**
     * Relasi ke Grammage.
     */
    public function grammage(): BelongsTo
    {
        return $this->belongsTo(Grammage::class, 'grammage_id');
    }

    /**
     * Cek apakah tarif ini adalah tarif default (berlaku untuk semua customer).
     */
    public function isDefault(): bool
    {
        return is_null($this->customer_id);
    }

    /**
     * Cek apakah tarif ini adalah tarif spesial untuk customer tertentu.
     */
    public function isSpecial(): bool
    {
        return ! is_null($this->customer_id);
    }

    /**
     * Accessor label nama customer atau keterangan tarif default.
     */
    public function getCustomerDisplayNameAttribute(): string
    {
        return $this->customer ? $this->customer->customer_name : 'Tarif Default (Semua Customer)';
    }

    /**
     * Hierarchical Tariff Resolver:
     * 1. Cari tarif khusus customer untuk spesifikasi gramasi tertentu.
     * 2. Jika tidak ada tarif khusus customer, fallback ke Tarif Default Umum (customer_id IS NULL) untuk gramasi tersebut.
     * 3. Jika tidak ada, fallback ke Tarif Default Umum Global (customer_id IS NULL & grammage_id IS NULL).
     */
    public static function resolveTariff(?int $customerId, ?int $grammageId): ?self
    {
        // 1. Cek tarif khusus customer untuk gramasi tertentu
        if ($customerId && $grammageId) {
            $specialTariff = self::with(['customer', 'grammage'])
                ->where('customer_id', $customerId)
                ->where('grammage_id', $grammageId)
                ->where('status', 'ACTIVE')
                ->orderByDesc('effective_date')
                ->first();

            if ($specialTariff) {
                return $specialTariff;
            }
        }

        // 2. Fallback: Cek tarif default umum untuk gramasi tertentu (customer_id IS NULL)
        if ($grammageId) {
            $defaultGrammageTariff = self::with(['customer', 'grammage'])
                ->whereNull('customer_id')
                ->where('grammage_id', $grammageId)
                ->where('status', 'ACTIVE')
                ->orderByDesc('effective_date')
                ->first();

            if ($defaultGrammageTariff) {
                return $defaultGrammageTariff;
            }
        }

        // 3. Fallback: Cek tarif default umum global (customer_id IS NULL & grammage_id IS NULL)
        return self::with(['customer', 'grammage'])
            ->whereNull('customer_id')
            ->whereNull('grammage_id')
            ->where('status', 'ACTIVE')
            ->orderByDesc('effective_date')
            ->first();
    }
}
