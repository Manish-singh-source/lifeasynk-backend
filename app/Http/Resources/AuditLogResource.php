<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(schema: 'AuditLog', properties: [
    new OA\Property(property: 'id', type: 'string', format: 'uuid'),
    new OA\Property(property: 'admin', properties: [
        new OA\Property(property: 'id', type: 'string', format: 'uuid'),
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(property: 'email', type: 'string'),
    ], type: 'object'),
    new OA\Property(property: 'action', type: 'string', example: 'user.suspended'),
    new OA\Property(property: 'target_type', type: 'string', nullable: true, example: 'user'),
    new OA\Property(property: 'target_id', type: 'string', format: 'uuid', nullable: true),
    new OA\Property(property: 'reason', type: 'string', nullable: true),
    new OA\Property(property: 'time', type: 'string', format: 'date-time'),
])]
class AuditLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'admin' => ['id' => $this->admin->id, 'name' => $this->admin->name, 'email' => $this->admin->email],
            'action' => $this->action,
            'target_type' => $this->target_type,
            'target_id' => $this->target_id,
            'reason' => $this->reason,
            'time' => $this->created_at->toIso8601String(),
        ];
    }
}
