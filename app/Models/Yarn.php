<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\DB;

class Yarn extends Model
{
    use HasFactory;

    protected $table = 'yarns';

    protected $fillable = [
        'yarn_code',
        'yarn_name',
        'brand',
        'yarn_type',
        'unit',
        'status',
        'notes',
    ];

    /**
     * Relasi ke seluruh batch penerimaan benang ini.
     */
    public function batches(): HasMany
    {
        return $this->hasMany(YarnBatch::class, 'yarn_id');
    }

    /**
     * Relasi ke seluruh pergerakan material benang melalui batch.
     */
    public function movements(): HasManyThrough
    {
        return $this->hasManyThrough(YarnMovement::class, YarnBatch::class, 'yarn_id', 'yarn_batch_id');
    }

    /**
     * Total berat benang yang pernah diterima (kg).
     */
    public function getTotalReceivedWeightAttribute(): float
    {
        if ($this->relationLoaded('batches')) {
            return (float) $this->batches->sum('received_weight_kg');
        }
        return (float) $this->batches()->sum('received_weight_kg');
    }

    /**
     * Total sisa stok benang saat ini yang tersedia (kg).
     */
    public function getTotalRemainingWeightAttribute(): float
    {
        if ($this->relationLoaded('batches')) {
            return (float) $this->batches->sum('remaining_weight_kg');
        }
        return (float) $this->batches()->sum('remaining_weight_kg');
    }

    /**
     * Total berat benang yang telah digunakan / keluar (kg).
     */
    public function getTotalUsedWeightAttribute(): float
    {
        return max(0.0, round($this->total_received_weight - $this->total_remaining_weight, 3));
    }

    /**
     * Cek apakah master benang sudah memiliki transaksi di database.
     */
    public function hasTransactions(): bool
    {
        return $this->batches()->exists() 
            || DB::table('order_items')->where('yarn_id', $this->id)->exists();
    }
}
