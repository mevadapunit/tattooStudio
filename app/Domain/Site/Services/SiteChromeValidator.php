<?php

declare(strict_types=1);

namespace App\Domain\Site\Services;

/**
 * Header & footer settings (SystemSetting "site.chrome"): port of tattoome-next packages/shared
 * schemas/site-chrome.ts. parse() fills defaults and returns [value, errors] (errors keyed by dotted path).
 */
final class SiteChromeValidator
{
    public const KEY = 'site.chrome';

    public const FOOTER_PART_PATH = 'site-footer';

    public const CONTACT_ICONS = ['map', 'phone', 'mail', 'clock', 'globe', 'user', 'none'];

    public const SOCIAL_PLATFORMS = ['facebook', 'instagram', 'youtube', 'tiktok', 'whatsapp', 'website', 'profile', 'email'];

    /** @var array<string, string> */
    private array $errors = [];

    /**
     * Fills the defaults and validates. Returns [settings, errors] (errors keyed by dotted path, empty when valid).
     *
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    public function parse(mixed $raw): array
    {
        $this->errors = [];
        $value = $this->chrome(is_array($raw) ? $raw : []);

        return [$value, $this->errors];
    }

    private function err(string $path, string $msg): void
    {
        $this->errors[$path] ??= $msg;
    }

    private function color(array $o, string $k, string $path, string $def = ''): string
    {
        $v = $o[$k] ?? $def;
        if (! is_string($v)) {
            $this->err("$path.$k", 'Use a colour like #1a1a1a or rgb(0, 0, 0)');

            return $def;
        }
        $v = trim($v);
        if ($v === '' || $v === 'transparent' || preg_match('/^#[0-9a-f]{3,8}$/i', $v) || preg_match('/^rgba?\(\s*[\d.]+%?\s*,\s*[\d.]+%?\s*,\s*[\d.]+%?\s*(,\s*[\d.]+%?\s*)?\)$/i', $v)) {
            if (strlen($v) <= 60) {
                return $v;
            }
        }
        $this->err("$path.$k", 'Use a colour like #1a1a1a or rgb(0, 0, 0)');

        return $def;
    }

    private function href(array $o, string $k, string $path, string $def = ''): string
    {
        $v = $o[$k] ?? $def;
        $v = is_string($v) ? trim($v) : $def;
        if (strlen($v) > 500 || ($v !== '' && ! preg_match('#^(/(?!/)|\#|https?://|mailto:|tel:)#i', $v))) {
            $this->err("$path.$k", 'Start the link with /, https://, mailto: or tel:');

            return $def;
        }

        return $v;
    }

    private function str(array $o, string $k, string $path, string $def, int $max, bool $required = false, string $requiredMsg = 'Enter a label'): string
    {
        $v = $o[$k] ?? $def;
        $v = is_string($v) || is_numeric($v) ? trim((string) $v) : $def;
        if ($required && $v === '') {
            $this->err("$path.$k", $requiredMsg);
        }
        if (mb_strlen($v) > $max) {
            $this->err("$path.$k", "Keep it under $max characters");
            $v = mb_substr($v, 0, $max);
        }

        return $v;
    }

    private function bool(array $o, string $k, bool $def): bool
    {
        return isset($o[$k]) && is_bool($o[$k]) ? $o[$k] : $def;
    }

    private function int(array $o, string $k, string $path, int $def, int $min, int $max): int
    {
        $v = $o[$k] ?? $def;
        if (! is_numeric($v) || (int) $v != $v || $v < $min || $v > $max) {
            $this->err("$path.$k", "Enter a number from $min to $max");

            return $def;
        }

        return (int) $v;
    }

    private function enum(array $o, string $k, string $path, array $allowed, string $def): string
    {
        $v = $o[$k] ?? $def;
        if (! in_array($v, $allowed, true)) {
            $this->err("$path.$k", 'Choose one of the options');

            return $def;
        }

        return $v;
    }

    private function image(array $o, string $k, string $path): string
    {
        $v = $this->str($o, $k, $path, '', 1000);
        if ($v !== '' && ! preg_match('#^(/(?!/)|https://)#i', $v)) {
            $this->err("$path.$k", 'Pick an image from the media library');

            return '';
        }

        return $v;
    }

    private function link(array $o, string $path): array
    {
        return [
            'id' => $this->str($o, 'id', $path, '', 40, true) ?: substr(md5(json_encode($o)), 0, 8),
            'label' => $this->str($o, 'label', $path, '', 60, true),
            'href' => $this->href($o, 'href', $path),
            'newTab' => $this->bool($o, 'newTab', false),
        ];
    }

    private function list(mixed $v, string $path, int $max): array
    {
        if (! is_array($v)) {
            return [];
        }
        $v = array_values($v);
        if (count($v) > $max) {
            $this->err($path, "At most $max items");
            $v = array_slice($v, 0, $max);
        }

        return array_values(array_filter($v, 'is_array'));
    }

    private function chrome(array $c): array
    {
        $h = is_array($c['header'] ?? null) ? $c['header'] : [];
        $b = is_array($h['button'] ?? null) ? $h['button'] : [];
        $tb = is_array($c['topBar'] ?? null) ? $c['topBar'] : [];
        $t = is_array($c['theme'] ?? null) ? $c['theme'] : [];
        $f = is_array($c['footer'] ?? null) ? $c['footer'] : [];
        $menu = [];
        foreach ($this->list($h['menu'] ?? [], 'header.menu', 30) as $i => $m) {
            $item = $this->link($m, "header.menu.$i");
            $item['children'] = [];
            foreach ($this->list($m['children'] ?? [], "header.menu.$i.children", 30) as $j => $x) {
                $item['children'][] = $this->link($x, "header.menu.$i.children.$j");
            }
            $menu[] = $item;
        }
        $items = [];
        foreach ($this->list($tb['items'] ?? [], 'topBar.items', 8) as $i => $x) {
            $items[] = [
                'id' => $this->str($x, 'id', "topBar.items.$i", '', 40, true),
                'icon' => $this->enum($x, 'icon', "topBar.items.$i", self::CONTACT_ICONS, 'none'),
                'text' => $this->str($x, 'text', "topBar.items.$i", '', 120, true, 'Enter the text'),
                'href' => $this->href($x, 'href', "topBar.items.$i"),
            ];
        }
        $social = [];
        foreach ($this->list($c['social'] ?? [], 'social', 12) as $i => $x) {
            $href = $this->href($x, 'href', "social.$i");
            if ($href === '') {
                $this->err("social.$i.href", 'Enter the link');
            }
            $social[] = ['id' => $this->str($x, 'id', "social.$i", '', 40, true), 'platform' => $this->enum($x, 'platform', "social.$i", self::SOCIAL_PLATFORMS, 'website'), 'href' => $href];
        }
        $customLinks = [];
        foreach ($this->list($f['customLinks'] ?? [], 'footer.customLinks', 30) as $i => $x) {
            $customLinks[] = $this->link($x, "footer.customLinks.$i");
        }

        return [
            'header' => [
                'logoType' => $this->enum($h, 'logoType', 'header', ['text', 'image'], 'text'),
                'logoText' => $this->str($h, 'logoText', 'header', '', 80),
                'logoImage' => $this->image($h, 'logoImage', 'header'),
                'footerLogoImage' => $this->image($h, 'footerLogoImage', 'header'),
                'logoHeight' => $this->int($h, 'logoHeight', 'header', 40, 16, 160),
                'logoFont' => $this->str($h, 'logoFont', 'header', '', 60),
                'logoSize' => $this->int($h, 'logoSize', 'header', 24, 12, 64),
                'logoColor' => $this->color($h, 'logoColor', 'header'),
                'layout' => $this->enum($h, 'layout', 'header', ['spread', 'right', 'center'], 'spread'),
                'background' => $this->enum($h, 'background', 'header', ['transparent', 'solid'], 'transparent'),
                'bgColor' => $this->color($h, 'bgColor', 'header'),
                'sticky' => $this->bool($h, 'sticky', false),
                'color' => $this->color($h, 'color', 'header'),
                'hoverColor' => $this->color($h, 'hoverColor', 'header'),
                'fontFamily' => $this->str($h, 'fontFamily', 'header', '', 60),
                'fontSize' => $this->int($h, 'fontSize', 'header', 16, 11, 24),
                'fontWeight' => $this->enum($h, 'fontWeight', 'header', ['300', '400', '500', '600', '700', '800'], '400'),
                'uppercase' => $this->bool($h, 'uppercase', false),
                'underline' => $this->bool($h, 'underline', true),
                'dropBg' => $this->color($h, 'dropBg', 'header'),
                'dropColor' => $this->color($h, 'dropColor', 'header'),
                'dropHoverBg' => $this->color($h, 'dropHoverBg', 'header'),
                'dropHoverColor' => $this->color($h, 'dropHoverColor', 'header'),
                'button' => [
                    'show' => $this->bool($b, 'show', false),
                    'label' => $this->str($b, 'label', 'header.button', 'Book now', 40),
                    'href' => $this->href($b, 'href', 'header.button', '/artist-locator'),
                    'newTab' => $this->bool($b, 'newTab', false),
                    'bg' => $this->color($b, 'bg', 'header.button'),
                    'color' => $this->color($b, 'color', 'header.button'),
                ],
                'menu' => $menu,
            ],
            'topBar' => [
                'show' => $this->bool($tb, 'show', true),
                'showOnPhones' => $this->bool($tb, 'showOnPhones', false),
                'bg' => $this->color($tb, 'bg', 'topBar'),
                'color' => $this->color($tb, 'color', 'topBar'),
                'items' => $items,
                'showSocial' => $this->bool($tb, 'showSocial', true),
            ],
            'social' => $social,
            'theme' => [
                'preset' => $this->enum($t, 'preset', 'theme', ['editorial', 'studio', 'gothic', 'original'], 'original'),
                'design' => $this->enum($t, 'design', 'theme', ['noir', 'bone', 'classic'], 'noir'),
                'sectionGradient' => $this->bool($t, 'sectionGradient', true),
                'gradientFrom' => $this->color($t, 'gradientFrom', 'theme'),
                'gradientTo' => $this->color($t, 'gradientTo', 'theme'),
                'accentColor' => $this->color($t, 'accentColor', 'theme'),
                'heroEyebrow' => $this->str($t, 'heroEyebrow', 'theme', 'The Ultimate Tattoo Community', 80),
                'cta1Label' => $this->str($t, 'cta1Label', 'theme', 'Find an Artist', 40),
                'cta1Href' => $this->href($t, 'cta1Href', 'theme', '/artist-locator'),
                'cta2Label' => $this->str($t, 'cta2Label', 'theme', 'Explore Styles', 40),
                'cta2Href' => $this->href($t, 'cta2Href', 'theme', '/styles'),
                'ctaBandTitle' => $this->str($t, 'ctaBandTitle', 'theme', 'Your next piece starts here.', 120),
                'ctaBandText' => $this->str($t, 'ctaBandText', 'theme', 'Find licensed artists near you, explore every style and book with confidence.', 240),
                'marquee' => $this->str($t, 'marquee', 'theme', 'Blackwork, Fine Line, Japanese, Realism, Traditional, Neo-Traditional, Lettering, Dotwork, Watercolor, Tribal', 400),
                'titleFont' => $this->str($t, 'titleFont', 'theme', 'Yeseva One', 60),
                'bannerFont' => $this->str($t, 'bannerFont', 'theme', 'Yeseva One', 60),
                'headingFont' => $this->str($t, 'headingFont', 'theme', 'Yeseva One', 60),
                'bodyFont' => $this->str($t, 'bodyFont', 'theme', 'Josefin Sans', 60),
                'uiFont' => $this->str($t, 'uiFont', 'theme', 'Mulish', 60),
                'accentFont' => $this->str($t, 'accentFont', 'theme', 'Yeseva One', 60),
                'animations' => $this->bool($t, 'animations', true),
                'animStyle' => $this->enum($t, 'animStyle', 'theme', ['fade-up', 'zoom', 'slide'], 'fade-up'),
                'parallax' => $this->bool($t, 'parallax', true),
                'finish' => $this->enum($t, 'finish', 'theme', ['matte', 'paper', 'none'], 'matte'),
                'grain' => $this->int($t, 'grain', 'theme', 5, 1, 10),
            ],
            'footer' => [
                'mode' => $this->enum($f, 'mode', 'footer', ['standard', 'custom'], 'standard'),
                'bg' => $this->color($f, 'bg', 'footer'),
                'color' => $this->color($f, 'color', 'footer'),
                'linkColor' => $this->color($f, 'linkColor', 'footer'),
                'showLogo' => $this->bool($f, 'showLogo', true),
                'tagline' => $this->str($f, 'tagline', 'footer', '', 300),
                'showSocial' => $this->bool($f, 'showSocial', true),
                'links' => $this->enum($f, 'links', 'footer', ['main', 'custom', 'none'], 'main'),
                'customLinks' => $customLinks,
                'copyright' => $this->str($f, 'copyright', 'footer', '© {year} {site}. All rights reserved.', 200),
                'showAddress' => $this->bool($f, 'showAddress', true),
            ],
        ];
    }
}
