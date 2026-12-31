<?php

namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Http\Requests\AdminUserListRequest;
use App\Http\Requests\AdminUserStatusRequest;
use App\Http\Resources\AdminUserResource;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use OpenApi\Attributes as OA;

class AdminUserController extends Controller
{
    public function __construct(private AuditLogService $audit) {}

    #[OA\Get(
        path: '/admin/users',
        tags: ['Admin users'],
        summary: 'Registered users, newest first (super and support)',
        security: [['bearer' => []]],
        parameters: [
            new OA\Parameter(name: 'search', in: 'query', description: 'Part of a name or email', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['active', 'suspended'])),
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', default: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', default: 25, maximum: 100)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'A page of users, with links and meta', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/AdminUser')),
            ])),
            new OA\Response(response: 403, description: 'Role not allowed', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function index(AdminUserListRequest $request)
    {
        $users = User::query()
            ->withCount('devices')
            ->when($request->validated('search'), function ($query, $search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($q) => $q->where('email', 'like', $like)->orWhere('name', 'like', $like));
            })
            ->when($request->validated('status'), fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->latest('id')
            ->paginate((int) ($request->validated('per_page') ?? 25))
            ->withQueryString();

        return AdminUserResource::collection($users);
    }

    #[OA\Get(
        path: '/admin/users/{id}',
        tags: ['Admin users'],
        summary: 'One user (super and support)',
        security: [['bearer' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid'))],
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', ref: '#/components/schemas/AdminUser'),
            ])),
            new OA\Response(response: 404, description: 'No such user', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function show(User $user): AdminUserResource
    {
        return new AdminUserResource($user->loadCount('devices'));
    }

    #[OA\Put(
        path: '/admin/users/{id}/status',
        tags: ['Admin users'],
        summary: 'Suspend or restore an account (super and support)',
        security: [['bearer' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['status', 'reason'], properties: [
            new OA\Property(property: 'status', type: 'string', enum: ['active', 'suspended']),
            new OA\Property(property: 'reason', type: 'string', example: 'Reported misuse'),
        ])),
        responses: [
            new OA\Response(response: 200, description: 'Updated', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', ref: '#/components/schemas/AdminUser'),
            ])),
            new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function updateStatus(AdminUserStatusRequest $request, User $user): AdminUserResource
    {
        $status = $request->validated('status');

        if ($user->status !== $status) {
            DB::transaction(function () use ($request, $user, $status) {
                $user->forceFill(['status' => $status, 'version' => $user->version + 1])->save();

                $this->audit->record(
                    $request->user(),
                    $status === 'suspended' ? 'user.suspended' : 'user.restored',
                    $user,
                    $request->validated('reason'),
                );
            });
        }

        return new AdminUserResource($user->loadCount('devices'));
    }

    #[OA\Post(
        path: '/admin/users/{id}/reset-link',
        tags: ['Admin users'],
        summary: 'Email the user a password reset link (super and support)',
        security: [['bearer' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid'))],
        responses: [
            new OA\Response(response: 200, description: 'Sent'),
            new OA\Response(response: 429, description: 'A link was sent less than a minute ago', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function sendResetLink(Request $request, User $user): JsonResponse
    {
        if (Password::sendResetLink(['email' => $user->email]) !== Password::ResetLinkSent) {
            throw new ApiException('too_many_requests', __('auth_api.too_many_requests'), 429);
        }

        $this->audit->record($request->user(), 'user.reset_link_sent', $user);

        return response()->json(['message' => __('auth_api.admin_reset_sent')]);
    }
}
