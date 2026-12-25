<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $table = 'order_items';

    protected $fillable = [
        'order_id',
        'item_number',
        'grammage_id',
        'yarn_id',
        'tariff_id',
        'target_kg',
        'tariff_per_kg',
        'status',
        'notes',
    ];

    protected $casts = [
        'item_number' => 'integer',
        'target_kg' => 'decimal:3',
        'tariff_per_kg' => 'decimal:2',
    ];

    /**
     * Relasi ke Order induk.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /**
     * Relasi ke master Gramasi kain.
     */
    public function grammage(): BelongsTo
    {
        return $this->belongsTo(Grammage::class, 'grammage_id');
    }

    /**
     * Relasi ke master Benang.
     */
    public function yarn(): BelongsTo
    {
        return $this->belongsTo(Yarn::class, 'yarn_id');
    }

    /**
     * Relasi ke master Tarif (snapshot referensi).
     */
    public function tariff(): BelongsTo
    {
        return $this->belongsTo(Tariff::class, 'tariff_id');
    }

    /**
     * Relasi ke rencana produksi item ini.
     */
    public function plans(): HasMany
    {
        return $this->hasMany(ProductionPlan::class, 'order_item_id');
    }

    /**
     * Relasi ke roll produksi yang dihasilkan dari item ini.
     */
    public function rolls(): HasMany
    {
        return $this->hasMany(ProductionRoll::class, 'order_item_id');
    }

    /**
     * Perhitungan estimasi total ongkos maklon untuk item ini.
     */
    public function getEstimatedAmountAttribute(): float
    {
        return (float) ($this->target_kg * $this->tariff_per_kg);
    }

    /**
     * Produksi aktual (kg) untuk item ini.
     */
    public function getActualProductionKgAttribute(): float
    {
        return (float) \Illuminate\Support\Facades\DB::table('production_rolls')
            ->where('order_item_id', $this->id)
            ->whereNotIn('status', ['REJECTED', 'CANCELLED'])
            ->sum('weight_kg');
    }

    /**
     * Persentase pencapaian item order.
     */
    public function getProgressPercentAttribute(): float
    {
        $target = (float) $this->target_kg;
        if ($target <= 0) {
            return 0.0;
        }
        return round(min(100.0, max(0.0, ($this->actual_production_kg / $target) * 100)), 1);
    }
}
