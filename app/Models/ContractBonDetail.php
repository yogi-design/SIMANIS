<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContractBonDetail extends Model
{
    use HasFactory;

    protected $table = 'contract_bon_details';

    public $timestamps = false; // Hanya kolom created_at di tabel

    protected $fillable = [
        'contract_bon_id',
        'delivery_id',
        'roll_id',
        'weight_kg',
        'tariff_per_kg',
        'amount',
        'created_at',
    ];

    protected $casts = [
        'weight_kg' => 'decimal:3',
        'tariff_per_kg' => 'decimal:2',
        'amount' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    /**
     * Relasi ke Surat Kontrabon induk.
     */
    public function contractBon(): BelongsTo
    {
        return $this->belongsTo(ContractBon::class, 'contract_bon_id');
    }

    /**
     * Relasi ke Surat Jalan (Delivery).
     */
    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class, 'delivery_id');
    }

    /**
     * Relasi ke Roll Produksi.
     */
    public function roll(): BelongsTo
    {
        return $this->belongsTo(ProductionRoll::class, 'roll_id');
    }
}
