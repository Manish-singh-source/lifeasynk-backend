<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class AdminOverviewController extends Controller
{
    #[OA\Get(
        path: '/admin/overview',
        tags: ['Admin overview'],
        summary: 'User counts for the dashboard (all staff)',
        security: [['bearer' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Counts only', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', properties: [
                    new OA\Property(property: 'total_users', type: 'integer', example: 120),
                    new OA\Property(property: 'new_users_7_days', type: 'integer', example: 14),
                    new OA\Property(property: 'verified_users', type: 'integer', example: 96),
                    new OA\Property(property: 'suspended_users', type: 'integer', example: 2),
                ], type: 'object'),
            ])),
        ],
    )]
    public function index(): JsonResponse
    {
        return response()->json(['data' => [
            'total_users' => User::count(),
            'new_users_7_days' => User::where('created_at', '>=', now()->subDays(7))->count(),
            'verified_users' => User::whereNotNull('email_verified_at')->count(),
            'suspended_users' => User::where('status', 'suspended')->count(),
        ]]);
    }
}
