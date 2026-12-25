<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class ProductionPlan extends Model
{
    use HasFactory;

    protected $table = 'production_plans';

    public const STATUS_PLANNED = 'PLANNED';
    public const STATUS_IN_PROGRESS = 'IN_PROGRESS';
    public const STATUS_COMPLETED = 'COMPLETED';
    public const STATUS_CANCELLED = 'CANCELLED';

    public const STATUS_LABELS = [
        self::STATUS_PLANNED => 'Terjadwal (Planned)',
        self::STATUS_IN_PROGRESS => 'Sedang Berjalan (In Progress)',
        self::STATUS_COMPLETED => 'Selesai (Completed)',
        self::STATUS_CANCELLED => 'Dibatalkan (Cancelled)',
    ];

    protected $fillable = [
        'plan_number',
        'order_id',
        'order_item_id',
        'yarn_batch_id',
        'machine_id',
        'shift_id',
        'operator_id',
        'planned_date',
        'planned_weight_kg',
        'status',
        'created_by',
        'notes',
    ];

    protected $casts = [
        'planned_date' => 'date',
        'planned_weight_kg' => 'decimal:3',
    ];

    /**
     * Relasi ke Order induk.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /**
     * Relasi ke Item Order spesifik.
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    /**
     * Relasi ke Batch Pasokan Benang.
     */
    public function yarnBatch(): BelongsTo
    {
        return $this->belongsTo(YarnBatch::class, 'yarn_batch_id');
    }

    /**
     * Relasi ke Mesin Rajut yang ditugaskan.
     */
    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class, 'machine_id');
    }

    /**
     * Relasi ke Shift kerja.
     */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    /**
     * Relasi ke Operator mesin (Employee).
     */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'operator_id');
    }

    /**
     * Relasi ke User pembuat planning (Supervisor / Admin).
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relasi ke hasil roll produksi yang dihasilkan dari planning ini.
     */
    public function rolls(): HasMany
    {
        return $this->hasMany(ProductionRoll::class, 'production_plan_id');
    }

    /**
     * Relasi ke kendala produksi (production issues).
     */
    public function issues(): HasMany
    {
        return $this->hasMany(ProductionIssue::class, 'production_plan_id');
    }

    /**
     * Generate Nomor Rencana Produksi otomatis dengan format: PLN-YYYY-XXXXX
     */
    public static function generatePlanNumber(?int $year = null): string
    {
        $year = $year ?? (int) date('Y');
        $prefix = "PLN-{$year}-";

        // Cari nomor planning terakhir pada tahun yang sama
        $lastPlan = static::where('plan_number', 'LIKE', $prefix . '%')
            ->orderByRaw('LENGTH(plan_number) DESC, plan_number DESC')
            ->first();

        if ($lastPlan && preg_match('/^PLN-\d{4}-(\d+)$/', $lastPlan->plan_number, $matches)) {
            $nextSequence = ((int) $matches[1]) + 1;
        } else {
            $nextSequence = 1;
        }

        return sprintf('%s%05d', $prefix, $nextSequence);
    }

    /**
     * Cek apakah planning dapat diubah sebelum produksi dimulai.
     */
    public function canBeEdited(): bool
    {
        if ($this->status !== self::STATUS_PLANNED) {
            return false;
        }

        return !DB::table('production_rolls')->where('production_plan_id', $this->id)->exists();
    }

    /**
     * Cek apakah planning dapat dihapus.
     */
    public function canBeDeleted(): bool
    {
        return !DB::table('production_rolls')->where('production_plan_id', $this->id)->exists()
            && !DB::table('production_issues')->where('production_plan_id', $this->id)->exists();
    }

    /**
     * Realisasi aktual produksi (kg) untuk planning ini.
     */
    public function getActualProductionKgAttribute(): float
    {
        return (float) DB::table('production_rolls')
            ->where('production_plan_id', $this->id)
            ->whereNotIn('status', ['REJECTED', 'CANCELLED'])
            ->sum('weight_kg');
    }

    /**
     * Persentase pencapaian target planning (%).
     */
    public function getProgressPercentAttribute(): float
    {
        $planned = (float) $this->planned_weight_kg;
        if ($planned <= 0) {
            return 0.0;
        }
        $actual = $this->actual_production_kg;
        return round(min(100.0, max(0.0, ($actual / $planned) * 100)), 1);
    }

    /**
     * Badge visual status planning.
     */
    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            self::STATUS_PLANNED => [
                'bg' => 'bg-amber-500/10 border-amber-500/20 text-amber-400',
                'dot' => 'bg-amber-400',
                'label' => 'Terjadwal (Planned)',
            ],
            self::STATUS_IN_PROGRESS => [
                'bg' => 'bg-cyan-500/10 border-cyan-500/20 text-cyan-400',
                'dot' => 'bg-cyan-400 animate-pulse',
                'label' => 'Sedang Berjalan (In Progress)',
            ],
            self::STATUS_COMPLETED => [
                'bg' => 'bg-emerald-500/10 border-emerald-500/20 text-emerald-400',
                'dot' => 'bg-emerald-400',
                'label' => 'Selesai (Completed)',
            ],
            self::STATUS_CANCELLED => [
                'bg' => 'bg-rose-500/10 border-rose-500/20 text-rose-400',
                'dot' => 'bg-rose-400',
                'label' => 'Dibatalkan (Cancelled)',
            ],
            default => [
                'bg' => 'bg-slate-500/10 border-slate-500/20 text-slate-400',
                'dot' => 'bg-slate-400',
                'label' => $this->status,
            ],
        };
    }
}
