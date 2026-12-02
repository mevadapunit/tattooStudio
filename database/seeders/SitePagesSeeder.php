<?php

namespace Database\Seeders;

use App\Models\Spa\Site\SitePage;
use Illuminate\Database\Seeder;

/**
 * Loads the public website into Admin › Site pages (port of tattoome-next apps/api/prisma/seed-site-pages.ts):
 *  - the pages imported from tattoome.net (database/seeders/site-pages/*.json) as CONTENT pages;
 *  - the app's public pages (contact, artist locator…) as APP pages (banner + SEO only).
 * Safe to re-run: admin edits are never overwritten. tattoome.net pages are imported once (when there are no
 * content pages yet); app pages are added when missing. Imported media paths (/wp-content/…) are served
 * from public/spa/site/wp-content.
 *
 *   php artisan db:seed --class=SitePagesSeeder
 */
class SitePagesSeeder extends Seeder
{
    /** WordPress pages the app replaces with working pages (sign-in, account, cart…) or builds from code. */
    private const SKIP = ['login', 'user-login', 'register', 'my-account', 'user-profile', 'contactus', 'cart', 'checkout', 'new-artist-signup', 'merchandise'];

    /** Pages whose address is fixed by a route in the app. */
    private const LOCKED = ['', 'conventions'];

    private const ENTITIES = ['&amp;' => '&', '&#8211;' => '–', '&#8212;' => '—', '&#8217;' => '’', '&#8216;' => '‘', '&#8220;' => '“', '&#8221;' => '”', '&#038;' => '&', '&quot;' => '"', '&#039;' => "'", '&nbsp;' => ' '];

    private const REMOVED_APP_PAGES = ['merchandise'];

    private function decode(string $s): string
    {
        return preg_replace_callback('/&[#a-z0-9]+;/i', fn ($m) => self::ENTITIES[$m[0]] ?? $m[0], $s);
    }

    /** /wp-content/… (the WordPress uploads) → /spa/site/wp-content/… in every string of the page. */
    public static function media(mixed $v): mixed
    {
        if (is_string($v)) {
            return preg_replace('#(?<![\w/.])/wp-content/#', '/spa/site/wp-content/', $v);
        }
        if (is_array($v)) {
            return array_map([self::class, 'media'], $v);
        }

        return $v;
    }

    private function appPages(): array
    {
        return [
            ['artist-profile', 'Find a tattoo artist', ['title' => 'Find Your Perfect Tattoo Artist', 'intro' => 'Browse portfolios, compare styles and request a quote from tattoo artists near you.'], 'Browse TattooMe tattoo artists by name, style and distance from your ZIP code, or search tattoo images by style, subject and placement. Compare portfolios and request a quote.'],
            ['artist-locator', 'Artist locator', ['title' => 'Find a Tattoo Artist Near You', 'intro' => 'Connect with America\'s finest tattoo artists. Search a ZIP code or use your location, then browse portfolios and book your next piece.'], 'Find tattoo artists near you on the map: search by ZIP code and distance, or use your location, then open an artist\'s portfolio.'],
            ['app-setup-guide', 'Instagram & Facebook setup guide', ['title' => 'Auto-Publish Your Artwork to Instagram &amp; Facebook'], 'A step-by-step setup tour: link your Instagram business account to a Facebook Page and create the Meta app that auto-publishes your artwork.'],
            ['cancel-appointment-policy', 'Cancellation Policy', ['title' => 'Cancellation Policy', 'intro' => 'Please review our cancellation policy before booking your appointment.'], 'Please review our cancellation policy before booking your appointment: deposits, rescheduling and cancellation, design and age policies.'],
            ['ai-artwork/upload', 'Tattoo Image Analyzer', ['title' => 'Tattoo Image Analyzer', 'intro' => 'Upload a tattoo image to identify its subject, placement, and body location.'], 'Upload a tattoo image to identify its subject, placement, and body location. Free AI tattoo analysis: style, color scheme, size and placement in seconds.'],
            ['contact-us', 'Contact Us', ['title' => 'Contact Us', 'intro' => '<p>Have questions or want to book an appointment? Reach out to us!</p>'], 'Have questions or want to book an appointment? Reach out to TattooMe: 623 W PCH, Long Beach, CA 90806 · info@tattoome.net · 951-415-5054.'],
            ['advertise-here', 'Advertise Here', ['title' => 'Advertise Your Brand Here<br>Get Noticed!', 'intro' => '<p>Reach thousands of tattoo lovers and grow your business.</p>'], 'Advertise your brand on TattooMe. Reach thousands of tattoo lovers and grow your business.'],
            ['convention-form', 'Submit Convention', [
                'title' => 'Promote Your Tattoo Event Here<br>For FREE!',
                'intro' => '<p>Our events are searchable by Year + Month + State.</p><p>If you need to make any changes after you submit an event,</p><p>Email us : <a href="mailto:info@tattoome.net" style="color: #28a745; text-decoration: underline;">info@tattoome.net</a></p>',
            ], 'Promote your tattoo event on TattooMe for free. Events are searchable by year, month and state.'],
            ['artist-travelling', 'Travelling artists · Conventions & guest spots', ['title' => 'Conventions / Guest Spots'], 'See where TattooMe artists are travelling next: tattoo conventions, expos and guest spots by month, year and state. Book your spot.'],
        ];
    }

