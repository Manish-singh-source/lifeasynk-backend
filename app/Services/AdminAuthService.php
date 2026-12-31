<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;

/** Staff sign-in: password, then a code from an authenticator app. */
class AdminAuthService
{
    public function __construct(private Google2FA $google2fa, private AuditLogService $audit) {}

    public function checkPassword(mixed $email, mixed $password): Admin
    {
        $wrong = new ApiException('wrong_login', 'The email or password is not correct.', 401);
        $admin = Admin::where('email', strtolower(trim(is_string($email) ? $email : '')))->first() ?? throw $wrong;
        $this->needUnlocked($admin);
        if (! is_string($password) || ! Hash::check($password, $admin->password)) {
            $this->countFailure($admin);
            throw $wrong;
        }

        return $admin;
    }

    /** @return ?string a token when there is no browser session */
    public function signIn(Admin $admin, mixed $code, Request $request): ?string
    {
        $this->needUnlocked($admin);
        $step = is_string($code) && preg_match('/^\d{6}$/', $code)
            ? $this->google2fa->verifyKeyNewer($admin->two_factor_secret, $code, $admin->two_factor_last_step ?? 0)
            : false;
        if ($step === false) {
            $this->countFailure($admin);
            throw new ApiException('wrong_code', 'The code is not correct.', 401, 'code');
        }
        if ($admin->status !== 'active') {
            throw new ApiException('account_disabled', __('auth_api.account_suspended'), 403);
        }

        // Remembering the time step stops the same code being used twice.
        $admin->forceFill(['two_factor_last_step' => $step, 'failed_attempts' => 0, 'locked_until' => null])->save();
        $this->audit->record($admin, 'Signed in', $admin->email);

        if ($request->hasSession()) {
            Auth::guard('admin_web')->login($admin);
            $request->session()->regenerate();
            $request->session()->put('admin_version', $admin->session_version);

            return null;
        }

        return $admin->createToken('admin', ['*'], now()->addHours(config('lifesync.admin_token_hours')))->plainTextToken;
    }

    public function logout(Request $request): void
    {
        $this->audit->record($request->user(), 'Signed out', $request->user()->email);

        if ($request->hasSession()) {
            Auth::guard('admin_web')->logout();
            $request->session()->forget('admin_version');
            $request->session()->regenerate();

            return;
        }

        $request->user()->currentAccessToken()->delete();
    }

    /** Ends every admin session. A lock from failed tries stays, so a reset gives no extra guesses at the code. */
    public function changePassword(Admin $admin, string $password): void
    {
        $admin->forceFill(['password' => $password, 'session_version' => $admin->session_version + 1, 'remember_token' => null])->save();
        $admin->tokens()->delete();
        $this->audit->record($admin, 'Password changed', $admin->email);
    }

    private function needUnlocked(Admin $admin): void
    {
        if ($admin->locked_until?->isFuture()) {
            throw $this->locked();
        }
    }

    private function locked(): ApiException
    {
        return new ApiException('locked', 'Too many failed tries. This account is locked for '.config('lifesync.admin_lock_minutes').' minutes.', 423);
    }

    private function countFailure(Admin $admin): void
    {
        $admin->increment('failed_attempts');

        if ($admin->failed_attempts >= config('lifesync.admin_max_tries')) {
            $admin->forceFill([
                'failed_attempts' => 0,
                'locked_until' => now()->addMinutes(config('lifesync.admin_lock_minutes')),
            ])->save();
            $this->audit->record($admin, 'Admin login locked', $admin->email, config('lifesync.admin_max_tries').' failed tries');
            throw $this->locked();
        }
    }
}
