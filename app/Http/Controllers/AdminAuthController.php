<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdminLoginRequest;
use App\Http\Resources\AdminResource;
use App\Services\AdminAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

class AdminAuthController extends Controller
{
    public function __construct(private AdminAuthService $auth) {}

    #[OA\Post(
        path: '/admin/auth/login',
        tags: ['Admin auth'],
        summary: 'Staff sign-in with password and authenticator code',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['email', 'password', 'code'],
            properties: [
                new OA\Property(property: 'email', type: 'string', example: 'admin@example.com'),
                new OA\Property(property: 'password', type: 'string'),
                new OA\Property(property: 'code', type: 'string', example: '123456'),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Signed in. token is null for the admin panel', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', ref: '#/components/schemas/Admin'),
                new OA\Property(property: 'token', type: 'string', nullable: true),
            ])),
            new OA\Response(response: 401, description: 'invalid_credentials', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 423, description: 'account_locked after 5 failed tries', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function login(AdminLoginRequest $request): JsonResponse
    {
        if (! $request->filled('code')) {
            $admin = \App\Models\Admin::where('email', $request->validated('email'))->first();
            if (! $admin || ! Hash::check($request->validated('password'), $admin->password)) {
                throw new \App\Exceptions\ApiException('wrong_login', __('auth_api.invalid_credentials'), 401);
            }
            $challengeId = Str::random(48);
            Cache::put('admin_challenge:'.$challengeId, $request->validated(), now()->addMinutes(10));
            return response()->json(['challengeId' => $challengeId]);
        }
        [$admin, $token] = $this->auth->login($request->validated(), $request);

        return response()->json(['data' => new AdminResource($admin), 'token' => $token]);
    }

    public function verify(Request $request): JsonResponse
    {
        $data = $request->validate(['challengeId'=>'required|string','code'=>'required|digits:6']);
        $login = Cache::pull('admin_challenge:'.$data['challengeId']);
        if (! $login) throw new \App\Exceptions\ApiException('expired', 'The sign-in challenge has expired.', 410);
        [$admin, $token] = $this->auth->login($login + ['code'=>$data['code']], $request);
        return response()->json(['data'=>new AdminResource($admin),'token'=>$token]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email'=>'required|email|max:254']);
        Password::broker('admins')->sendResetLink(['email'=>strtolower($request->input('email'))]);
        return response()->json(['message'=>'If the account exists, a reset link has been sent.']);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data=$request->validate(['email'=>'required|email','token'=>'required|string','password'=>'required|string|min:8|max:128|confirmed']);
        $status=Password::broker('admins')->reset($data,function($admin,$password){ $admin->forceFill(['password'=>$password,'remember_token'=>Str::random(60)])->save(); $admin->tokens()->delete(); });
        if($status!==Password::PasswordReset) throw new \App\Exceptions\ApiException('expired','The reset link is invalid or expired.',410);
        return response()->noContent();
    }

    #[OA\Post(
        path: '/admin/auth/logout',
        tags: ['Admin auth'],
        summary: 'Staff sign-out',
        security: [['bearer' => []]],
        responses: [new OA\Response(response: 204, description: 'Signed out')],
    )]
    public function logout(Request $request)
    {
        $this->auth->logout($request);

        return response()->noContent();
    }

    #[OA\Get(
        path: '/admin/auth/me',
        tags: ['Admin auth'],
        summary: 'The signed-in staff member',
        security: [['bearer' => []]],
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', ref: '#/components/schemas/Admin'),
            ])),
            new OA\Response(response: 403, description: 'Not a staff account', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function me(Request $request): AdminResource
    {
        return new AdminResource($request->user());
    }
}
