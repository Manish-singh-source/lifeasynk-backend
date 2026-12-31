<?php

namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Helpers\Api;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\VerifyEmailRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AccountService;
use App\Services\AuthCodeService;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Customer sign-up and sign-in. The web panel uses a session cookie and the flat shapes of its
 * contract. The mobile app sends its device and gets a bearer token.
 */
class AuthController extends Controller
{
    public function __construct(private AuthService $auth, private AccountService $accounts) {}

    public function register(Request $request): JsonResponse
    {
        if ($request->has('device') || $request->has('accept_privacy')) {
            [$user, $token] = $this->auth->register(app(RegisterRequest::class)->validated(), $request);

            return response()->json(['data' => new UserResource($user), 'token' => $token], 201);
        }

        $name = is_string($request->input('name')) ? trim($request->input('name')) : '';
        if ($name === '' || mb_strlen($name) > 80) {
            throw Api::invalid($name === '' ? 'Full name is required.' : 'Full name can have 80 characters at most.', 'name');
        }
        $email = $this->accounts->newEmail($request->input('email'));
        $phone = $this->accounts->phone($request->input('phone'));
        $password = $this->accounts->password($request->input('password'));
        if ($request->input('consent') !== true) {
            throw Api::invalid('Agree to the privacy notice to create an account.', 'consent');
        }

        $user = $this->auth->create(compact('name', 'email', 'phone', 'password'));
        $this->accounts->sendVerification($user);

        // It does not sign the customer in.
        return response()->json(['email' => $user->email, 'trialEndsAt' => Api::iso($user->customerPlan->trial_ends_at)], 201);
    }

    public function login(Request $request): JsonResponse
    {
        if ($request->hasSession() && ! $request->has('device')) {
            $user = $this->auth->webLogin($request->input('email'), $request->input('password'), $request);

            return response()->json($this->accounts->toArray($user));
        }

        [$user, $token] = $this->auth->login(app(LoginRequest::class)->validated(), $request);

        return response()->json(['data' => new UserResource($user), 'token' => $token]);
    }

    public function logout(Request $request)
    {
        $this->auth->logout($request);

        return response()->noContent();
    }

    /** For the mobile app. The web panel uses GET /account. */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /** The mobile app verifies the email with the 6-digit code. */
    public function verifyCode(VerifyEmailRequest $request, AuthCodeService $codes): UserResource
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

    public function resendCode(Request $request): JsonResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return response()->json(['message' => __('auth_api.code_sent')]);
    }

    /** The token from the emailed link: verifies an email, or confirms a new one. */
    public function verifyEmail(Request $request)
    {
        $this->accounts->verifyEmail($request->input('token'));

        return response()->noContent();
    }

    /** The link itself. It sends the browser on to the web panel. */
    public function openVerifyLink(Request $request)
    {
        try {
            $this->accounts->verifyEmail($request->query('token'));
        } catch (ApiException $e) {
            return response($e->getMessage(), $e->status)->header('Content-Type', 'text/plain; charset=utf-8');
        }

        return redirect()->away(config('lifesync.web_url').'/app');
    }

    /** The same answer for every email, so nobody can find out who has an account. */
    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => ['required', 'string', 'max:254']]);
        $user = User::where('email', strtolower(trim($request->input('email'))))->where('status', '!=', 'deleted')->first();
        if ($user) {
            $this->accounts->sendReset($user);
        }

        return response()->noContent();
    }

    public function resetPassword(Request $request)
    {
        $this->accounts->resetPassword($request->input('token'), $request->input('password'));
        if ($request->hasSession()) {
            $this->accounts->endCurrentSession($request);
        }

        return response()->noContent();
    }
}
