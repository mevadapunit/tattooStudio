<?php

// Blade route name => SPA path under the panel root (see App\Spa\SpaNav::ported).
// admin.subscriptions is in both menus: /admin/subscriptions (admin) and /studio/subscriptions
// (sales: their artists' plans; artists are sent on to /studio/subscription).
return [
    'admin.subscriptions' => 'subscriptions',
    'admin.subscriptions.report' => 'subscription-report',
    'admin.artist-subscriptions.index' => 'subscriptions',
    'admin.subscription-plans.index' => 'plans',
    'admin.subscription-plans.features.index' => 'plans?tab=features',
    'admin.success-logs.index' => 'billing-logs',
    'admin.failure-logs.index' => 'billing-logs?tab=failures',
];
