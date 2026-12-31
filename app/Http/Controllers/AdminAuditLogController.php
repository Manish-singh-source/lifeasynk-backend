<?php

namespace App\Http\Controllers;

use App\Http\Resources\AuditLogResource;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class AdminAuditLogController extends Controller
{
    #[OA\Get(
        path: '/admin/audit-logs',
        tags: ['Admin audit log'],
        summary: 'Staff actions, newest first (super only)',
        security: [['bearer' => []]],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', default: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', default: 25, maximum: 100)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'A page of actions, with links and meta', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/AuditLog')),
            ])),
            new OA\Response(response: 403, description: 'Super admin only', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function index(Request $request)
    {
        $data = $request->validate(['per_page' => ['nullable', 'integer', 'min:1', 'max:100']]);

        return AuditLogResource::collection(
            AuditLog::with('admin')->latest()->latest('id')->paginate((int) ($data['per_page'] ?? 25))->withQueryString()
        );
    }
}
