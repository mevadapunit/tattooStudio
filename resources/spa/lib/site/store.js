import { reactive } from 'vue';
import { api } from '@/lib/api';
import { resolveChrome, DEFAULT_CHROME } from './chrome';

// Header & footer settings for every public page (tattoome-next lib/site-chrome.ts + chrome-context.tsx).
// Loaded once per visit from the API; inside the admin preview iframe the editor can replace them live
// (MSG.chrome) to show unsaved changes.

export const MSG = {
    ready: 'tm-preview:ready',
    data: 'tm-preview:data',
    hero: 'tm-preview:hero',
    select: 'tm-preview:select',
    hover: 'tm-preview:hover',
    insert: 'tm-preview:insert',
    chrome: 'tm-preview:chrome',
};

export const site = reactive({
    chrome: DEFAULT_CHROME,
    footerBlocks: null,
    loaded: false,
    /** Footer design editor preview: outline blocks / force the custom footer. */
    editFooter: false,
    forceCustomFooter: false,
});

let loading = null;
export function loadChrome(force = false) {
    if (loading && !force) return loading;
    loading = api
        .get('/site/chrome')
        .then((d) => {
            site.chrome = resolveChrome(d.chrome);
            site.footerBlocks = Array.isArray(d.footerBlocks) ? d.footerBlocks : null;
        })
        .catch(() => {})
        .finally(() => (site.loaded = true));
    return loading;
}

/** Inside the admin preview iframe: apply preview chrome sent by the editor. */
export function listenChromePreview() {
    if (typeof window === 'undefined' || window.parent === window) return () => {};
    const onMsg = (e) => {
        if (e.origin !== window.location.origin || e.source !== window.parent) return;
        const d = e.data ?? {};
        if (d.type === MSG.chrome && d.payload) {
            const p = d.payload;
            if (p.chrome) site.chrome = resolveChrome(p.chrome);
            if ('footerBlocks' in p) site.footerBlocks = p.footerBlocks;
            if ('editFooter' in p) site.editFooter = !!p.editFooter;
            if ('forceCustomFooter' in p) site.forceCustomFooter = !!p.forceCustomFooter;
        }
    };
    window.addEventListener('message', onMsg);
    return () => window.removeEventListener('message', onMsg);
}

/** Page cache for the public site (by path), so going back to a page is instant. */
const pages = new Map();
export async function fetchSitePage(path) {
    const key = path.replace(/^\/+|\/+$/g, '');
    if (pages.has(key)) return pages.get(key);
    const res = await api.get('/site/pages/by-path', { path: key });
    pages.set(key, res);
    return res;
}
export const forgetSitePages = () => pages.clear();
