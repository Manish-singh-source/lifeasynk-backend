<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Admin extends Authenticatable
{
    use HasApiTokens, HasUuids, Notifiable;

    public const ROLE = 'super';

    protected $fillable = ['name', 'email', 'password', 'role'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['status' => 'active', 'failed_attempts' => 0, 'session_version' => 1];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'locked_until' => 'datetime',
            'session_version' => 'integer',
        ];
    }

    /** An older account with another role, or a disabled one, cannot use the panel. */
    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE && $this->status === 'active';
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }
}
