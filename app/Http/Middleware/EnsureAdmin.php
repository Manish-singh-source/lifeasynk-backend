<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;

/** Use as "admin" for any staff member, or "admin:super,finance" for some roles. */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $admin = $request->user();

        if (! $admin instanceof Admin || $admin->status !== 'active' || ($roles && ! in_array($admin->role, $roles, true))) {
            throw new ApiException('forbidden', __('auth_api.forbidden'), 403);
        }

        return $next($request);
    }
}
