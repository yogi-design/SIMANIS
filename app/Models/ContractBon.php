<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class ContractBon extends Model
{
    use HasFactory;

    protected $table = 'contract_bons';

    public const STATUS_DRAFT = 'DRAFT';
    public const STATUS_REVIEW = 'REVIEW';
    public const STATUS_APPROVED = 'APPROVED';
    public const STATUS_CANCELLED = 'CANCELLED';

    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draft Tagihan',
        self::STATUS_REVIEW => 'Dalam Review',
        self::STATUS_APPROVED => 'Disetujui (Approved)',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    protected $fillable = [
        'contract_bon_number',
        'customer_id',
        'period_start',
        'period_end',
        'total_weight_kg',
        'total_amount',
        'status',
        'created_by',
        'approved_by',
        'approved_at',
        'notes',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'total_weight_kg' => 'decimal:3',
        'total_amount' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    /**
     * Generator nomor Kontrabon otomatis: KB-YYYYMM-XXXXX
     */
    public static function generateContractBonNumber(): string
    {
        $prefix = 'KB-' . date('Ym') . '-';
        $last = self::where('contract_bon_number', 'LIKE', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->value('contract_bon_number');

        if ($last) {
            $lastSequence = (int) substr($last, -5);
            $nextSequence = str_pad($lastSequence + 1, 5, '0', STR_PAD_LEFT);
        } else {
            $nextSequence = '00001';
        }

        return $prefix . $nextSequence;
    }

    /**
     * Relasi ke Pelanggan (Customer).
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /**
     * Relasi ke Rincian Kontrabon (Items).
     */
    public function details(): HasMany
    {
        return $this->hasMany(ContractBonDetail::class, 'contract_bon_id');
    }

    /**
     * Relasi ke Roll Produksi yang ditagihkan melalui rincian kontrabon.
     */
    public function rolls(): HasManyThrough
    {
        return $this->hasManyThrough(ProductionRoll::class, ContractBonDetail::class, 'contract_bon_id', 'id', 'id', 'roll_id');
    }

    /**
     * Relasi ke Akun Pembuat Kontrabon.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relasi ke Akun yang Menyetujui (Approver).
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Total roll yang terdaftar pada kontrabon ini.
     */
    public function getTotalRollsAttribute(): int
    {
        return $this->details()->count();
    }

    /**
     * Cek apakah kontrabon masih dapat diedit.
     * Hanya DRAFT yang boleh diedit.
     */
    public function canBeEdited(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    /**
     * Cek apakah kontrabon dapat dibatalkan.
     */
    public function canBeCancelled(): bool
    {
        return $this->status !== self::STATUS_CANCELLED;
    }

    /**
     * Label visual status kontrabon.
     */
    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /**
     * Kelas CSS badge status visual.
     */
    public function getStatusBadgeClassesAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'bg-slate-700/40 text-slate-300 border-slate-600',
            self::STATUS_REVIEW => 'bg-amber-500/10 text-amber-400 border-amber-500/30',
            self::STATUS_APPROVED => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30',
            self::STATUS_CANCELLED => 'bg-rose-500/10 text-rose-400 border-rose-500/30',
            default => 'bg-slate-800 text-slate-400 border-slate-700',
        };
    }
}
