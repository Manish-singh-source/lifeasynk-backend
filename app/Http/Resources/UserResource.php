<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(schema: 'User', properties: [
    new OA\Property(property: 'id', type: 'string', format: 'uuid'),
    new OA\Property(property: 'name', type: 'string'),
    new OA\Property(property: 'email', type: 'string', format: 'email'),
    new OA\Property(property: 'email_verified', type: 'boolean'),
    new OA\Property(property: 'timezone', type: 'string', example: 'Asia/Kolkata'),
    new OA\Property(property: 'language', type: 'string', example: 'en'),
    new OA\Property(property: 'status', type: 'string', enum: ['active', 'suspended']),
])]
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified' => $this->hasVerifiedEmail(),
            'timezone' => $this->timezone,
            'language' => $this->language,
            'status' => $this->status,
        ];
    }
}
