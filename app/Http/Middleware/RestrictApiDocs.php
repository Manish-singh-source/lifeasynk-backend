<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RestrictApiDocs
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(config('lifesync.api_docs'), 404);

        return $next($request);
    }
}
