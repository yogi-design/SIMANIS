<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MachineDowntime extends Model
{
    use HasFactory;

    protected $table = 'machine_downtime';

    public const STATUS_OPEN = 'OPEN';
    public const STATUS_RESOLVED = 'RESOLVED';

    public const STATUS_LABELS = [
        self::STATUS_OPEN => 'Mesin Berhenti (DOWN)',
        self::STATUS_RESOLVED => 'Selesai / Pulih (Resolved)',
    ];

    protected $fillable = [
        'machine_id',
        'start_datetime',
        'end_datetime',
        'duration_minutes',
        'reason',
        'action_taken',
        'status',
        'reported_by',
        'notes',
    ];

    protected $casts = [
        'start_datetime' => 'datetime',
        'end_datetime' => 'datetime',
        'duration_minutes' => 'integer',
    ];

    /**
     * Relasi ke Mesin terkait.
     */
    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class, 'machine_id');
    }

    /**
     * Relasi ke Petugas pelapor.
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    /**
     * Hitung durasi downtime dalam menit.
     */
    public function calculateDuration(): int
    {
        if (! $this->start_datetime) {
            return 0;
        }

        $end = $this->end_datetime ?? now();
        return max(0, (int) $this->start_datetime->diffInMinutes($end));
    }

    /**
     * Format tampilan durasi yang ramah pengguna (contoh: 2 jam 15 menit).
     */
    public function getFormattedDurationAttribute(): string
    {
        $minutes = $this->duration_minutes ?? $this->calculateDuration();
        if ($minutes < 60) {
            return $minutes . ' menit';
        }

        $hours = floor($minutes / 60);
        $remMinutes = $minutes % 60;
        return $hours . ' jam ' . ($remMinutes > 0 ? $remMinutes . ' mnt' : '');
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
            self::STATUS_OPEN => 'bg-rose-500/10 text-rose-400 border-rose-500/30',
            self::STATUS_RESOLVED => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30',
            default => 'bg-slate-800 text-slate-300 border-slate-700',
        };
    }
}
