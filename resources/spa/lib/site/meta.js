// <title> and SEO tags for public site pages (tattoome-next lib/site-pages.ts siteMetadata), set client-side.
// Server-side tags for crawlers: App\Http\Controllers\Spa\Site\PublicSiteController::headTags().
const SITE_NAME = 'TattooMe';

function tag(selector, create) {
    let el = document.head.querySelector(selector);
    if (!el) {
        el = create();
        document.head.appendChild(el);
    }
    return el;
}
function setMetaName(name, content, attr = 'name') {
    const el = tag(`meta[${attr}="${name}"]`, () => {
        const m = document.createElement('meta');
        m.setAttribute(attr, name);
        return m;
    });
    if (content) el.setAttribute('content', content);
    else el.remove();
}

function firstImage(blocks) {
    for (const b of blocks ?? []) {
        if (b?.t === 'img' && b.src) return b.src;
        if (Array.isArray(b?.c)) {
            const inner = firstImage(b.c);
            if (inner) return inner;
        }
    }
    return null;
}

/** Page metadata from its SEO settings. A custom SEO title is the whole <title>; otherwise "Name · TattooMe". */
export function applySiteMeta(page, fallback = {}) {
    const path = page?.path ?? fallback.path ?? '';
    const title = page?.seoTitle || (page?.title ? `${page.title} · ${SITE_NAME}` : fallback.title || SITE_NAME);
    const description = page?.seoDescription ?? fallback.description ?? null;
    const image = page ? (page.ogImage ?? firstImage(page.blocks) ?? page.hero?.s?.backgroundImage ?? null) : null;
    document.title = title;
    setMetaName('description', description);
    setMetaName('og:title', title, 'property');
    setMetaName('og:description', description, 'property');
    setMetaName('og:image', image ? new URL(image, window.location.origin).href : null, 'property');
    setMetaName('robots', page?.noindex ? 'noindex, follow' : null);
    const canonical = tag('link[rel="canonical"]', () => {
        const l = document.createElement('link');
        l.rel = 'canonical';
        return l;
    });
    canonical.href = new URL(`/${String(path).replace(/^\/+/, '')}`, window.location.origin).href;
}
