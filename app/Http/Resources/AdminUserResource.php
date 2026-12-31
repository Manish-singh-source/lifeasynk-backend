<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(schema: 'AdminUser', properties: [
    new OA\Property(property: 'id', type: 'string', format: 'uuid'),
    new OA\Property(property: 'name', type: 'string'),
    new OA\Property(property: 'email', type: 'string'),
    new OA\Property(property: 'email_verified', type: 'boolean'),
    new OA\Property(property: 'status', type: 'string', enum: ['active', 'suspended']),
    new OA\Property(property: 'devices_count', type: 'integer'),
    new OA\Property(property: 'registered_at', type: 'string', format: 'date-time'),
])]
class AdminUserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified' => $this->hasVerifiedEmail(),
            'status' => $this->status,
            'devices_count' => (int) $this->devices_count,
            'registered_at' => $this->created_at->toIso8601String(),
        ];
    }
}
