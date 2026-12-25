<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Delivery extends Model
{
    use HasFactory;

    protected $table = 'deliveries';

    public const STATUS_DRAFT = 'DRAFT';
    public const STATUS_READY = 'READY';
    public const STATUS_DELIVERED = 'DELIVERED';
    public const STATUS_CANCELLED = 'CANCELLED';

    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draft (Persiapan)',
        self::STATUS_READY => 'Siap Kirim (Ready)',
        self::STATUS_DELIVERED => 'Terkirim (Delivered)',
        self::STATUS_CANCELLED => 'Dibatalkan (Cancelled)',
    ];

    protected $fillable = [
        'delivery_number',
        'customer_id',
        'order_id',
        'delivery_date',
        'vehicle_number',
        'driver_name',
        'received_by_name',
        'received_at',
        'status',
        'created_by',
        'notes',
    ];

    protected $casts = [
        'delivery_date' => 'date',
        'received_at' => 'datetime',
    ];

    /**
     * Generate Nomor Surat Jalan Otomatis dengan format: SJ-YYYY-XXXXX
     * Contoh: SJ-2026-00001
     */
    public static function generateDeliveryNumber(?int $year = null): string
    {
        $year = $year ?? (int) date('Y');
        $prefix = "SJ-{$year}-";

        $last = static::where('delivery_number', 'LIKE', $prefix . '%')
            ->orderByRaw('LENGTH(delivery_number) DESC, delivery_number DESC')
            ->first();

        if ($last && preg_match('/^SJ-\d{4}-(\d+)$/', $last->delivery_number, $matches)) {
            $next = ((int) $matches[1]) + 1;
        } else {
            $next = 1;
        }

        return sprintf('%s%05d', $prefix, $next);
    }

    /**
     * Relasi ke Pelanggan (Customer).
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /**
     * Relasi ke Order induk (Satu delivery hanya untuk satu order).
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /**
     * Relasi ke rincian item roll surat jalan.
     */
    public function details(): HasMany
    {
        return $this->hasMany(DeliveryDetail::class, 'delivery_id');
    }

    /**
     * Relasi ke rincian kontrabon.
     */
    public function contractBonDetails(): HasMany
    {
        return $this->hasMany(ContractBonDetail::class, 'delivery_id');
    }

    /**
     * Relasi many-to-many ke Roll Produksi yang dikirim.
     */
    public function rolls(): BelongsToMany
    {
        return $this->belongsToMany(ProductionRoll::class, 'delivery_details', 'delivery_id', 'roll_id')
            ->withPivot('weight_kg');
    }

    /**
     * Relasi ke User pembuat surat jalan.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Total bobot kg kain pada surat jalan ini.
     */
    public function getTotalWeightKgAttribute(): float
    {
        return (float) $this->details()->sum('weight_kg');
    }

    /**
     * Total jumlah roll pada surat jalan ini.
     */
    public function getTotalRollsAttribute(): int
    {
        return (int) $this->details()->count();
    }

    /**
     * Cek apakah surat jalan dapat diedit (Hanya status DRAFT).
     */
    public function canBeEdited(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    /**
     * Cek apakah surat jalan dapat dibatalkan.
     */
    public function canBeCancelled(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_READY]);
    }

    /**
     * Label visual status surat jalan.
     */
    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /**
     * Kelas badge warna Tailwind.
     */
    public function getStatusBadgeClassesAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'bg-slate-800 text-slate-300 border-slate-700',
            self::STATUS_READY => 'bg-amber-500/10 text-amber-400 border-amber-500/30',
            self::STATUS_DELIVERED => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30',
            self::STATUS_CANCELLED => 'bg-rose-500/10 text-rose-400 border-rose-500/30',
            default => 'bg-slate-800 text-slate-300 border-slate-700',
        };
    }
}
