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
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Super administrators implicitly hold every permission.
        Gate::before(fn (User $user) => $user->isSuperAdmin() ? true : null);

        ResetPassword::createUrlUsing(
            fn ($user, string $token) => route('password.reset', ['token' => $token, 'email' => $user->email])
        );
    }
}
