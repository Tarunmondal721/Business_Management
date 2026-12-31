<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\PermissionRegistrar;

/** Every signed-in request runs inside one active company. */
class EnsureTenant
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user->status || ! $user->company) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();

            return redirect()->route('admin.login')->with('error', 'Your account is inactive.');
        }

        app(PermissionRegistrar::class)->setPermissionsTeamId($user->company_id);

        abort_if(! $user->is_super_admin && ! $user->company->isSubscriptionActive() && ! $request->routeIs('admin.logout'),
            403, 'This company\'s subscription is not active. Please contact support.');

        return $next($request);
    }
}
