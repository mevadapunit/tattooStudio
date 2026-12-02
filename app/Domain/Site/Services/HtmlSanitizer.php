<?php

declare(strict_types=1);

namespace App\Domain\Site\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Server-side clean-up of admin-entered HTML (Admin › Site pages), a DOMDocument allowlist port of
 * tattoome-next apps/api/src/lib/sanitize.ts. The website renders these strings with innerHTML, so
 * anything saved must be safe: no scripts, no on* handlers, no javascript: URLs.
 */
final class HtmlSanitizer
{
    private const STYLE_PROPS = [
        'color', 'background-color', 'font-size', 'font-weight', 'font-style', 'font-family', 'text-align', 'text-decoration',
        'line-height', 'letter-spacing', 'text-shadow', 'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
        'padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
    ];

    /** Plain CSS values only: no url(), expression(), escapes, braces or semicolons. */
    private const SAFE_CSS_VALUE = '/^(?!.*(?:url\s*\(|expression\s*\(|javascript:|\\\\|[{};<>]))[#%(),.\w\s"\'\/+-]{1,200}$/i';

    private const HTML_TAGS = [
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'br', 'div', 'span', 'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'del', 'ins', 'mark', 'small',
        'a', 'ul', 'ol', 'li', 'blockquote', 'img', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th', 'caption', 'colgroup', 'col',
        'sub', 'sup', 'hr', 'figure', 'figcaption', 'iframe', 'code', 'pre',
    ];

