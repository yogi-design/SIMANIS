<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLog extends Model
{
    use HasFactory;

    protected $table = 'audit_logs';

    // Tabel audit_logs hanya memiliki created_at (tanpa updated_at)
    public $timestamps = false;

    // Aksi audit yang didukung sistem SIMANIS
    public const ACTION_LOGIN = 'LOGIN';
    public const ACTION_LOGOUT = 'LOGOUT';
    public const ACTION_CREATE = 'CREATE';
    public const ACTION_UPDATE = 'UPDATE';
    public const ACTION_DELETE = 'DELETE';
    public const ACTION_APPROVE = 'APPROVE';
    public const ACTION_CONFIRM = 'CONFIRM';
    public const ACTION_QC = 'QC';
    public const ACTION_DELIVERY = 'DELIVERY';
    public const ACTION_CONTRACT_BON = 'CONTRACT_BON';
    public const ACTION_MAINTENANCE = 'MAINTENANCE';

    public const ACTIONS = [
        self::ACTION_LOGIN,
        self::ACTION_LOGOUT,
        self::ACTION_CREATE,
        self::ACTION_UPDATE,
        self::ACTION_DELETE,
        self::ACTION_APPROVE,
        self::ACTION_CONFIRM,
        self::ACTION_QC,
        self::ACTION_DELIVERY,
        self::ACTION_CONTRACT_BON,
        self::ACTION_MAINTENANCE,
    ];

    protected $fillable = [
        'user_id',
        'action',
        'table_name',
        'record_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Relasi ke Pengguna yang melakukan aktivitas.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Sanitasi data untuk menjamin kerahasiaan:
     * ATURAN KEAMANAN: "Jangan menyimpan password ke audit log."
     */
    public static function sanitize(mixed $data): mixed
    {
        if (is_null($data)) {
            return null;
        }

        if (is_string($data)) {
            $decoded = json_decode($data, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return static::sanitize($decoded);
            }
            return $data;
        }

        if (! is_array($data)) {
            return $data;
        }

        $sensitiveKeys = [
            'password',
            'password_confirmation',
            'password_hash',
            'secret',
            'token',
            'remember_token',
            '_token'
        ];

        $cleaned = [];
        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string) $key);
            if (in_array($lowerKey, $sensitiveKeys, true)) {
                $cleaned[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $cleaned[$key] = static::sanitize($value);
            } else {
                $cleaned[$key] = $value;
            }
        }

        return $cleaned;
    }

    /**
     * Helper method terpusat untuk mencatat audit log SIMANIS.
     */
    public static function record(
        string $action,
        ?string $tableName = null,
        int|string|null $recordId = null,
        mixed $oldValues = null,
        mixed $newValues = null,
        ?string $reason = null,
        ?int $userId = null
    ): self {
        $user = Auth::user();
        $userId = $userId ?? Auth::id();
        $username = $user?->username ?? 'system';
        $nowIso = now()->toIso8601String();

        $cleanOld = static::sanitize($oldValues);
        $cleanNew = static::sanitize($newValues);

        // Standardisasi format payload terstruktur
        if (! is_array($cleanOld) && ! is_null($cleanOld)) {
            $cleanOld = ['old_value' => $cleanOld];
        }
        if (! is_array($cleanNew) && ! is_null($cleanNew)) {
            $cleanNew = ['new_value' => $cleanNew];
        }

        if (is_array($cleanOld)) {
            if (! isset($cleanOld['user'])) {
                $cleanOld['user'] = $username;
            }
            if (! isset($cleanOld['timestamp'])) {
                $cleanOld['timestamp'] = $nowIso;
            }
        }

        if (is_array($cleanNew)) {
            if (! isset($cleanNew['user'])) {
                $cleanNew['user'] = $username;
            }
            if (! isset($cleanNew['timestamp'])) {
                $cleanNew['timestamp'] = $nowIso;
            }
            if ($reason && ! isset($cleanNew['reason'])) {
                $cleanNew['reason'] = $reason;
            }
        } elseif ($reason) {
            $cleanNew = [
                'user' => $username,
                'timestamp' => $nowIso,
                'reason' => $reason,
            ];
        }

        $ip = null;
        $userAgent = null;
        try {
            $ip = Request::ip();
            $userAgent = Request::userAgent();
        } catch (\Throwable) {
            // CLI / background tasks
        }

        return static::create([
            'user_id' => $userId,
            'action' => strtoupper($action),
            'table_name' => $tableName,
            'record_id' => $recordId,
            'old_values' => $cleanOld,
            'new_values' => $cleanNew,
            'ip_address' => $ip,
            'user_agent' => $userAgent ? substr($userAgent, 0, 500) : null,
            'created_at' => now(),
        ]);
    }

    /**
     * Shortcut khusus untuk perubahan penting (old_value, new_value, user, timestamp, reason).
     */
    public static function logCriticalChange(
        string $action,
        string $tableName,
        int|string $recordId,
        string $field,
        mixed $oldValue,
        mixed $newValue,
        ?string $reason = null,
        ?int $userId = null
    ): self {
        $user = Auth::user();
        $username = $user?->username ?? 'system';
        $nowIso = now()->toIso8601String();

        $oldPayload = [
            'field' => $field,
            'old_value' => static::sanitize($oldValue),
            'new_value' => static::sanitize($newValue),
            $field => static::sanitize($oldValue),
            'user' => $username,
            'timestamp' => $nowIso,
            'reason' => $reason ?? 'Perubahan data operasional',
        ];

        $newPayload = [
            'field' => $field,
            'old_value' => static::sanitize($oldValue),
            'new_value' => static::sanitize($newValue),
            $field => static::sanitize($newValue),
            'user' => $username,
            'timestamp' => $nowIso,
            'reason' => $reason ?? 'Perubahan data operasional',
        ];

        return static::record(
            action: $action,
            tableName: $tableName,
            recordId: $recordId,
            oldValues: $oldPayload,
            newValues: $newPayload,
            reason: $reason,
            userId: $userId
        );
    }
}
