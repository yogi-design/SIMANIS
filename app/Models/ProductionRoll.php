<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionRoll extends Model
{
    use HasFactory;

    protected $table = 'production_rolls';

    public const STATUS_PRODUCED = 'PRODUCED';
    public const STATUS_INSPECTED = 'INSPECTED';
    public const STATUS_PASSED = 'PASSED';
    public const STATUS_REJECTED = 'REJECTED';
    public const STATUS_CANCELLED = 'CANCELLED';

    public const STATUS_LABELS = [
        self::STATUS_PRODUCED => 'PRODUCED',
        self::STATUS_INSPECTED => 'INSPECTED',
        self::STATUS_PASSED => 'PASSED',
        self::STATUS_REJECTED => 'REJECTED',
        self::STATUS_CANCELLED => 'CANCELLED',
    ];

    protected $fillable = [
        'roll_number',
        'production_plan_id',
        'order_id',
        'order_item_id',
        'yarn_batch_id',
        'machine_id',
        'shift_id',
        'operator_id',
        'production_datetime',
        'weight_kg',
        'status',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'production_datetime' => 'datetime',
        'weight_kg' => 'decimal:3',
    ];

    /**
     * Generator nomor roll otomatis dengan format: ROLL-YYYYMMDD-XXXXX
     * Contoh: ROLL-20261006-00001
     */
    public static function generateRollNumber(?string $date = null): string
    {
        $dateStr = $date ? date('Ymd', strtotime($date)) : date('Ymd');
        $prefix = "ROLL-{$dateStr}-";

        $latest = self::where('roll_number', 'LIKE', "{$prefix}%")
            ->orderBy('roll_number', 'desc')
            ->first();

        if ($latest && preg_match('/-(\d{5})$/', $latest->roll_number, $matches)) {
            $nextSequence = (int) $matches[1] + 1;
        } else {
            $nextSequence = 1;
        }

        return sprintf('%s%05d', $prefix, $nextSequence);
    }

    /**
     * Relasi ke Rencana Produksi (Production Plan).
     */
    public function productionPlan(): BelongsTo
    {
        return $this->belongsTo(ProductionPlan::class, 'production_plan_id');
    }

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
     * Relasi ke Lot Benang (Yarn Batch).
     */
    public function yarnBatch(): BelongsTo
    {
        return $this->belongsTo(YarnBatch::class, 'yarn_batch_id');
    }

    /**
     * Relasi ke Mesin Rajut.
     */
    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class, 'machine_id');
    }

    /**
     * Relasi ke Shift Kerja.
     */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    /**
     * Relasi ke Karyawan Operator.
     */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'operator_id');
    }

    /**
     * Relasi ke Akun User pembuat.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relasi ke riwayat Quality Control (QC).
     */
    public function qualityControls(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(QualityControl::class, 'roll_id');
    }

    /**
     * Relasi ke hasil QC terbaru.
     */
    public function latestQc(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(QualityControl::class, 'roll_id')->latestOfMany();
    }

    /**
     * Alias ke QC terbaru.
     */
    public function qc(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->latestQc();
    }

    /**
     * Cek kelayakan untuk proses delivery normal (Hanya roll dengan QC status PASS).
     */
    public function isEligibleForDelivery(): bool
    {
        if ($this->relationLoaded('latestQc') && $this->latestQc) {
            return $this->latestQc->result === QualityControl::RESULT_PASS;
        }

        $qc = $this->latestQc ?? $this->qualityControls()->latest('qc_date')->latest('id')->first();
        if ($qc) {
            return $qc->result === QualityControl::RESULT_PASS;
        }

        return $this->status === self::STATUS_PASSED;
    }

    /**
     * Relasi ke rincian surat jalan (delivery_details).
     */
    public function deliveryDetail(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(DeliveryDetail::class, 'roll_id');
    }

    /**
     * Relasi ke Surat Jalan melalui delivery_details.
     */
    public function delivery(): \Illuminate\Database\Eloquent\Relations\HasOneThrough
    {
        return $this->hasOneThrough(Delivery::class, DeliveryDetail::class, 'roll_id', 'id', 'id', 'delivery_id');
    }

    /**
     * Relasi ke rincian kontrabon (contract_bon_details).
     */
    public function contractBonDetail(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ContractBonDetail::class, 'roll_id');
    }

    /**
     * Relasi ke Surat Kontrabon melalui contract_bon_details.
     */
    public function contractBon(): \Illuminate\Database\Eloquent\Relations\HasOneThrough
    {
        return $this->hasOneThrough(ContractBon::class, ContractBonDetail::class, 'roll_id', 'id', 'id', 'contract_bon_id');
    }

    /**
     * Relasi ke kendala produksi (production issues).
     */
    public function issues(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ProductionIssue::class, 'production_roll_id');
    }

    /**
     * Label visual status roll.
     */
    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /**
     * Kelas badge warna visual untuk UI.
     */
    public function getStatusBadgeClassesAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PRODUCED => 'bg-teal-500/10 text-teal-400 border-teal-500/30',
            self::STATUS_PASSED => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30',
            self::STATUS_INSPECTED => 'bg-cyan-500/10 text-cyan-400 border-cyan-500/30',
            self::STATUS_REJECTED => 'bg-rose-500/10 text-rose-400 border-rose-500/30',
            self::STATUS_CANCELLED => 'bg-slate-700/30 text-slate-400 border-slate-600',
            default => 'bg-slate-800 text-slate-300 border-slate-700',
        };
    }
}
