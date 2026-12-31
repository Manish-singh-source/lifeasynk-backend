<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class Admin extends Authenticatable
{
    use HasApiTokens, HasUuids;

    public const ROLES = ['super', 'support', 'finance'];

    protected $fillable = ['name', 'email', 'password', 'role', 'two_factor_secret'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret'];

    protected $attributes = ['status' => 'active', 'failed_attempts' => 0];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'locked_until' => 'datetime',
        ];
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }
}
