<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\AuditLog;

class AuditLogService
{
    public function record(Admin $admin, string $action, string $target = '', string $reason = ''): void
    {
        AuditLog::create([
            'admin_id' => $admin->id,
            'staff_name' => $admin->name,
            'action' => $action,
            'target' => $target,
            'reason' => $reason,
        ]);
    }
}
