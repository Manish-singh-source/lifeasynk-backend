<?php

namespace App\Http\Middleware;

use App\Services\PlanService;
use Closure;
use Illuminate\Http\Request;

/** Use as "module:12" for routes of a module that a plan can leave out. */
class EnsureModule
{
    public function __construct(private PlanService $plans) {}

    public function handle(Request $request, Closure $next, string $module)
    {
        $this->plans->need($request->user(), (int) $module);

        return $next($request);
    }
}
