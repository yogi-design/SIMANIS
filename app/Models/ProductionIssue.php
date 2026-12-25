<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionIssue extends Model
{
    use HasFactory;

    protected $table = 'production_issues';

    public const STATUS_OPEN = 'OPEN';
    public const STATUS_INVESTIGATING = 'INVESTIGATING';
    public const STATUS_RESOLVED = 'RESOLVED';
    public const STATUS_CLOSED = 'CLOSED';

    public const SEVERITY_LOW = 'LOW';
    public const SEVERITY_MEDIUM = 'MEDIUM';
    public const SEVERITY_HIGH = 'HIGH';
    public const SEVERITY_CRITICAL = 'CRITICAL';

    public const STATUS_LABELS = [
        self::STATUS_OPEN => 'Terbuka (Open)',
        self::STATUS_INVESTIGATING => 'Investigasi',
        self::STATUS_RESOLVED => 'Terselesaikan (Resolved)',
        self::STATUS_CLOSED => 'Ditutup (Closed)',
    ];

    public const SEVERITY_LABELS = [
        self::SEVERITY_LOW => 'Rendah (Low)',
        self::SEVERITY_MEDIUM => 'Sedang (Medium)',
        self::SEVERITY_HIGH => 'Tinggi (High)',
        self::SEVERITY_CRITICAL => 'Kritis (Critical)',
    ];

    protected $fillable = [
        'production_roll_id',
        'production_plan_id',
        'machine_id',
        'issue_date',
        'issue_type',
        'description',
        'severity',
        'action_taken',
        'status',
        'reported_by',
        'resolved_by',
        'resolved_at',
    ];

    protected $casts = [
        'issue_date' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    /**
     * Relasi ke Mesin terkait kendala.
     */
    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class, 'machine_id');
    }

    /**
     * Relasi ke Roll Produksi terkait.
     */
    public function roll(): BelongsTo
    {
        return $this->belongsTo(ProductionRoll::class, 'production_roll_id');
    }

    /**
     * Relasi ke Rencana Produksi terkait.
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(ProductionPlan::class, 'production_plan_id');
    }

    /**
     * Relasi ke User pelapor.
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    /**
     * Relasi ke User yang menyelesaikan kendala.
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * Label visual status.
     */
    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /**
     * Label visual tingkat keparahan (Severity).
     */
    public function getSeverityLabelAttribute(): string
    {
        return self::SEVERITY_LABELS[$this->severity] ?? $this->severity;
    }

    /**
     * Badge CSS severity.
     */
    public function getSeverityBadgeClassesAttribute(): string
    {
        return match ($this->severity) {
            self::SEVERITY_CRITICAL => 'bg-rose-500/20 text-rose-300 border-rose-500/40',
            self::SEVERITY_HIGH => 'bg-amber-500/20 text-amber-300 border-amber-500/40',
            self::SEVERITY_MEDIUM => 'bg-cyan-500/15 text-cyan-300 border-cyan-500/30',
            self::SEVERITY_LOW => 'bg-slate-700/30 text-slate-300 border-slate-600',
            default => 'bg-slate-800 text-slate-400 border-slate-700',
        };
    }

    /**
     * Badge CSS status.
     */
    public function getStatusBadgeClassesAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_OPEN => 'bg-rose-500/10 text-rose-400 border-rose-500/30',
            self::STATUS_INVESTIGATING => 'bg-amber-500/10 text-amber-400 border-amber-500/30',
            self::STATUS_RESOLVED, self::STATUS_CLOSED => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30',
            default => 'bg-slate-800 text-slate-400 border-slate-700',
        };
    }
}
