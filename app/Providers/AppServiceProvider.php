<?php

namespace App\Providers;

use App\core\carousel\CarouselInterface;
use App\core\carousel\CarouselRepository;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(CarouselInterface::class, CarouselRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        date_default_timezone_set('America/Los_Angeles');
        Paginator::useBootstrap();

        // Any normal login (artist, admin, sales, customer) ends a Studio Admin session in this
        // browser. The Studio Admin login sets its flag right after its own login() call.
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function () {
            session()->forget(\App\Http\Controllers\artist\StudioAdminAuthController::SESSION_KEY);
        });
    }
}
