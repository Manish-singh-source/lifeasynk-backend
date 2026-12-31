<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;

class EnsureCustomer
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user instanceof User) {
            throw new ApiException('forbidden', __('auth_api.forbidden'), 403);
        }

        if ($user->isSuspended()) {
            throw new ApiException('account_suspended', __('auth_api.account_suspended'), 403);
        }

        return $next($request);
    }
}
