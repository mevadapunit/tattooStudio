<?php

namespace App\Spa;

use Illuminate\Support\Facades\Route;

/**
 * Sidebar, bottom bar and user menu for each SPA panel: exactly tattoome-next's nav-config.ts.
 *
 * Every item links by path (`to`). `icon` is a lucide icon name (resources/spa/lib/icons.js);
 * `mobile` pins the item to the phone bottom bar (max 4); `feature` is a plan-gated area (on
 * Limited Access the item keeps a lock and the page shows the upgrade prompt).
 * `route` (a Blade route name) is still understood for old entries, but nothing uses it now.
 */
class SpaNav
{
    public static function for(string $role, bool $studioAdmin): array
    {
        $key = $role === 'ARTIST' && $studioAdmin ? 'STUDIO_ADMIN' : $role;

        $root = ['ADMIN' => '/admin', 'SALES' => '/studio', 'ARTIST' => '/studio', 'CUSTOMER' => '/account'][$role] ?? '/';

        return [
            'sections' => self::resolve(self::SECTIONS[$key] ?? [], $root),
            'account' => self::resolve([['items' => self::ACCOUNT[$key] ?? []]], $root)[0]['items'] ?? [],
        ];
    }

    /**
     * Blade route name => SPA path under the panel root, collected from app/Spa/Nav/*.php.
     * A module that ports a page adds its file there, e.g. ['admin.getAppointment' => 'appointments'];
     * every panel's menu item for that route then opens /<panel>/appointments in the SPA.
     */
    public static function ported(): array
    {
        static $map = null;
        if ($map === null) {
            $map = [];
            foreach (glob(app_path('Spa/Nav/*.php')) as $file) {
                $map += (array) require $file;
            }
        }

        return $map;
    }

    private static function resolve(array $sections, string $root): array
    {
        $ported = self::ported();
        $out = [];
        foreach ($sections as $section) {
            $items = [];
            foreach ($section['items'] as $item) {
                if (isset($item['route'], $ported[$item['route']])) {
                    $item['to'] = rtrim($root.'/'.ltrim($ported[$item['route']], '/'), '/');
                    unset($item['route']);
                } elseif (isset($item['route'])) {
                    if (! Route::has($item['route'])) {
                        continue;
                    }
                    $item['href'] = route($item['route']);
                    unset($item['route']);
                }
                $items[] = $item;
            }
            if ($items) {
                $out[] = ['title' => $section['title'] ?? null, 'items' => $items];
            }
        }

        return $out;
    }

