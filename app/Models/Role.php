<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $table = 'roles';

    // Daftar role_code standar SIMANIS (Konstanta agar tidak hardcoded di controller)
    public const OWNER = 'OWNER';
    public const SUPERVISOR = 'SUPERVISOR';
    public const ADMIN = 'ADMIN';
    public const OPERATOR = 'OPERATOR';
    public const SUPERADMIN = 'SUPERADMIN';

    protected $fillable = [
        'role_code',
        'role_name',
        'description',
        'status',
    ];

    /**
     * Relasi: Role hasMany Users
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id');
    }
}
