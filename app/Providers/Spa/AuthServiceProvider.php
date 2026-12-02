<?php

declare(strict_types=1);

namespace App\Providers\Spa;

use App\Domain\Auth\Middleware\TrackUserSession;
use App\Domain\Auth\Services\MailSettingsService;
use App\Models\Spa\Auth\MailSetting;
use App\Models\Spa\Auth\UserSession;
use App\Policies\AccountSecurityPolicy;
use App\Policies\MailSettingPolicy;
use App\Policies\UserSessionPolicy;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Sign-in security wiring: config('spa_auth.*'), policies, the session tracker on the `web` group
 * and the admin's SMTP settings (Admin › Settings › Email).
 */
final class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(app_path('Domain/Auth/config/spa_auth.php'), 'spa_auth');
    }

    public function boot(Router $router): void
    {
        Gate::policy(UserSession::class, UserSessionPolicy::class);
        Gate::policy(MailSetting::class, MailSettingPolicy::class);
        Gate::define('auth.change-password', [AccountSecurityPolicy::class, 'changePassword']);
        Gate::define('auth.manage-two-factor', [AccountSecurityPolicy::class, 'manageTwoFactor']);

        $router->pushMiddlewareToGroup('web', TrackUserSession::class);

        $this->applyMailSettings();
    }

    private function applyMailSettings(): void
    {
        try {
            $this->app->make(MailSettingsService::class)->apply();
        } catch (\Throwable) {
            // No database yet (fresh install, artisan commands before migrating): keep the .env mailer.
        }
    }
}