    /** Mirrors tattoome-next apps/web/src/components/shell/nav-config.ts (NAV). */
    private const SECTIONS = [
        'ADMIN' => [
            ['items' => [['label' => 'Dashboard', 'to' => '/admin', 'icon' => 'LayoutDashboard', 'mobile' => true]]],
            ['title' => 'People', 'items' => [
                ['label' => 'Artists', 'to' => '/admin/artists', 'icon' => 'Users', 'mobile' => true],
                ['label' => 'Artist report', 'to' => '/admin/artist-report', 'icon' => 'FileBarChart'],
                ['label' => 'Artist requests', 'to' => '/admin/artist-requests', 'icon' => 'UserPlus'],
                ['label' => 'Customers', 'to' => '/admin/customers', 'icon' => 'UserCircle'],
                ['label' => 'Walk-in customers', 'to' => '/admin/walk-in-customers', 'icon' => 'Footprints'],
                ['label' => 'Sales team', 'to' => '/admin/sales', 'icon' => 'UserCog'],
                ['label' => 'Referrals', 'to' => '/admin/referrals', 'icon' => 'Share2'],
            ]],
            ['title' => 'Bookings', 'items' => [
                ['label' => 'Appointments', 'to' => '/admin/appointments', 'icon' => 'CalendarDays', 'mobile' => true],
                ['label' => 'Calendar', 'to' => '/admin/calendar', 'icon' => 'CalendarRange'],
                ['label' => 'Quotes', 'to' => '/admin/quotes', 'icon' => 'MessageSquareQuote'],
                ['label' => 'Reviews', 'to' => '/admin/reviews', 'icon' => 'Star'],
            ]],
            ['title' => 'Money', 'items' => [
                ['label' => 'Payments', 'to' => '/admin/payments', 'icon' => 'Wallet'],
                ['label' => 'Expenses', 'to' => '/admin/expenses', 'icon' => 'Receipt'],
                ['label' => '1099 report', 'to' => '/admin/reports/1099', 'icon' => 'ScrollText'],
            ]],
            ['title' => 'Billing', 'items' => [
                ['label' => 'Subscriptions', 'to' => '/admin/subscriptions', 'icon' => 'CreditCard'],
                ['label' => 'Plans & features', 'to' => '/admin/plans', 'icon' => 'BookOpenCheck'],
                ['label' => 'Billing logs', 'to' => '/admin/billing-logs', 'icon' => 'ClipboardList'],
                ['label' => 'Subscription report', 'to' => '/admin/subscription-report', 'icon' => 'BarChart3'],
            ]],
            ['title' => 'Content', 'items' => [
                ['label' => 'Site pages', 'to' => '/admin/site-pages', 'icon' => 'Globe'],
                ['label' => 'Artworks', 'to' => '/admin/artworks', 'icon' => 'Images'],
                ['label' => 'AI artwork import', 'to' => '/admin/ai-imports', 'icon' => 'Sparkles'],
                ['label' => 'Banners', 'to' => '/admin/banners', 'icon' => 'GalleryHorizontal'],
                ['label' => 'Carousel', 'to' => '/admin/carousel', 'icon' => 'GalleryHorizontal'],
                ['label' => 'Tutorials', 'to' => '/admin/tutorials', 'icon' => 'GraduationCap'],
                ['label' => 'Conventions', 'to' => '/admin/conventions', 'icon' => 'Tent'],
            ]],
            ['title' => 'Inbound', 'items' => [
                ['label' => 'Advertise requests', 'to' => '/admin/advertise', 'icon' => 'Megaphone'],
                ['label' => 'Contact inbox', 'to' => '/admin/contact', 'icon' => 'Inbox'],
                ['label' => 'Catalog', 'to' => '/admin/catalog', 'icon' => 'Shapes'],
            ]],
            ['title' => 'System', 'items' => [
                ['label' => 'Activity log', 'to' => '/admin/activity', 'icon' => 'History'],
                ['label' => 'Email templates', 'to' => '/admin/emails', 'icon' => 'MailCheck'],
                ['label' => 'Queues & workers', 'to' => '/admin/queues', 'icon' => 'ServerCog'],
                ['label' => 'Privacy', 'to' => '/admin/privacy', 'icon' => 'ShieldCheck'],
                ['label' => 'Legal', 'to' => '/admin/legal', 'icon' => 'Scale'],
            ]],
        ],
        'ARTIST' => [
            ['items' => [['label' => 'Dashboard', 'to' => '/studio', 'icon' => 'LayoutDashboard', 'mobile' => true]]],
            ['title' => 'Bookings', 'items' => [
                ['label' => 'Appointments', 'to' => '/studio/appointments', 'icon' => 'CalendarDays', 'mobile' => true],
                ['label' => 'Calendar', 'to' => '/studio/calendar', 'icon' => 'CalendarRange'],
                ['label' => 'Quotes', 'to' => '/studio/quotes', 'icon' => 'MessageSquareQuote', 'mobile' => true],
                ['label' => 'Walk-ins', 'to' => '/studio/walk-ins', 'icon' => 'Footprints'],
                ['label' => 'Customers', 'to' => '/studio/customers', 'icon' => 'Users', 'feature' => 'customers'],
                ['label' => 'Reviews', 'to' => '/studio/reviews', 'icon' => 'Star'],
            ]],
            ['title' => 'Money', 'items' => [
                ['label' => 'Payments', 'to' => '/studio/payments', 'icon' => 'Wallet', 'feature' => 'payments'],
                ['label' => 'Expenses', 'to' => '/studio/expenses', 'icon' => 'Receipt', 'feature' => 'expenses'],
                ['label' => '1099 report', 'to' => '/studio/reports/1099', 'icon' => 'ScrollText'],
                ['label' => 'Subscription', 'to' => '/studio/subscription', 'icon' => 'BadgeDollarSign'],
            ]],
            ['title' => 'Showcase', 'items' => [
                ['label' => 'Artwork', 'to' => '/studio/artworks', 'icon' => 'Images'],
                ['label' => 'Banners', 'to' => '/studio/banners', 'icon' => 'GalleryHorizontal', 'feature' => 'banners'],
                ['label' => 'Carousel', 'to' => '/studio/carousel', 'icon' => 'GalleryHorizontal', 'feature' => 'carousel'],
                ['label' => 'Traveling', 'to' => '/studio/travel', 'icon' => 'Plane', 'feature' => 'travel'],
                ['label' => 'Meta/Social Media', 'to' => '/studio/social', 'icon' => 'Share2', 'feature' => 'social'],
            ]],
            ['title' => 'Profile', 'items' => [
                ['label' => 'Artist Profile', 'to' => '/studio/profile', 'icon' => 'Store'],
                ['label' => 'Referrals', 'to' => '/studio/referrals', 'icon' => 'UserPlus', 'feature' => 'referrals'],
                ['label' => 'Tutorials', 'to' => '/studio/tutorials', 'icon' => 'GraduationCap'],
                ['label' => 'Agreement', 'to' => '/studio/agreement', 'icon' => 'FileSignature'],
                ['label' => 'Privacy & data', 'to' => '/studio/privacy', 'icon' => 'ShieldCheck'],
            ]],
        ],
        'SALES' => [
            ['items' => [['label' => 'Dashboard', 'to' => '/studio', 'icon' => 'LayoutDashboard', 'mobile' => true]]],
            ['title' => 'My artists', 'items' => [
                ['label' => 'Artists', 'to' => '/studio/artists', 'icon' => 'Users', 'mobile' => true],
                ['label' => 'Subscriptions', 'to' => '/studio/subscriptions', 'icon' => 'CreditCard'],
                ['label' => 'Customers', 'to' => '/studio/customers', 'icon' => 'UserCircle'],
            ]],
            ['title' => 'Bookings', 'items' => [
                ['label' => 'Appointments', 'to' => '/studio/appointments', 'icon' => 'CalendarDays', 'mobile' => true],
                ['label' => 'Calendar', 'to' => '/studio/calendar', 'icon' => 'CalendarRange'],
                ['label' => 'Quotes', 'to' => '/studio/quotes', 'icon' => 'MessageSquareQuote'],
            ]],
            ['title' => 'Money', 'items' => [
                ['label' => 'Payments', 'to' => '/studio/payments', 'icon' => 'Wallet'],
                ['label' => 'Expenses', 'to' => '/studio/expenses', 'icon' => 'Receipt'],
                ['label' => '1099 report', 'to' => '/studio/reports/1099', 'icon' => 'ScrollText'],
            ]],
            ['title' => 'Showcase', 'items' => [
                ['label' => 'Artwork', 'to' => '/studio/artworks', 'icon' => 'Images'],
                ['label' => 'Banners', 'to' => '/studio/banners', 'icon' => 'GalleryHorizontal'],
                ['label' => 'Carousel', 'to' => '/studio/carousel', 'icon' => 'GalleryHorizontal'],
                ['label' => 'Traveling', 'to' => '/studio/travel', 'icon' => 'Plane'],
                ['label' => 'Tutorials', 'to' => '/studio/tutorials', 'icon' => 'GraduationCap'],
            ]],
        ],
        'STUDIO_ADMIN' => [
            ['items' => [
                ['label' => 'Dashboard', 'to' => '/studio', 'icon' => 'LayoutDashboard', 'mobile' => true],
                ['label' => 'Appointments', 'to' => '/studio/appointments', 'icon' => 'CalendarDays', 'mobile' => true],
                ['label' => 'Calendar', 'to' => '/studio/calendar', 'icon' => 'CalendarRange', 'mobile' => true],
                ['label' => 'Walk-ins', 'to' => '/studio/walk-ins', 'icon' => 'Footprints', 'mobile' => true],
            ]],
        ],
        'CUSTOMER' => [
            ['items' => [
                ['label' => 'Dashboard', 'to' => '/account', 'icon' => 'LayoutDashboard', 'mobile' => true],
                ['label' => 'Find an artist', 'to' => '/account/artists', 'icon' => 'Search'],
                ['label' => 'My quotes', 'to' => '/account/quotes', 'icon' => 'MessageSquareQuote', 'mobile' => true],
                ['label' => 'Appointments', 'to' => '/account/appointments', 'icon' => 'CalendarDays', 'mobile' => true],
                ['label' => 'Invoices', 'to' => '/account/invoices', 'icon' => 'FileText'],
            ]],
        ],
    ];

