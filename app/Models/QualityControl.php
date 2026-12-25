<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QualityControl extends Model
{
    use HasFactory;

    protected $table = 'quality_controls';

    public const RESULT_HOLD = 'HOLD';
    public const RESULT_PASS = 'PASS';
    public const RESULT_REJECT = 'REJECT';
    public const RESULT_REWORK = 'REWORK';

    public const RESULTS = [
        self::RESULT_PASS => 'PASS (Lolos Mutu / Siap Pengiriman)',
        self::RESULT_HOLD => 'HOLD (Karantina / Menunggu Keputusan Teknis)',
        self::RESULT_REJECT => 'REJECT (Cacat Keras / Ditolak)',
        self::RESULT_REWORK => 'REWORK (Perlu Penanganan Khusus / Rajut Ulang)',
    ];

    protected $fillable = [
        'roll_id',
        'qc_date',
        'qc_by',
        'hole_count',
        'broken_needle_length',
        'result',
        'notes',
    ];

    protected $casts = [
        'qc_date' => 'datetime',
        'broken_needle_length' => 'decimal:2',
        'hole_count' => 'integer',
    ];

    /**
     * Relasi ke Roll Produksi yang diinspeksi.
     */
    public function roll(): BelongsTo
    {
        return $this->belongsTo(ProductionRoll::class, 'roll_id');
    }

    /**
     * Relasi ke User / Petugas QC yang melakukan inspeksi.
     */
    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'qc_by');
    }

    /**
     * Aturan Bisnis: Hanya status PASS yang dapat dipilih untuk proses pengiriman (delivery).
     * Status HOLD, REJECT, dan REWORK DILARANG KERAS masuk proses delivery normal.
     */
    public function isEligibleForDelivery(): bool
    {
        return $this->result === self::RESULT_PASS;
    }

    /**
     * Label deskriptif hasil inspeksi.
     */
    public function getResultLabelAttribute(): string
    {
        return self::RESULTS[$this->result] ?? $this->result;
    }

    /**
     * Styling badge visual SIMANIS Control Center.
     */
    public function getResultBadgeClassesAttribute(): string
    {
        return match ($this->result) {
            self::RESULT_PASS => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30',
            self::RESULT_HOLD => 'bg-amber-500/10 text-amber-400 border-amber-500/30',
            self::RESULT_REJECT => 'bg-rose-500/10 text-rose-400 border-rose-500/30',
            self::RESULT_REWORK => 'bg-cyan-500/10 text-cyan-400 border-cyan-500/30',
            default => 'bg-slate-800 text-slate-300 border-slate-700',
        };
    }
}
