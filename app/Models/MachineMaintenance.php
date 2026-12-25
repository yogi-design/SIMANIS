<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MachineMaintenance extends Model
{
    use HasFactory;

    protected $table = 'machine_maintenance';

    public const STATUS_SCHEDULED = 'SCHEDULED';
    public const STATUS_IN_PROGRESS = 'IN_PROGRESS';
    public const STATUS_COMPLETED = 'COMPLETED';
    public const STATUS_CANCELLED = 'CANCELLED';

    public const TYPE_PREVENTIVE = 'PREVENTIVE';
    public const TYPE_CORRECTIVE = 'CORRECTIVE';
    public const TYPE_OVERHAUL = 'OVERHAUL';
    public const TYPE_RUTIN = 'RUTIN';

    public const STATUS_LABELS = [
        self::STATUS_SCHEDULED => 'Terjadwal (Scheduled)',
        self::STATUS_IN_PROGRESS => 'Sedang Dikerjakan (In Progress)',
        self::STATUS_COMPLETED => 'Selesai (Completed)',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    protected $fillable = [
        'machine_id',
        'maintenance_date',
        'maintenance_type',
        'description',
        'technician',
        'cost',
        'next_maintenance_date',
        'status',
        'created_by',
        'notes',
    ];

    protected $casts = [
        'maintenance_date' => 'date',
        'next_maintenance_date' => 'date',
        'cost' => 'decimal:2',
    ];

    /**
     * Relasi ke Mesin yang diservis.
     */
    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class, 'machine_id');
    }

    /**
     * Relasi ke Akun pencatat.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Cek apakah tanggal jadwal berikutnya mendekati batas (<= 7 hari ke depan) atau terlambat.
     */
    public function isApproachingSchedule(): bool
    {
        if (! $this->next_maintenance_date) {
            return false;
        }

        $days = now()->startOfDay()->diffInDays($this->next_maintenance_date->startOfDay(), false);
        return $days <= 7;
    }

    /**
     * Cek apakah sudah jatuh tempo (overdue).
     */
    public function isOverdue(): bool
    {
        if (! $this->next_maintenance_date) {
            return false;
        }

        return $this->next_maintenance_date->startOfDay()->isPast();
    }

    /**
     * Label visual status.
     */
    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /**
     * Styling badge status.
     */
    public function getStatusBadgeClassesAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_SCHEDULED => 'bg-cyan-500/10 text-cyan-400 border-cyan-500/30',
            self::STATUS_IN_PROGRESS => 'bg-amber-500/10 text-amber-400 border-amber-500/30',
            self::STATUS_COMPLETED => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30',
            self::STATUS_CANCELLED => 'bg-rose-500/10 text-rose-400 border-rose-500/30',
            default => 'bg-slate-800 text-slate-300 border-slate-700',
        };
    }
}
