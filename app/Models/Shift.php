<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    use HasFactory;

    protected $table = 'shifts';

    protected $fillable = [
        'shift_code',
        'shift_name',
        'start_time',
        'end_time',
        'status',
        'notes',
    ];

    /**
     * Relasi ke rencana produksi pada shift ini.
     */
    public function plans(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ProductionPlan::class, 'shift_id');
    }
}
