<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class YarnMovement extends Model
{
    use HasFactory;

    protected $table = 'yarn_movements';

    // Tabel yarn_movements hanya memiliki kolom created_at, tidak ada updated_at
    public const UPDATED_AT = null;

    public const TYPE_RECEIPT = 'RECEIPT';
    public const TYPE_USAGE = 'USAGE';
    public const TYPE_RETURN = 'RETURN';
    public const TYPE_ADJUSTMENT = 'ADJUSTMENT';

    public const TYPE_LABELS = [
        self::TYPE_RECEIPT => 'Penerimaan Benang (Receipt / Masuk)',
        self::TYPE_USAGE => 'Pemakaian Produksi (Usage / Keluar)',
        self::TYPE_RETURN => 'Pengembalian Benang (Return / Keluar)',
        self::TYPE_ADJUSTMENT => 'Penyesuaian Stok (Adjustment / Opname)',
    ];

    protected $fillable = [
        'yarn_batch_id',
        'movement_type',
        'movement_date',
        'quantity_kg',
        'reference_type',
        'reference_id',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'movement_date' => 'datetime',
        'quantity_kg' => 'decimal:3',
    ];

    /**
     * Relasi ke Yarn Batch induk.
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(YarnBatch::class, 'yarn_batch_id');
    }

    /**
     * Relasi ke User pencatat mutasi.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Cek apakah mutasi bersifat menambah stok (masuk).
     */
    public function isIncoming(): bool
    {
        if ($this->movement_type === self::TYPE_RECEIPT) {
            return true;
        }

        // Untuk penyesuaian (ADJUSTMENT), jika kuantitas positif dianggap penambahan
        if ($this->movement_type === self::TYPE_ADJUSTMENT && (float) $this->quantity_kg > 0) {
            return true;
        }

        return false;
    }

    /**
     * Badge visual jenis pergerakan material.
     */
    public function getTypeBadgeAttribute(): array
    {
        return match ($this->movement_type) {
            self::TYPE_RECEIPT => [
                'bg' => 'bg-emerald-500/10 border-emerald-500/20 text-emerald-400',
                'dot' => 'bg-emerald-400',
                'icon' => 'M19 14l-7 7m0 0l-7-7m7 7V3', // Arrow down / in
                'label' => 'RECEIPT (Masuk)',
                'sign' => '+',
                'sign_color' => 'text-emerald-400',
            ],
            self::TYPE_USAGE => [
                'bg' => 'bg-amber-500/10 border-amber-500/20 text-amber-400',
                'dot' => 'bg-amber-400',
                'icon' => 'M5 10l7-7m0 0l7 7m-7-7v18', // Arrow up / out
                'label' => 'USAGE (Produksi)',
                'sign' => '-',
                'sign_color' => 'text-amber-400',
            ],
            self::TYPE_RETURN => [
                'bg' => 'bg-rose-500/10 border-rose-500/20 text-rose-400',
                'dot' => 'bg-rose-400',
                'icon' => 'M10 19l-7-7m0 0l7-7m-7 7h18', // Return back
                'label' => 'RETURN (Retur)',
                'sign' => '-',
                'sign_color' => 'text-rose-400',
            ],
            self::TYPE_ADJUSTMENT => [
                'bg' => 'bg-purple-500/10 border-purple-500/20 text-purple-400',
                'dot' => 'bg-purple-400',
                'icon' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15',
                'label' => 'ADJUSTMENT',
                'sign' => ((float) $this->quantity_kg >= 0) ? '±' : '-',
                'sign_color' => 'text-purple-400',
            ],
            default => [
                'bg' => 'bg-slate-500/10 border-slate-500/20 text-slate-400',
                'dot' => 'bg-slate-400',
                'icon' => 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                'label' => $this->movement_type,
                'sign' => '',
                'sign_color' => 'text-slate-400',
            ],
        };
    }
}
