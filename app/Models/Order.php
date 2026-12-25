<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    use HasFactory;

    protected $table = 'orders';

    public const STATUS_DRAFT = 'DRAFT';
    public const STATUS_CONFIRMED = 'CONFIRMED';
    public const STATUS_PLANNED = 'PLANNED';
    public const STATUS_IN_PRODUCTION = 'IN_PRODUCTION';
    public const STATUS_QC = 'QC';
    public const STATUS_READY_TO_SHIP = 'READY_TO_SHIP';
    public const STATUS_COMPLETED = 'COMPLETED';
    public const STATUS_CANCELLED = 'CANCELLED';

    public const WORKFLOW_STAGES = [
        self::STATUS_DRAFT,
        self::STATUS_CONFIRMED,
        self::STATUS_PLANNED,
        self::STATUS_IN_PRODUCTION,
        self::STATUS_QC,
        self::STATUS_READY_TO_SHIP,
        self::STATUS_COMPLETED,
    ];

    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_CONFIRMED => 'Confirmed',
        self::STATUS_PLANNED => 'Planned',
        self::STATUS_IN_PRODUCTION => 'In Production',
        self::STATUS_QC => 'Quality Control (QC)',
        self::STATUS_READY_TO_SHIP => 'Ready to Ship',
        self::STATUS_COMPLETED => 'Completed',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    protected $fillable = [
        'order_number',
        'customer_id',
        'order_date',
        'deadline',
        'status',
        'notes',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'order_date' => 'date',
        'deadline' => 'date',
        'approved_at' => 'datetime',
    ];

    /**
     * Relasi ke Customer.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /**
     * Relasi ke Order Items.
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id')->orderBy('item_number', 'asc');
    }

    /**
     * Relasi ke batch pasokan benang untuk order ini.
     */
    public function yarnBatches(): HasMany
    {
        return $this->hasMany(YarnBatch::class, 'order_id');
    }

    /**
     * Relasi ke rencana produksi (Production Plans) order ini.
     */
    public function plans(): HasMany
    {
        return $this->hasMany(ProductionPlan::class, 'order_id');
    }

    /**
     * Relasi ke roll hasil produksi order ini.
     */
    public function rolls(): HasMany
    {
        return $this->hasMany(ProductionRoll::class, 'order_id');
    }

    /**
     * Relasi ke Surat Jalan (Deliveries) untuk order ini.
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class, 'order_id');
    }

    /**
     * Relasi ke User pembuat order (created_by).
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relasi ke User penyetujui order (approved_by).
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Generate Nomor Order otomatis dengan format: ORD-YYYY-XXXXX
     */
    public static function generateOrderNumber(?int $year = null): string
    {
        $year = $year ?? (int) date('Y');
        $prefix = "ORD-{$year}-";

        // Cari nomor order terakhir pada tahun yang sama
        $lastOrder = static::where('order_number', 'LIKE', $prefix . '%')
            ->orderByRaw('LENGTH(order_number) DESC, order_number DESC')
            ->first();

        if ($lastOrder && preg_match('/^ORD-\d{4}-(\d+)$/', $lastOrder->order_number, $matches)) {
            $nextSequence = ((int) $matches[1]) + 1;
        } else {
            $nextSequence = 1;
        }

        return sprintf('%s%05d', $prefix, $nextSequence);
    }

    /**
     * Cek apakah order masih berstatus draft dan dapat diubah.
     */
    public function canBeEdited(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    /**
     * Cek apakah order dapat dikonfirmasi (dari DRAFT ke CONFIRMED).
     */
    public function canBeConfirmed(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    /**
     * Cek apakah order dapat di-approve.
     */
    public function canBeApproved(): bool
    {
        return in_array($this->status, [self::STATUS_CONFIRMED, self::STATUS_DRAFT]) && is_null($this->approved_at);
    }

    /**
     * Cek apakah order aman untuk dihapus (hanya DRAFT dan belum ada keterikatan produksi/pengiriman).
     */
    public function canBeDeleted(): bool
    {
        if ($this->status !== self::STATUS_DRAFT) {
            return false;
        }

        return !DB::table('production_rolls')->where('order_id', $this->id)->exists()
            && !DB::table('deliveries')->where('order_id', $this->id)->exists()
            && !DB::table('production_plans')->where('order_id', $this->id)->exists()
            && !DB::table('yarn_batches')->where('order_id', $this->id)->exists();
    }

    /**
     * Total target kg seluruh order items.
     */
    public function getTotalTargetKgAttribute(): float
    {
        if ($this->relationLoaded('items')) {
            return (float) $this->items->sum('target_kg');
        }
        return (float) $this->items()->sum('target_kg');
    }

    /**
     * Total estimasi biaya maklon (target_kg * tariff_per_kg).
     */
    public function getTotalEstimatedAmountAttribute(): float
    {
        if ($this->relationLoaded('items')) {
            return (float) $this->items->sum(function ($item) {
                return (float) $item->target_kg * (float) $item->tariff_per_kg;
            });
        }

        return (float) $this->items()->get()->sum(function ($item) {
            return (float) $item->target_kg * (float) $item->tariff_per_kg;
        });
    }

    /**
     * Total produksi aktual (kg) yang sudah ditimbang dan tidak di-reject.
     */
    public function getActualProductionKgAttribute(): float
    {
        return (float) DB::table('production_rolls')
            ->where('order_id', $this->id)
            ->whereNotIn('status', ['REJECTED', 'CANCELLED'])
            ->sum('weight_kg');
    }

    /**
     * Persentase progres produksi terhadap target.
     */
    public function getProgressPercentAttribute(): float
    {
        $target = $this->total_target_kg;
        if ($target <= 0) {
            return 0.0;
        }

        $actual = $this->actual_production_kg;
        $percent = ($actual / $target) * 100;

        return round(min(100.0, max(0.0, $percent)), 1);
    }

    /**
     * Menentukan index tahapan workflow saat ini (0 = DRAFT, 6 = COMPLETED).
     */
    public function getWorkflowStageIndex(): int
    {
        $idx = array_search($this->status, self::WORKFLOW_STAGES);
        return $idx === false ? -1 : $idx;
    }

    /**
     * Badge visual status sesuai industrial theme.
     */
    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            self::STATUS_DRAFT => [
                'bg' => 'bg-slate-500/10 border-slate-500/20 text-slate-400',
                'dot' => 'bg-slate-400',
                'label' => 'Draft',
            ],
            self::STATUS_CONFIRMED => [
                'bg' => 'bg-blue-500/10 border-blue-500/20 text-blue-400',
                'dot' => 'bg-blue-400',
                'label' => 'Confirmed',
            ],
            self::STATUS_PLANNED => [
                'bg' => 'bg-amber-500/10 border-amber-500/20 text-amber-400',
                'dot' => 'bg-amber-400',
                'label' => 'Planned',
            ],
            self::STATUS_IN_PRODUCTION => [
                'bg' => 'bg-cyan-500/10 border-cyan-500/20 text-cyan-400 animate-pulse',
                'dot' => 'bg-cyan-400',
                'label' => 'In Production',
            ],
            self::STATUS_QC => [
                'bg' => 'bg-purple-500/10 border-purple-500/20 text-purple-400',
                'dot' => 'bg-purple-400',
                'label' => 'Quality Control',
            ],
            self::STATUS_READY_TO_SHIP => [
                'bg' => 'bg-teal-500/10 border-teal-500/20 text-teal-400',
                'dot' => 'bg-teal-400',
                'label' => 'Ready to Ship',
            ],
            self::STATUS_COMPLETED => [
                'bg' => 'bg-emerald-500/10 border-emerald-500/20 text-emerald-400',
                'dot' => 'bg-emerald-400',
                'label' => 'Completed',
            ],
            self::STATUS_CANCELLED => [
                'bg' => 'bg-rose-500/10 border-rose-500/20 text-rose-400',
                'dot' => 'bg-rose-400',
                'label' => 'Cancelled',
            ],
            default => [
                'bg' => 'bg-slate-500/10 border-slate-500/20 text-slate-400',
                'dot' => 'bg-slate-400',
                'label' => $this->status,
            ],
        };
    }
}
