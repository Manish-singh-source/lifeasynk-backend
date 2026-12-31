<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Models\User;
use App\Models\WebSession;
use App\Services\AccountService;
use App\Services\BillingService;
use App\Services\PlanService;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class EnsureCustomer
{
    /** How often a device's last use is saved. */
    private const ACTIVE_MINUTES = 5;

    public function __construct(private AccountService $accounts, private PlanService $plans, private BillingService $billing) {}

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user instanceof User) {
            throw new ApiException('forbidden', __('auth_api.forbidden'), 403);
        }

        // A browser session works only while its own row exists, so it can be ended from another device.
        $byToken = $user->currentAccessToken() instanceof PersonalAccessToken;
        $device = null;
        if (! $byToken) {
            $device = WebSession::query()->where('user_id', $user->id)->find($request->session()->get(AccountService::SESSION_KEY));
            if (! $device || $user->status !== 'active') {
                $this->accounts->endCurrentSession($request);
                throw new ApiException('signed_out', 'Sign in to continue.', 401);
            }
        }

        if ($user->status === 'deleted') {
            throw new ApiException('signed_out', 'Sign in to continue.', 401);
        }
        if ($user->isSuspended()) {
            throw new ApiException('account_suspended', __('auth_api.account_suspended'), 403);
        }

        if (! $user->last_active_at || $user->last_active_at->lt(now()->subMinutes(self::ACTIVE_MINUTES))) {
            $user->forceFill(['last_active_at' => now()])->saveQuietly();
            $device?->update(['last_active_at' => now()]);
        }

        $this->billing->settle($this->plans->of($user));

        return $next($request);
    }
}
