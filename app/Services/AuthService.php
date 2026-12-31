<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Customer sign-up and sign-in. A browser on the web panel gets a session cookie,
 * anything else (the mobile app) gets a token tied to its device.
 */
class AuthService
{
    private const TRIAL_DAYS = 14;

    public function __construct(private AuthCodeService $codes, private AccountService $accounts) {}

    /** The account, the recorded consent and the 14-day Personal trial. */
    public function create(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create(collect($data)->only(['name', 'email', 'phone', 'password', 'timezone', 'language'])->all());
            $user->consents()->create([
                'purpose' => 'account',
                'notice_version' => config('lifesync.privacy_notice_version'),
                'given_at' => now(),
            ]);
            $user->customerPlan()->create([
                'plan_id' => 'personal', 'status' => 'trialing', 'price_paise' => 0,
                'started_at' => now(), 'trial_ends_at' => now()->addDays(self::TRIAL_DAYS),
            ]);

            return $user;
        });
    }

    /** @return array{0: User, 1: ?string} */
    public function register(array $data, Request $request): array
    {
        $user = $this->create($data);
        $user->sendEmailVerificationNotification();

        return [$user, $this->startLogin($user, $data['device'] ?? null, $request)];
    }

    public function webLogin(mixed $email, mixed $password, Request $request): User
    {
        $wrong = new ApiException('wrong_login', 'The email or password is not correct.', 401);
        $user = User::where('email', strtolower(trim(is_string($email) ? $email : '')))->where('status', '!=', 'deleted')->first() ?? throw $wrong;
        $this->accounts->tryPassword($user, $password, $wrong);
        if ($user->isSuspended()) {
            throw new ApiException('suspended', 'This account is suspended. Contact LifeSync support.', 403);
        }
        $this->accounts->startSession($user, $request);
        $user->forceFill(['last_active_at' => now()])->save();

        return $user;
    }

    /** @return array{0: User, 1: ?string} */
    public function login(array $data, Request $request): array
    {
        $wrong = new ApiException('invalid_credentials', __('auth_api.invalid_credentials'), 401);
        $user = User::where('email', $data['email'])->where('status', '!=', 'deleted')->first() ?? throw $wrong;
        $this->accounts->tryPassword($user, $data['password'], $wrong);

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
            $this->accounts->endCurrentSession($request);

            return;
        }

        $request->user()->currentAccessToken()->delete();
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
            $this->accounts->startSession($user, $request);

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
