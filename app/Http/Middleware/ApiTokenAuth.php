<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\PermissionRegistrar;

class ApiTokenAuth
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken()
            ? ApiToken::where('token_hash', hash('sha256', $request->bearerToken()))->with('user.company')->first()
            : null;
        $user = $token?->user;

        if (! $user || ! $user->status || ! $user->company?->isSubscriptionActive()) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        Auth::setUser($user);
        app(PermissionRegistrar::class)->setPermissionsTeamId($user->company_id);
        $token->update(['last_used_at' => now()]);

        return $next($request);
    }
}
