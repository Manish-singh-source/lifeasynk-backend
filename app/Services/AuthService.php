<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Customer sign-up and sign-in. A browser on the web panel gets a session cookie,
 * anything else (the mobile app) gets a token tied to its device.
 */
class AuthService
{
    public function __construct(private AuthCodeService $codes) {}

    /** @return array{0: User, 1: ?string} */
    public function register(array $data, Request $request): array
    {
        $user = DB::transaction(function () use ($data) {
            $user = User::create(collect($data)->only(['name', 'email', 'phone', 'password', 'timezone', 'language'])->all());

            $user->consents()->create([
                'purpose' => 'account',
                'notice_version' => config('lifesync.privacy_notice_version'),
                'given_at' => now(),
            ]);

            $trialPlan = \App\Models\Plan::find('personal') ?? \App\Models\Plan::find('free');
            if ($trialPlan) {
                $user->customerPlans()->create([
                    'plan_id' => $trialPlan->id,
                    'status' => 'trialing',
                    'started_at' => now(),
                    'trial_ends_at' => now()->addDays(14),
                    'price_paise' => 0,
                ]);
            }

            return $user;
        });

        $user->sendEmailVerificationNotification();

        return [$user, $this->startLogin($user, $data['device'] ?? null, $request)];
    }

    /** @return array{0: User, 1: ?string} */
    public function login(array $data, Request $request): array
    {
        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw new ApiException('invalid_credentials', __('auth_api.invalid_credentials'), 401);
        }

        if ($user->isSuspended()) {
            throw new ApiException('account_suspended', __('auth_api.account_suspended'), 403);
        }

        if (! $request->hasSession()) {
            $this->checkNewDevice($user, $data);
        }

        return [$user, $this->startLogin($user, $data['device'] ?? null, $request)];
    }

    public function logout(Request $request): void
    {
        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return;
        }

        $request->user()->currentAccessToken()->delete();
    }

    /** Signs out everywhere, used after a password reset. */
    public function revokeAll(User $user): void
    {
        $user->tokens()->delete();
        DB::table('sessions')->where('user_id', $user->id)->delete();
    }

    /** A phone the account has not used before must also give the emailed code. */
    private function checkNewDevice(User $user, array $data): void
    {
        $known = $user->devices()->where('device_id', $data['device']['id'] ?? null)->exists();

        if ($known || ! $user->devices()->exists()) {
            return;
        }

        if (empty($data['code'])) {
            $this->codes->send($user, AuthCodeService::NEW_DEVICE);

            throw new ApiException('device_code_required', __('auth_api.device_code_required'), 403, 'code');
        }

        if (! $this->codes->check($user, AuthCodeService::NEW_DEVICE, $data['code'])) {
            throw new ApiException('invalid_code', __('auth_api.invalid_code'), 422, 'code');
        }
    }

    /** Returns the token for the mobile app, or null when a session cookie is used. */
    private function startLogin(User $user, ?array $device, Request $request): ?string
    {
        if ($request->hasSession()) {
            Auth::guard('web')->login($user);
            $request->session()->regenerate();

            return null;
        }

        if (! $device) {
            throw new ApiException('device_required', __('auth_api.device_required'), 422, 'device');
        }

        $user->devices()->withTrashed()->updateOrCreate(
            ['device_id' => $device['id']],
            ['name' => $device['name'], 'platform' => $device['platform']],
        )->restore();

        // One live token for each device.
        $user->tokens()->where('name', $device['id'])->delete();

        return $user->createToken($device['id'])->plainTextToken;
    }
}
