<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grammage extends Model
{
    use HasFactory;

    protected $table = 'grammages';

    protected $fillable = [
        'grammage_code',
        'value_gram',
        'description',
        'status',
    ];

    protected $casts = [
        'value_gram' => 'decimal:2',
    ];

    /**
     * Relasi ke tarif per gramasi.
     */
    public function tariffs(): HasMany
    {
        return $this->hasMany(Tariff::class, 'grammage_id');
    }
}
