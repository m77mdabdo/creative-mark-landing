<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Cache-busted asset URLs: file changes → new ?v=, so long browser caching is safe.
        View::share('asset', fn (string $p) => asset($p).'?v='.(@filemtime(public_path($p)) ?: '1'));

        Gate::define('manage-leads', fn (User $user) => (bool) $user->is_admin);

        // Booking form: 10/min per visitor IP, 600/min for the whole site (both from .env) (protects the DB from floods).
        RateLimiter::for('leads', fn (Request $r) => [
            Limit::perMinute(config('landing.rate_limit_per_ip'))->by('ip:'.$r->ip())->response(fn () => response()->json(['ok' => false, 'error' => 'rate_limited'], 429)),
            // Server-protection valve: past it, visitors are asked to retry shortly (the page does that by itself).
            Limit::perMinute(config('landing.rate_limit_global'))->by('global-leads')
                ->response(fn () => response()->json(['ok' => false, 'error' => 'busy'], 429, ['Retry-After' => 5])),
        ]);

        RateLimiter::for('leads-token', fn (Request $r) => Limit::perMinute(config('landing.token_rate_limit_per_ip'))->by('tok:'.$r->ip()));

        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(5)->by(strtolower((string) $r->input('email')).'|'.$r->ip()));
    }
}
