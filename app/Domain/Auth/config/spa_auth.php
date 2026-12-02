<?php

declare(strict_types=1);

// Merged as config('spa_auth.*') by App\Providers\Spa\AuthServiceProvider.
return [
    // Roles that must turn on two-step login (tattoome-next REQUIRE_2FA_ROLES). Empty = nobody.
    // Defaults to ADMIN,SALES like the reference, except on local machines (shared test logins).
    'require_2fa_roles' => env('SPA_REQUIRE_2FA_ROLES', env('APP_ENV') === 'local' ? '' : 'ADMIN,SALES'),
    // Contact shown in security emails ("If this wasn't you…").
    'security_contact' => env('SPA_SECURITY_CONTACT', 'info@tattoome.net'),
];
