<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One computation per request, shared by the header badge and the dashboard.
        $this->app->scoped(\App\Services\Alerts::class);
    }

    public function boot(): void
    {
        // Owners hold every permission inside their own company; the platform is for super admins only.
        Gate::before(fn (User $user, string $ability) => str_starts_with($ability, 'platform')
            ? (bool) $user->is_super_admin
            : ($user->isOwner() ? true : null));

        ResetPassword::createUrlUsing(fn (User $user, string $token) => route('admin.reset-password', [
            'token' => $token, 'email' => $user->email,
        ]));

        Paginator::useBootstrapFive();
    }
}