    private const HTML_ATTRS = [
        '*' => ['style', 'id', 'class', 'title'],
        'a' => ['href', 'target', 'rel', 'title', 'name'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'ol' => ['start', 'type', 'reversed'],
        'td' => ['colspan', 'rowspan'],
        'th' => ['colspan', 'rowspan', 'scope'],
        'iframe' => ['src', 'width', 'height', 'allow', 'allowfullscreen', 'frameborder', 'loading', 'title', 'referrerpolicy'],
    ];

    private const IFRAME_HOSTS = ['www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'youtube-nocookie.com', 'player.vimeo.com', 'www.google.com', 'google.com', 'maps.google.com'];

    /** Elements whose content is dropped together with them. */
    private const DROP_WITH_CONTENT = ['script', 'style', 'noscript', 'template', 'object', 'embed', 'applet', 'frame', 'frameset', 'head', 'title', 'textarea', 'select', 'option', 'math', 'foreignobject', 'svg'];

    private const SVG_TAGS = ['svg', 'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon', 'defs', 'lineargradient', 'radialgradient', 'stop', 'title', 'desc', 'symbol', 'clippath', 'mask'];

    private const SVG_ATTRS = [
        'xmlns', 'xmlns:xlink', 'version', 'viewbox', 'width', 'height', 'x', 'y', 'x1', 'x2', 'y1', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'd', 'points',
        'fill', 'fill-rule', 'fill-opacity', 'clip-rule', 'clip-path', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-opacity', 'opacity',
        'transform', 'preserveaspectratio', 'id', 'class', 'style', 'offset', 'stop-color', 'stop-opacity', 'gradientunits', 'gradienttransform', 'aria-hidden', 'role', 'focusable', 'mask',
    ];

    /** Keys whose string values are rendered as HTML by the website. */
    public const HTML_KEYS = ['html', 'cap', 'label', 'title', 'intro', 'policy', 'text', 'q', 'excerpt', 'body', 'content'];

    public const SVG_KEYS = ['svg', 'icon'];

    private const URL_KEYS = ['href', 'src', 'poster', 'url', 'ogImage'];

    private const BAD_URL = '/^\s*(?:javascript|vbscript|data:text\/html|data:application)/i';

    /** Only strings that contain markup are touched, so plain text and URLs are never re-encoded. */
    public function clean(string $html): string
    {
        if (! str_contains($html, '<')) {
            return $html;
        }

        return $this->run($html, false);
    }

    public function cleanSvg(string $svg): string
    {
        if (! str_contains($svg, '<')) {
            return $svg;
        }

        return $this->run($svg, true);
    }

    /**
     * Walk a JSON value and sanitize every string under an HTML key, SVG key or URL key.
     * Code blocks keep their `text` (shown as text). $allStrings: every string is treated as HTML.
     */
    public function deep(mixed $value, array $keys = self::HTML_KEYS, bool $allStrings = false): mixed
    {
        $walk = function (mixed $v, ?string $key, ?array $parent) use (&$walk, $keys, $allStrings): mixed {
            if (is_string($v)) {
                if ($key !== null && in_array($key, self::SVG_KEYS, true)) {
                    return $this->cleanSvg($v);
                }
                if ($key !== null && in_array($key, self::URL_KEYS, true)) {
                    return preg_match(self::BAD_URL, $v) ? '' : $v;
                }
                if ($key === 'text' && ($parent['t'] ?? null) === 'code') {
                    return $v;
                }
                if ($allStrings || ($key !== null && in_array($key, $keys, true))) {
                    return $this->clean($v);
                }

                return $v;
            }
            if (is_array($v)) {
                $out = [];
                $isList = array_is_list($v);
                foreach ($v as $k => $x) {
                    $out[$k] = $isList ? $walk($x, $key, $parent) : $walk($x, (string) $k, $v);
                }

                return $out;
            }

            return $v;
        };

        return $walk($value, null, null);
    }

    /** A site page's editable parts, sanitized (APP page `fields`: every value may be rich text). */
    public function page(array $p): array
    {
        if (isset($p['hero']) && $p['hero'] !== null) {
            $p['hero'] = $this->deep($p['hero']);
        }
        if (isset($p['blocks']) && $p['blocks'] !== null) {
            $p['blocks'] = $this->deep($p['blocks']);
        }
        if (isset($p['fields']) && $p['fields'] !== null) {
            $p['fields'] = $this->deep($p['fields'], self::HTML_KEYS, true);
        }

        return $p;
    }

    private function run(string $html, bool $svg): string
    {
        $doc = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><html><body><div id="__root">'.$html.'</div></body></html>', LIBXML_NONET | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $root = $doc->getElementById('__root');
        if (! $root) {
            return '';
        }
        $this->walk($root, $svg);
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return $out;
    }

    private function walk(DOMNode $node, bool $svg): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE || $child->nodeType === XML_CDATA_SECTION_NODE) {
                $node->removeChild($child);

                continue;
            }
            if (! $child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->localName ?? $child->nodeName);
            $allowed = $svg ? self::SVG_TAGS : self::HTML_TAGS;
            if (! in_array($tag, $allowed, true)) {
                if (! $svg && in_array($tag, self::DROP_WITH_CONTENT, true) || $svg && in_array($tag, ['script', 'style', 'foreignobject', 'a', 'image', 'use'], true)) {
                    $node->removeChild($child);

                    continue;
                }
                // Unknown tag: keep its (cleaned) content, drop the tag itself.
                $this->walk($child, $svg);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);

                continue;
            }
            $this->cleanAttributes($child, $tag, $svg);
            if (! $svg && $tag === 'iframe' && ! $this->iframeOk($child->getAttribute('src'))) {
                $node->removeChild($child);

                continue;
            }
            $this->walk($child, $svg);
        }
    }

    private function cleanAttributes(DOMElement $el, string $tag, bool $svg): void
    {
        $allowed = $svg ? self::SVG_ATTRS : array_merge(self::HTML_ATTRS['*'], self::HTML_ATTRS[$tag] ?? []);
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->nodeName);
            $value = $attr->nodeValue ?? '';
            if (! in_array($name, $allowed, true)) {
                $el->removeAttribute($attr->nodeName);

                continue;
            }
            if ($name === 'style') {
                $style = $this->cleanStyle($value);
                $style === '' ? $el->removeAttribute($attr->nodeName) : $el->setAttribute($attr->nodeName, $style);

                continue;
            }
            if (! $svg && ($name === 'href' || $name === 'src')) {
                if (! $this->urlOk($value, $tag === 'img')) {
                    $el->removeAttribute($attr->nodeName);
                }
            }
            if ($svg && preg_match('/(?:javascript|url\s*\()/i', $value) && ! in_array($name, ['fill', 'stroke', 'clip-path', 'mask'], true)) {
                $el->removeAttribute($attr->nodeName);
            }
            if ($svg && in_array($name, ['fill', 'stroke', 'clip-path', 'mask'], true) && preg_match('/url\s*\(\s*(?!#)/i', $value)) {
                $el->removeAttribute($attr->nodeName);
            }
        }
        // target=_blank links get rel=noopener so the opened page can't reach window.opener.
        if (! $svg && $tag === 'a' && $el->getAttribute('target') === '_blank' && ! str_contains($el->getAttribute('rel'), 'noopener')) {
            $rel = trim($el->getAttribute('rel'));
            $el->setAttribute('rel', ($rel ? "$rel " : '').'noopener noreferrer');
        }
    }

    private function cleanStyle(string $style): string
    {
        $out = [];
        foreach (explode(';', $style) as $decl) {
            if (! str_contains($decl, ':')) {
                continue;
            }
            [$prop, $val] = array_map('trim', explode(':', $decl, 2));
            $prop = strtolower($prop);
            if (in_array($prop, self::STYLE_PROPS, true) && preg_match(self::SAFE_CSS_VALUE, $val)) {
                $out[] = "$prop: $val";
            }
        }

        return implode('; ', $out).($out ? ';' : '');
    }

    private function urlOk(string $url, bool $img): bool
    {
        $u = trim(html_entity_decode($url));
        $u = preg_replace('/[\x00-\x20]+/', '', $u);
        if ($u === '' || str_starts_with($u, '#') || (str_starts_with($u, '/') && ! str_starts_with($u, '//'))) {
            return true;
        }
        if (str_starts_with($u, '//')) {
            return false;
        }
        if (! preg_match('/^([a-z][a-z0-9+.-]*):/i', $u, $m)) {
            return true; // relative
        }
        $scheme = strtolower($m[1]);

        return in_array($scheme, ['http', 'https', 'mailto', 'tel'], true) || ($img && $scheme === 'data' && preg_match('#^data:image/(png|jpe?g|gif|webp|avif);#i', $u));
    }

    private function iframeOk(string $src): bool
    {
        if (! preg_match('#^https?://#i', $src)) {
            return false;
        }
        $host = strtolower((string) parse_url($src, PHP_URL_HOST));
        if (! in_array($host, self::IFRAME_HOSTS, true)) {
            return false;
        }
        // google.com is for Maps embeds only.
        if (preg_match('/google\.com$/', $host) && $host !== 'maps.google.com') {
            return (bool) preg_match('#^/maps(/|\?|$)#', (string) parse_url($src, PHP_URL_PATH).(parse_url($src, PHP_URL_QUERY) ? '?' : ''));
        }

        return true;
    }
}
