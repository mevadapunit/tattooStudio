import { onBeforeUnmount, onMounted } from 'vue';
import { wpHtml } from '@/lib/site/links';
import { MSG } from '@/lib/site/store';

// App pages (contact, artist locator…) shown in the Admin › Site pages preview (components/site/preview-bridge.tsx):
// banner and page-text edits arrive by postMessage from the editor (same origin only) and are applied as you type.
// Links, menus and forms don't go anywhere. Does nothing outside that preview iframe.
export function usePreviewBridge() {
    let off = null;
    onMounted(() => {
        if (window.parent === window) return;
        const original = new Map();
        const keep = (el) => {
            if (!original.has(el)) original.set(el, { html: el.innerHTML, hidden: el.hidden, bg: el.style.backgroundImage });
            return original.get(el);
        };
        const onMsg = (e) => {
            if (e.origin !== window.location.origin || e.source !== window.parent) return;
            const d = e.data ?? {};
            if (d.type !== MSG.hero) return;
            const hero = d.payload?.hero ?? {};
            for (const el of document.querySelectorAll('[data-tm-hero-title]')) {
                const o = keep(el);
                el.innerHTML = hero.title?.trim() ? wpHtml(hero.title) : o.html;
            }
            for (const el of document.querySelectorAll('[data-tm-hero-intro]')) {
                const o = keep(el);
                el.innerHTML = hero.intro?.trim() ? `<div class="wp-inline wp-hero-intro">${wpHtml(hero.intro)}</div>` : o.html;
                el.hidden = hero.intro?.trim() ? false : o.hidden;
            }
            for (const [k, v] of Object.entries(d.payload?.fields ?? {})) {
                for (const el of document.querySelectorAll(`[data-tm-field="${CSS.escape(k)}"]`)) {
                    const o = keep(el);
                    const inline = /^(P|SPAN|H\d)$/.test(el.tagName);
                    el.innerHTML = v.trim() ? wpHtml(inline ? v.replace(/^<p>([\s\S]*)<\/p>$/, '$1') : v) : o.html;
                }
                for (const el of document.querySelectorAll(`[data-tm-field-bg="${CSS.escape(k)}"]`)) {
                    const o = keep(el);
                    el.style.backgroundImage = v.trim() ? `url("${v}")` : o.bg;
                }
            }
            const bg = hero.s?.backgroundImage;
            for (const el of document.querySelectorAll('[data-tm-legacy-hero]')) {
                const o = keep(el);
                el.style.backgroundImage = bg ? `linear-gradient(rgba(0,0,0,.6),rgba(0,0,0,.6)), url("${bg}")` : o.bg;
            }
            for (const el of document.querySelectorAll('[data-tm-hero]')) {
                if (!el.querySelector('[data-tm-hero-title]')) continue;
                const o = keep(el);
                el.style.backgroundImage = bg ? `url("${bg}")` : o.bg;
            }
        };
        const block = (e) => {
            const t = e.target;
            if (!t?.closest) return;
            if (t.closest('a[href], area[href], header button, nav button, footer button, button[type=submit], input[type=submit]')) {
                e.preventDefault();
                e.stopPropagation();
            }
        };
        const noSubmit = (e) => e.preventDefault();
        const FIELD = 'input, textarea, select, [contenteditable=true], [role=combobox], [role=checkbox], [role=radio], [role=switch]';
        const noFocus = (e) => e.target?.matches?.(FIELD) && e.target.blur();
        const noKeys = (e) => {
            if (e.target?.matches?.(FIELD)) {
                e.preventDefault();
                e.stopPropagation();
            }
        };
        document.addEventListener('click', block, true);
        document.addEventListener('auxclick', block, true);
        document.addEventListener('submit', noSubmit, true);
        document.addEventListener('focusin', noFocus, true);
        document.addEventListener('keydown', noKeys, true);
        const style = document.createElement('style');
        style.textContent =
            'a[href],header button,nav button,footer button{cursor:default!important}' +
            'input,textarea,select,label,[contenteditable=true],[role=combobox],[role=checkbox],[role=radio],[role=switch],form button{pointer-events:none!important;user-select:none!important}' +
            'form *{caret-color:transparent!important}';
        document.head.appendChild(style);
        window.addEventListener('message', onMsg);
        // Wait a frame so the page has rendered before the editor sends its draft.
        requestAnimationFrame(() => window.parent.postMessage({ type: MSG.ready }, window.location.origin));
        off = () => {
            window.removeEventListener('message', onMsg);
            document.removeEventListener('click', block, true);
            document.removeEventListener('auxclick', block, true);
            document.removeEventListener('submit', noSubmit, true);
            document.removeEventListener('focusin', noFocus, true);
            document.removeEventListener('keydown', noKeys, true);
            style.remove();
        };
    });
    onBeforeUnmount(() => off?.());
}
