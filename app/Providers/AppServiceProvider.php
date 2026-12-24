<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use App\Listeners\MergeGuestCart;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
            // Links always use APP_URL, never the address in the request: a faked Host header must not be able to
            // put another site's address in a password reset email.
            URL::forceRootUrl(config('app.url'));
            URL::forceScheme('https');
        }

        // Fallback for URLs generated outside a request (emails, queued jobs, console).
        URL::defaults(['locale' => config('sportfit.default_locale')]);

        // A guest's cart moves into their account cart when they log in or register.
        Event::listen(Login::class, MergeGuestCart::class);

        $this->defineShopperRateLimits();

        // Admin access rules. Owner can do everything.
        Gate::define('access-admin', fn (User $user) => $user->role !== null);
        Gate::define('manage-catalogue', fn (User $user) => $user->hasRole(Role::Owner, Role::ProductManager));
        Gate::define('manage-orders', fn (User $user) => $user->hasRole(Role::Owner, Role::OrderStaff));
        Gate::define('view-customers', fn (User $user) => $user->hasRole(Role::Owner, Role::OrderStaff));
        Gate::define('manage-settings', fn (User $user) => $user->hasRole(Role::Owner));
    }

    /**
     * Add-to-cart and checkout limits count per shopper (logged-in customer, else browser session), not per IP.
     * Kuwaiti mobile networks put many customers behind one shared IP, so a per-IP limit could block real
     * shoppers at peak. A much higher per-IP ceiling stays as a backstop against bots that drop cookies.
     */
    private function defineShopperRateLimits(): void
    {
        $shopper = fn (Request $request): string => $request->user()
            ? 'user:'.$request->user()->getAuthIdentifier()
            : 'session:'.($request->hasSession() ? $request->session()->getId() : $request->ip());

        foreach (['add-to-cart', 'checkout'] as $name) {
            RateLimiter::for($name, fn (Request $request) => [
                Limit::perMinute(config("sportfit.rate_limits.{$name}.per_shopper"))->by("{$name}:".$shopper($request)),
                Limit::perMinute(config("sportfit.rate_limits.{$name}.per_ip"))->by("{$name}:ip:".$request->ip()),
            ]);
        }
    }
}
