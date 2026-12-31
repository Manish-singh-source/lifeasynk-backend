<?php

namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\VerifyEmailRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuthCodeService;
use App\Services\AuthService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

class AuthController extends Controller
{
    public function __construct(private AuthService $auth) {}

    #[OA\Post(
        path: '/auth/register',
        tags: ['Auth'],
        summary: 'Create an account and send the email verification code',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['name', 'email', 'password', 'password_confirmation', 'accept_privacy'],
            properties: [
                new OA\Property(property: 'name', type: 'string', example: 'Asha Rao'),
                new OA\Property(property: 'email', type: 'string', example: 'asha@example.com'),
                new OA\Property(property: 'password', type: 'string', example: 'secret123'),
                new OA\Property(property: 'password_confirmation', type: 'string', example: 'secret123'),
                new OA\Property(property: 'accept_privacy', type: 'boolean', example: true),
                new OA\Property(property: 'timezone', type: 'string', example: 'Asia/Kolkata'),
                new OA\Property(property: 'device', ref: '#/components/schemas/Device', description: 'Required for the mobile app'),
            ],
        )),
        responses: [
            new OA\Response(response: 201, description: 'Account created. token is null for the web panel', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', ref: '#/components/schemas/User'),
                new OA\Property(property: 'token', type: 'string', nullable: true),
            ])),
            new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function register(RegisterRequest $request): JsonResponse
    {
        [$user, $token] = $this->auth->register($request->validated(), $request);

        return response()->json(['data' => new UserResource($user), 'token' => $token], 201);
    }

    #[OA\Post(
        path: '/auth/login',
        tags: ['Auth'],
        summary: 'Sign in and register the device',
        description: 'On a phone the account has not used before, the first call returns device_code_required and emails a code. Send the same call again with code.',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['email', 'password'],
            properties: [
                new OA\Property(property: 'email', type: 'string', example: 'asha@example.com'),
                new OA\Property(property: 'password', type: 'string', example: 'secret123'),
                new OA\Property(property: 'code', type: 'string', nullable: true, example: null),
                new OA\Property(property: 'device', ref: '#/components/schemas/Device', description: 'Required for the mobile app'),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Signed in. token is null for the web panel', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', ref: '#/components/schemas/User'),
                new OA\Property(property: 'token', type: 'string', nullable: true),
            ])),
            new OA\Response(response: 401, description: 'Wrong email or password', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'device_code_required or account_suspended', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 429, description: 'More than 5 tries in a minute', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function login(LoginRequest $request): JsonResponse
    {
        [$user, $token] = $this->auth->login($request->validated(), $request);

        return response()->json(['data' => new UserResource($user), 'token' => $token]);
    }

    #[OA\Post(
        path: '/auth/logout',
        tags: ['Auth'],
        summary: 'Sign out this device',
        security: [['bearer' => []]],
        responses: [
            new OA\Response(response: 204, description: 'Signed out'),
            new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function logout(Request $request)
    {
        $this->auth->logout($request);

        return response()->noContent();
    }

    #[OA\Get(
        path: '/auth/me',
        tags: ['Auth'],
        summary: 'The signed-in user',
        security: [['bearer' => []]],
        responses: [
            new OA\Response(response: 200, description: 'OK', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', ref: '#/components/schemas/User'),
            ])),
            new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    #[OA\Post(
        path: '/auth/email/verify',
        tags: ['Auth'],
        summary: 'Verify the email with the 6-digit code',
        security: [['bearer' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['code'], properties: [
            new OA\Property(property: 'code', type: 'string', example: '123456'),
        ])),
        responses: [
            new OA\Response(response: 200, description: 'Verified', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'data', ref: '#/components/schemas/User'),
            ])),
            new OA\Response(response: 422, description: 'invalid_code', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function verifyEmail(VerifyEmailRequest $request, AuthCodeService $codes): UserResource
    {
        $user = $request->user();

        if (! $user->hasVerifiedEmail()) {
            if (! $codes->check($user, AuthCodeService::VERIFY_EMAIL, $request->validated('code'))) {
                throw new ApiException('invalid_code', __('auth_api.invalid_code'), 422, 'code');
            }

            $user->markEmailAsVerified();
        }

        return new UserResource($user);
    }

    #[OA\Post(
        path: '/auth/email/resend',
        tags: ['Auth'],
        summary: 'Send a new verification code (at most one a minute)',
        security: [['bearer' => []]],
        responses: [new OA\Response(response: 200, description: 'Code sent if the email is not yet verified')],
    )]
    public function resendCode(Request $request): JsonResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return response()->json(['message' => __('auth_api.code_sent')]);
    }

    #[OA\Post(
        path: '/auth/forgot-password',
        tags: ['Auth'],
        summary: 'Send a password reset link',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['email'], properties: [
            new OA\Property(property: 'email', type: 'string', example: 'asha@example.com'),
        ])),
        responses: [new OA\Response(response: 200, description: 'Same answer whether or not the account exists')],
    )]
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        Password::sendResetLink(['email' => strtolower($request->validated('email'))]);

        return response()->json(['message' => __('auth_api.reset_link_sent')]);
    }

    #[OA\Post(
        path: '/auth/reset-password',
        tags: ['Auth'],
        summary: 'Set a new password with the token from the reset link. Signs out every device',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['token', 'email', 'password', 'password_confirmation'],
            properties: [
                new OA\Property(property: 'token', type: 'string'),
                new OA\Property(property: 'email', type: 'string', example: 'asha@example.com'),
                new OA\Property(property: 'password', type: 'string', example: 'newsecret123'),
                new OA\Property(property: 'password_confirmation', type: 'string', example: 'newsecret123'),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Password changed'),
            new OA\Response(response: 422, description: 'invalid_token or invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ],
    )]
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['email'] = strtolower($data['email']);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            $this->auth->revokeAll($user);
            event(new PasswordReset($user));
        });

        if ($status !== Password::PasswordReset) {
            throw new ApiException('invalid_token', __('auth_api.invalid_token'), 422, 'token');
        }

        return response()->json(['message' => __('auth_api.password_reset')]);
    }
}
