<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/** A record of one staff action. It can be added but never changed or removed. */
class AuditLog extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = ['admin_id', 'action', 'target_type', 'target_id', 'reason'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit logs cannot be edited.'));
        static::deleting(fn () => throw new LogicException('Audit logs cannot be deleted.'));
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }
}
