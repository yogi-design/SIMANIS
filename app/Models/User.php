<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'role_id',
        'username',
        'password',
        'status',
        'last_login_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Relasi: User belongsTo Role
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    /**
     * Relasi ke Employee.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    /**
     * Accessor untuk nama tampilan pengguna (name fallback ke username).
     */
    public function getNameAttribute(): string
    {
        return $this->employee?->employee_name ?? $this->username;
    }

    /**
     * Cek apakah status user adalah ACTIVE.
     */
    public function isActive(): bool
    {
        return $this->status === 'ACTIVE';
    }

    /**
     * Memeriksa apakah pengguna memiliki salah satu role yang diberikan.
     * Mendukung string tunggal, array, atau beberapa argumen.
     * Contoh: $user->hasRole('ADMIN') atau $user->hasRole('ADMIN', 'SUPERADMIN')
     */
    public function hasRole(...$roles): bool
    {
        if (! $this->relationLoaded('role')) {
            $this->load('role');
        }

        if (! $this->role) {
            return false;
        }

        $userRole = strtoupper($this->role->role_code);

        // Flatten array jika argumen berupa array atau string
        $flattenedRoles = [];
        foreach ($roles as $role) {
            if (is_array($role)) {
                foreach ($role as $r) {
                    $flattenedRoles[] = strtoupper($r);
                }
            } else {
                $flattenedRoles[] = strtoupper($role);
            }
        }

        return in_array($userRole, $flattenedRoles, true);
    }

    /**
     * Helper Shorthand per Role
     */
    public function isOwner(): bool
    {
        return $this->hasRole(Role::OWNER);
    }

    public function isSupervisor(): bool
    {
        return $this->hasRole(Role::SUPERVISOR);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::ADMIN);
    }

    public function isOperator(): bool
    {
        return $this->hasRole(Role::OPERATOR);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SUPERADMIN);
    }

    /**
     * Menentukan URL dashboard berdasarkan aturan role pengguna:
     * - OPERATOR   → /operator/dashboard
     * - OWNER, SUPERVISOR, ADMIN, SUPERADMIN → /dashboard
     */
    public function getDashboardRedirectUrl(): string
    {
        if ($this->isOperator()) {
            return '/operator/dashboard';
        }

        return '/dashboard';
    }

    /**
     * Kolom remember_token tidak ada pada tabel users existing.
     */
    public function getRememberTokenName(): string
    {
        return '';
    }
}
