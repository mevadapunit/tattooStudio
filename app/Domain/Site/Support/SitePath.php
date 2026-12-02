<?php

declare(strict_types=1);

namespace App\Domain\Site\Support;

/** Addresses of site pages ("about-us/team"): format rules and the app's reserved first segments. */
final class SitePath
{
    /** First path segments that belong to the app; a content page can't take one as its address. */
    public const RESERVED = [
        '_next', 'api', 'admin', 'studio', 'account', 'site-preview', 'tinymce', 'wp-content', 'brand', 'conventions', 'app-setup-guide', 'uploads',
        'sign-in', 'login', 'register', 'forgot-password', 'join-as-artist', 'verify-email', 'logout',
        'account-blocked', 'consent', 'paid', 'referral', 'review', 'set-password', 'subscription', 'deposit', 'reschedule', 'cancel', 'confirm',
        'booking-success', 'submit-transaction', 'reschedule-appointment', 'cancel-appointment', 'confirm-appointment',
        'advertise-here', 'ai-artwork', 'artist-locator', 'artist-profile', 'artist-travelling', 'cancel-appointment-policy', 'contact-us', 'convention-form',
        'a', 'artist-details', 'convention', 'convention-thankyou', 'thankyou', 'merchandise', 'product', 'product-category',
        'user-login', 'my-account', 'user-profile', 'contactus', 'artists', 'cart', 'checkout', 'new-artist-signup', 'product-tag', 'author', 'wp-login.php', 'wp-admin',
        'favicon.ico', 'robots.txt', 'sitemap.xml',
        // This app's own roots.
        'spa', 'spa-api', 'storage', 'build', '__build', 'artist-signup',
    ];

    private const PATTERN = '#^[a-z0-9]+(?:-[a-z0-9]+)*(?:/[a-z0-9]+(?:-[a-z0-9]+)*){0,3}$#';

    public static function normalize(string $path): string
    {
        return trim(trim($path), '/');
    }

    /** Why an address can't be used, or null when it's fine. */
    public static function problem(string $path): ?string
    {
        if ($path === '') {
            return 'Enter an address.';
        }
        if (strlen($path) > 120) {
            return 'Keep the address under 120 characters.';
        }
        if (preg_match(self::PATTERN, $path) !== 1) {
            return 'Use lowercase letters, numbers and hyphens (and / between levels).';
        }
        $first = explode('/', $path)[0];

        return in_array($first, self::RESERVED, true) ? "\"/{$first}\" is used by the app. Choose another address." : null;
    }
}
