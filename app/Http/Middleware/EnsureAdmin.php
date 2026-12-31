<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Use as "admin" for any staff member, or "admin:super,finance" for some roles. */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $admin = $request->user();

        // A customer signed in to the same browser is not signed in to the admin panel.
        if (! $admin instanceof Admin && ! $request->bearerToken()) {
            throw new ApiException('signed_out', 'Sign in to continue.', 401);
        }

        if (! $admin instanceof Admin || $admin->status !== 'active' || ($roles && ! in_array($admin->role, $roles, true))) {
            throw new ApiException('forbidden', __('auth_api.forbidden'), 403);
        }

        // A password change ends every session that was open before it.
        if (Auth::guard('admin_web')->id() === $admin->id && $request->hasSession()
            && $request->session()->get('admin_version') !== $admin->session_version) {
            Auth::guard('admin_web')->logout();
            throw new ApiException('signed_out', 'Sign in to continue.', 401);
        }

        return $next($request);
    }
}
