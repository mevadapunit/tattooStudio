<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/admin';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/spa.php'));

            // Stripe webhook and cron URLs.
            Route::middleware('web')
                ->group(base_path('routes/system.php'));

            // Old Blade URLs: same names, redirect to the Vue pages.
            Route::middleware('web')
                ->group(base_path('routes/legacy.php'));

            // Everything else is a page of the Vue app (resources/spa).
            Route::middleware('web')->group(function () {
                Route::get('/app/{any?}', fn (?string $any = null) => redirect('/' . $any . (request()->getQueryString() ? '?' . request()->getQueryString() : ''), 301))
                    ->where('any', '.*');
                Route::fallback(fn () => view('spa'))->name('spa');
            });
        });
    }
}
