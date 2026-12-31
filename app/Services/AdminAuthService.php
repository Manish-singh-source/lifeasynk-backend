<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;

/** Staff sign-in: password plus a code from an authenticator app. */
class AdminAuthService
{
    public function __construct(private Google2FA $google2fa, private AuditLogService $audit) {}

    /** @return array{0: Admin, 1: ?string} */
    public function login(array $data, Request $request): array
    {
        $admin = Admin::where('email', $data['email'])->first();

        if (! $admin) {
            $this->fail();
        }

        if ($admin->locked_until?->isFuture()) {
            throw new ApiException('account_locked', __('auth_api.account_locked'), 423);
        }

        $step = Hash::check($data['password'], $admin->password)
            ? $this->google2fa->verifyKeyNewer($admin->two_factor_secret, $data['code'], $admin->two_factor_last_step ?? 0)
            : false;

        if ($step === false) {
            $this->countFailure($admin);
            $this->fail();
        }

        if ($admin->status !== 'active') {
            throw new ApiException('account_disabled', __('auth_api.account_suspended'), 403);
        }

        // Remembering the time step stops the same code being used twice.
        $admin->forceFill(['two_factor_last_step' => $step, 'failed_attempts' => 0, 'locked_until' => null])->save();
        $this->audit->record($admin, 'admin.login');

        if ($request->hasSession()) {
            Auth::guard('admin_web')->login($admin);
            $request->session()->regenerate();

            return [$admin, null];
        }

        $expires = now()->addHours(config('lifesync.admin_token_hours'));

        return [$admin, $admin->createToken('admin', ['*'], $expires)->plainTextToken];
    }

    public function logout(Request $request): void
    {
        if ($request->hasSession()) {
            Auth::guard('admin_web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return;
        }

        $request->user()->currentAccessToken()->delete();
    }

    private function countFailure(Admin $admin): void
    {
        $admin->increment('failed_attempts');

        if ($admin->failed_attempts >= config('lifesync.admin_max_tries')) {
            $admin->forceFill([
                'failed_attempts' => 0,
                'locked_until' => now()->addMinutes(config('lifesync.admin_lock_minutes')),
            ])->save();
        }
    }

    private function fail(): never
    {
        throw new ApiException('invalid_credentials', __('auth_api.invalid_credentials'), 401);
    }
}