    /** User-menu links (ACCOUNT_LINKS in nav-config.ts). */
    private const ACCOUNT = [
        'STUDIO_ADMIN' => [['label' => 'Notifications', 'to' => '/studio/notifications', 'icon' => 'Bell']],
        'ADMIN' => [
            ['label' => 'Notifications', 'to' => '/admin/notifications', 'icon' => 'Bell'],
            ['label' => 'Settings', 'to' => '/admin/settings', 'icon' => 'Settings'],
        ],
        'ARTIST' => [
            ['label' => 'Artist Profile', 'to' => '/studio/profile', 'icon' => 'Store'],
            ['label' => 'Notifications', 'to' => '/studio/notifications', 'icon' => 'Bell'],
            ['label' => 'Settings', 'to' => '/studio/settings', 'icon' => 'Settings'],
            ['label' => 'Privacy & data', 'to' => '/studio/privacy', 'icon' => 'ShieldCheck'],
        ],
        'SALES' => [
            ['label' => 'Notifications', 'to' => '/studio/notifications', 'icon' => 'Bell'],
            ['label' => 'Settings', 'to' => '/studio/settings', 'icon' => 'Settings'],
            ['label' => 'Privacy & data', 'to' => '/studio/privacy', 'icon' => 'ShieldCheck'],
        ],
        'CUSTOMER' => [
            ['label' => 'Profile', 'to' => '/account/profile', 'icon' => 'UserCircle'],
            ['label' => 'Notifications', 'to' => '/account/notifications', 'icon' => 'Bell'],
            ['label' => 'Settings', 'to' => '/account/settings', 'icon' => 'Settings'],
            ['label' => 'Privacy & data', 'to' => '/account/privacy', 'icon' => 'ShieldCheck'],
        ],
    ];
}