    public function run(): void
    {
        $dir = __DIR__.'/site-pages';
        $removed = SitePage::where('kind', 'APP')->whereIn('path', self::REMOVED_APP_PAGES)->delete();
        if ($removed) {
            $this->command?->info("Removed $removed retired app page(s).");
        }
        $existing = SitePage::pluck('path')->flip();
        // Written SEO titles / descriptions (site-seo.json): used for new pages, and filled in where a page has none yet.
        $seoFile = __DIR__.'/site-seo.json';
        $seoMap = collect(is_file($seoFile) ? json_decode(file_get_contents($seoFile), true) : [])->keyBy('path');
        $added = 0;

        $imported = SitePage::where('kind', 'CONTENT')->exists();
        $files = $imported ? [] : glob("$dir/*.json");
        sort($files);
        foreach ($files as $file) {
            $base = basename($file, '.json');
            $path = $base === 'home' ? '' : str_replace('__', '/', $base);
            if (in_array($path, self::SKIP, true) || preg_match('#^(product|product-category)/#', $path) || $existing->has($path)) {
                continue;
            }
            $page = json_decode(file_get_contents($file), true);
            $name = trim(explode(' – ', $this->decode($page['docTitle'] ?? ''))[0] ?? '') ?: $this->decode($page['title'] ?? '');
            $isHome = $path === '';
            $written = $seoMap->get($path);
            SitePage::create([
                'kind' => 'CONTENT',
                'path' => $path,
                'title' => $isHome ? 'Home' : $name,
                'status' => 'PUBLISHED',
                'locked_path' => in_array($path, self::LOCKED, true),
                'hero' => self::media(isset($page['hero']) ? $page['hero'] : ['title' => $name]),
                'blocks' => self::media($page['blocks'] ?? []),
                'seo_title' => $written['seoTitle'] ?? null ?: ($isHome ? 'Find Your Inspiration – The Ultimate Tattoo Community | TattooMe' : ($path === 'conventions' ? 'Tattoo Conventions · TattooMe' : null)),
                'seo_description' => $written['seoDescription'] ?? null ?: ($isHome
                    ? 'TattooMe connects you to the best tattoo artists in America. Explore tattoo styles and subjects, find an artist near you, conventions and more.'
                    : ($path === 'conventions'
                        ? 'Explore current tattoo conventions in your town, see which artists are coming to your city, and submit your convention for free.'
                        : (! empty($page['meta']) ? $this->decode($page['meta']) : null))),
            ]);
            $added++;
        }

        foreach ($this->appPages() as [$path, $title, $hero, $desc]) {
            if ($existing->has($path)) {
                continue;
            }
            $written = $seoMap->get($path);
            SitePage::create(['kind' => 'APP', 'path' => $path, 'title' => $title, 'status' => 'PUBLISHED', 'locked_path' => true, 'hero' => $hero, 'seo_title' => $written['seoTitle'] ?? null, 'seo_description' => ($written['seoDescription'] ?? null) ?: $desc]);
            $added++;
        }

        $seo = 0;
        foreach ($seoMap as $s) {
            $r = SitePage::where('path', $s['path'])->whereNull('seo_title')->update(['seo_title' => $s['seoTitle']]);
            $d = SitePage::where('path', $s['path'])->whereNull('seo_description')->update(['seo_description' => $s['seoDescription']]);
            if ($r || $d) {
                $seo++;
            }
        }
        $this->command?->info("Site pages: $added added, {$existing->count()} already in the database, SEO filled on $seo.");
    }
}
