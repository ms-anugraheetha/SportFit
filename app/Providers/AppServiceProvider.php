<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use App\Listeners\MergeGuestCart;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One instance per request, so the product cards share a single wishlist lookup.
        $this->app->scoped(\App\Services\WishlistService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Fallback for URLs generated outside a request (emails, queued jobs, console).
        URL::defaults(['locale' => config('sportfit.default_locale')]);

        // A guest's cart moves into their account cart when they log in or register.
        Event::listen(Login::class, MergeGuestCart::class);

        // Admin access rules. Owner can do everything.
        Gate::define('access-admin', fn (User $user) => $user->role !== null);
        Gate::define('manage-catalogue', fn (User $user) => $user->hasRole(Role::Owner, Role::ProductManager));
        Gate::define('manage-orders', fn (User $user) => $user->hasRole(Role::Owner, Role::OrderStaff));
        Gate::define('view-customers', fn (User $user) => $user->hasRole(Role::Owner, Role::OrderStaff));
        Gate::define('manage-settings', fn (User $user) => $user->hasRole(Role::Owner));
    }
}
