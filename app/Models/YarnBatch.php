<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class YarnBatch extends Model
{
    use HasFactory;

    protected $table = 'yarn_batches';

    public const STATUS_AVAILABLE = 'AVAILABLE';
    public const STATUS_IN_USE = 'IN_USE';
    public const STATUS_DEPLETED = 'DEPLETED';
    public const STATUS_RETURNED = 'RETURNED';

    public const STATUS_LABELS = [
        self::STATUS_AVAILABLE => 'Tersedia (Utuh)',
        self::STATUS_IN_USE => 'Sedang Digunakan',
        self::STATUS_DEPLETED => 'Habis (Depleted)',
        self::STATUS_RETURNED => 'Dikembalikan (Returned)',
    ];

    protected $fillable = [
        'batch_number',
        'customer_id',
        'order_id',
        'order_item_id',
        'yarn_id',
        'received_date',
        'received_weight_kg',
        'remaining_weight_kg',
        'status',
        'received_by',
        'document_number',
        'notes',
    ];

    protected $casts = [
        'received_date' => 'date',
        'received_weight_kg' => 'decimal:3',
        'remaining_weight_kg' => 'decimal:3',
    ];

    /**
     * Relasi ke Customer pemilik / pengirim benang.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /**
     * Relasi ke Order tujuan pemakaian (opsional).
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /**
     * Relasi ke Item Order spesifik (opsional).
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    /**
     * Relasi ke Master Jenis Benang.
     */
    public function yarn(): BelongsTo
    {
        return $this->belongsTo(Yarn::class, 'yarn_id');
    }

    /**
     * Relasi ke User penerima benang (received_by).
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /**
     * Relasi ke riwayat mutasi / pergerakan material pada batch ini.
     */
    public function movements(): HasMany
    {
        return $this->hasMany(YarnMovement::class, 'yarn_batch_id')
            ->orderBy('movement_date', 'desc')
            ->orderBy('id', 'desc');
    }

    /**
     * Generate Nomor Batch otomatis dengan format: YB-YYYY-XXXXX
     */
    public static function generateBatchNumber(?int $year = null): string
    {
        $year = $year ?? (int) date('Y');
        $prefix = "YB-{$year}-";

        // Cari nomor batch terakhir pada tahun yang sama
        $lastBatch = static::where('batch_number', 'LIKE', $prefix . '%')
            ->orderByRaw('LENGTH(batch_number) DESC, batch_number DESC')
            ->first();

        if ($lastBatch && preg_match('/^YB-\d{4}-(\d+)$/', $lastBatch->batch_number, $matches)) {
            $nextSequence = ((int) $matches[1]) + 1;
        } else {
            $nextSequence = 1;
        }

        return sprintf('%s%05d', $prefix, $nextSequence);
    }

    /**
     * Berat benang yang sudah terpakai / keluar (kg).
     * Used Weight = Received Weight - Remaining Weight
     */
    public function getUsedWeightKgAttribute(): float
    {
        $received = (float) $this->received_weight_kg;
        $remaining = (float) $this->remaining_weight_kg;
        return max(0.0, round($received - $remaining, 3));
    }

    /**
     * Persentase pemakaian benang (%).
     */
    public function getUsagePercentAttribute(): float
    {
        $received = (float) $this->received_weight_kg;
        if ($received <= 0) {
            return 0.0;
        }
        $used = $this->used_weight_kg;
        return round(min(100.0, max(0.0, ($used / $received) * 100)), 1);
    }

    /**
     * Persentase sisa benang (%).
     */
    public function getRemainingPercentAttribute(): float
    {
        $received = (float) $this->received_weight_kg;
        if ($received <= 0) {
            return 0.0;
        }
        $remaining = (float) $this->remaining_weight_kg;
        return round(min(100.0, max(0.0, ($remaining / $received) * 100)), 1);
    }

    /**
     * Cek apakah batch aman untuk dihapus (belum ada pemakaian / transaksi produksi).
     */
    public function canBeDeleted(): bool
    {
        // Jika sudah ada pemakaian (remaining != received)
        if ((float) $this->remaining_weight_kg !== (float) $this->received_weight_kg) {
            return false;
        }

        return !DB::table('production_plans')->where('yarn_batch_id', $this->id)->exists()
            && !DB::table('production_rolls')->where('yarn_batch_id', $this->id)->exists()
            && $this->movements()->where('movement_type', '!=', YarnMovement::TYPE_RECEIPT)->count() === 0;
    }

    /**
     * Badge visual status sesuai industrial design SIMANIS.
     */
    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            self::STATUS_AVAILABLE => [
                'bg' => 'bg-emerald-500/10 border-emerald-500/20 text-emerald-400',
                'dot' => 'bg-emerald-400',
                'label' => 'Tersedia',
            ],
            self::STATUS_IN_USE => [
                'bg' => 'bg-cyan-500/10 border-cyan-500/20 text-cyan-400',
                'dot' => 'bg-cyan-400 animate-pulse',
                'label' => 'Sedang Digunakan',
            ],
            self::STATUS_DEPLETED => [
                'bg' => 'bg-slate-500/10 border-slate-500/20 text-slate-400',
                'dot' => 'bg-slate-400',
                'label' => 'Habis',
            ],
            self::STATUS_RETURNED => [
                'bg' => 'bg-purple-500/10 border-purple-500/20 text-purple-400',
                'dot' => 'bg-purple-400',
                'label' => 'Dikembalikan',
            ],
            default => [
                'bg' => 'bg-slate-500/10 border-slate-500/20 text-slate-400',
                'dot' => 'bg-slate-400',
                'label' => $this->status,
            ],
        };
    }
}
