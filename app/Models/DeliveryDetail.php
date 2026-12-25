<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryDetail extends Model
{
    use HasFactory;

    protected $table = 'delivery_details';

    public $timestamps = false; // Hanya memiliki created_at

    protected $fillable = [
        'delivery_id',
        'roll_id',
        'weight_kg',
        'created_at',
    ];

    protected $casts = [
        'weight_kg' => 'decimal:3',
        'created_at' => 'datetime',
    ];

    /**
     * Relasi ke Surat Jalan induk.
     */
    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class, 'delivery_id');
    }

    /**
     * Relasi ke Roll Produksi yang dikirim.
     */
    public function roll(): BelongsTo
    {
        return $this->belongsTo(ProductionRoll::class, 'roll_id');
    }
}
