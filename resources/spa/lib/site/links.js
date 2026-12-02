// Where links from the old WordPress pages go in this app (tattoome-next components/wp/links.ts).
// WordPress pages that needed a backend (sign-in, contact, cart) point to the working pages our app has.

const MAP = {
    '/login': '/sign-in',
    '/user-login': '/sign-in',
    '/register': '/register',
    '/my-account': '/account',
    '/user-profile': '/account',
    '/contactus': '/contact-us',
    '/artists/contact-us': '/contact-us',
    '/cart': '/',
    '/checkout': '/',
};

/** In-page links that point at a section name the page doesn't have (broken on tattoome.net too). */
const ANCHORS = { '#news': '#LATEST-NEWS' };

/** WordPress uploads live in public/spa/site/wp-content. */
export const media = (src) => (typeof src === 'string' ? src.replace(/^\/wp-content\//, '/spa/site/wp-content/') : src);

/** Maps an imported link to this site (artists.tattoome.net was the old app: same paths here). */
export function wpHref(href) {
    if (!href) return '#';
    if (href.startsWith('#')) return ANCHORS[href] ?? href;
    let h = href;
    const m = /^https?:\/\/(?:www\.)?(artists\.)?tattoome\.net(\/[^?#]*)?([?#].*)?$/i.exec(h);
    if (m) h = (m[2] || '/').replace(/\/+$/, '') + (m[3] ?? '');
    if (!h) h = '/';
    const path = h.split(/[?#]/)[0];
    const hash = h.includes('#') ? h.slice(h.indexOf('#')) : '';
    if (hash && ANCHORS[hash]) h = h.slice(0, h.indexOf('#')) + ANCHORS[hash];
    // The old app's home was its sign-in page.
    if (m?.[1] && (path === '' || path === '/')) return '/sign-in';
    if (MAP[path]) return MAP[path];
    if (path.startsWith('/artists/')) return h.slice('/artists'.length);
    if (path.startsWith('/wp-content/')) return media(h);
    return h;
}

export const isExternal = (href) => /^https?:\/\//i.test(href) || href.startsWith('mailto:') || href.startsWith('tel:');

/** Rewrites href="…" (and old /wp-content/ image paths) inside imported inline HTML. */
export const wpHtml = (html) =>
    String(html ?? '')
        .replace(/href="([^"]*)"/g, (_, h) => `href="${wpHref(h.replace(/&amp;/g, '&'))}"`)
        .replace(/src="\/wp-content\//g, 'src="/spa/site/wp-content/');

/** Internal links go through the router (no full page load). */
export const isRouterLink = (h, target) => !(isExternal(h) || target === '_blank' || h.startsWith('/spa/') || h.startsWith('/uploads/') || h.startsWith('#'));
