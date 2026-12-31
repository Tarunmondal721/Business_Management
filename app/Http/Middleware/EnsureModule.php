<?php

namespace App\Http\Middleware;

use App\Support\Modules;
use Closure;
use Illuminate\Http\Request;

class EnsureModule
{
    public function handle(Request $request, Closure $next, string $module)
    {
        abort_unless(Modules::enabled($module), 404);

        return $next($request);
    }
}
