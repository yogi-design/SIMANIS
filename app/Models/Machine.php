<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Machine extends Model
{
    use HasFactory;

    protected $table = 'machines';

    protected $fillable = [
        'machine_code',
        'machine_name',
        'brand',
        'capacity_kg_day',
        'status',
        'location',
        'notes',
    ];

    protected $casts = [
        'capacity_kg_day' => 'decimal:2',
    ];

    /**
     * Cek apakah mesin sudah memiliki riwayat produksi (production rolls).
     */
    public function hasProductionHistory(): bool
    {
        return \Illuminate\Support\Facades\DB::table('production_rolls')
            ->where('machine_id', $this->id)
            ->exists();
    }

    /**
     * Relasi ke rencana produksi mesin ini.
     */
    public function plans(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ProductionPlan::class, 'machine_id');
    }

    /**
     * Relasi ke roll produksi yang dirajut di mesin ini.
     */
    public function rolls(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ProductionRoll::class, 'machine_id');
    }

    /**
     * Hitung total roll produksi yang pernah dihasilkan mesin.
     */
    public function productionRollsCount(): int
    {
        return \Illuminate\Support\Facades\DB::table('production_rolls')
            ->where('machine_id', $this->id)
            ->count();
    }

    /**
     * Hitung total akumulasi kg produksi yang pernah dirajut mesin.
     */
    public function totalProductionKg(): float
    {
        return (float) \Illuminate\Support\Facades\DB::table('production_rolls')
            ->where('machine_id', $this->id)
            ->whereNotIn('status', ['REJECTED', 'CANCELLED'])
            ->sum('weight_kg');
    }

    public const STATUS_RUNNING = 'RUNNING';
    public const STATUS_ACTIVE = 'ACTIVE';
    public const STATUS_MAINTENANCE = 'MAINTENANCE';
    public const STATUS_DOWN = 'DOWN';
    public const STATUS_INACTIVE = 'INACTIVE';

    public const STATUS_LABELS = [
        self::STATUS_RUNNING => 'Beroperasi (Running)',
        self::STATUS_ACTIVE => 'Aktif (Running)',
        self::STATUS_MAINTENANCE => 'Perawatan (Maintenance)',
        self::STATUS_DOWN => 'Berhenti (DOWN / Rusak)',
        self::STATUS_INACTIVE => 'Tidak Aktif (Inactive)',
    ];

    /**
     * Hitung riwayat downtime mesin.
     */
    public function downtimeCount(): int
    {
        return $this->downtimes()->count();
    }

    /**
     * Hitung riwayat maintenance mesin.
     */
    public function maintenanceCount(): int
    {
        return $this->maintenances()->count();
    }

    /**
     * Relasi ke riwayat dan jadwal maintenance mesin.
     */
    public function maintenances(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(MachineMaintenance::class, 'machine_id');
    }

    /**
     * Relasi ke kejadian downtime mesin.
     */
    public function downtimes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(MachineDowntime::class, 'machine_id');
    }

    /**
     * Relasi ke kendala produksi (production issues).
     */
    public function issues(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ProductionIssue::class, 'machine_id');
    }

    /**
     * Maintenance terakhir yang telah selesai.
     */
    public function latestMaintenance(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(MachineMaintenance::class, 'machine_id')
            ->where('status', MachineMaintenance::STATUS_COMPLETED)
            ->latestOfMany('maintenance_date');
    }

    /**
     * Jadwal maintenance berikutnya yang terdekat.
     */
    public function nextScheduledMaintenance(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(MachineMaintenance::class, 'machine_id')
            ->whereNotNull('next_maintenance_date')
            ->where('next_maintenance_date', '>=', now()->toDateString())
            ->oldestOfMany('next_maintenance_date');
    }

    /**
     * Kejadian downtime aktif saat ini (OPEN).
     */
    public function activeDowntime(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(MachineDowntime::class, 'machine_id')
            ->where('status', MachineDowntime::STATUS_OPEN)
            ->latestOfMany('start_datetime');
    }

    /**
     * Label visual status mesin.
     */
    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /**
     * Styling badge status visual.
     */
    public function getStatusBadgeClassesAttribute(): string
    {
        return match (strtoupper($this->status)) {
            self::STATUS_RUNNING, self::STATUS_ACTIVE => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30',
            self::STATUS_MAINTENANCE => 'bg-amber-500/10 text-amber-400 border-amber-500/30',
            self::STATUS_DOWN => 'bg-rose-500/10 text-rose-400 border-rose-500/30',
            self::STATUS_INACTIVE => 'bg-slate-700/30 text-slate-400 border-slate-600',
            default => 'bg-slate-800 text-slate-300 border-slate-700',
        };
    }
}
