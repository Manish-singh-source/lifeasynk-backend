<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\User;

class AuditLogService
{
    public function record(Admin $admin, string $action, ?User $target = null, ?string $reason = null): void
    {
        AuditLog::create([
            'admin_id' => $admin->id,
            'action' => $action,
            'target_type' => $target ? 'user' : null,
            'target_id' => $target?->id,
            'reason' => $reason,
        ]);
    }
}
