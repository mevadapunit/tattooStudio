// The home page of the noir / bone designs keeps its content in Admin › Site pages › Home (the imported
// blocks) and lays it out anew (tattoome-next components/wp/home/extract.ts). Reads the blocks in page order
// and groups them: pictures, link cards (picture + title), slideshows and the video, each with its heading.
import { media } from '@/lib/site/links';

export const plain = (html) =>
    String(html ?? '')
        .replace(/<br\s*\/?>/gi, ' ')
        .replace(/<[^>]+>/g, '')
        .replace(/&nbsp;/g, ' ')
        .replace(/&amp;/g, '&')
        .replace(/&#8211;|&ndash;/g, '–')
        .replace(/\s+/g, ' ')
        .trim();

const fixHref = (href) => {
    const m = href?.match(/https?:\/\/(?:www\.)?tattoome\.net(\/[^\s]*)?$/i);
    return m ? m[1] || '/' : href;
};

/** The original upload instead of a WordPress thumbnail ("…/x-150x150.png" → "…/x.png"). */
export const fullSize = (src) => {
    const s = media(src ?? '');
    return s.startsWith('/spa/site/wp-content/uploads/') ? s.replace(/-\d{2,4}x\d{2,4}(\.(?:png|jpe?g|webp|gif))$/i, '$1') : s;
};

function collect(blocks, out) {
    for (const b of blocks ?? []) {
        if (!b || b.hide === 'desktop') continue;
        switch (b.t) {
            case 'h':
                if (plain(b.html)) out.push({ k: 'h', html: b.html.replace(/<br\s*\/?>\s*$/i, '') });
                break;
            case 'img':
                if (b.src) out.push({ k: 'img', img: { src: media(b.src), href: fixHref(b.href), target: b.target, alt: b.alt, w: b.w, h: b.h } });
                break;
            case 'carousel':
            case 'gallery':
                if (b.items?.length) out.push({ k: 'carousel', items: b.items });
                break;
            case 'video':
                if (b.src) out.push({ k: 'video', src: media(b.src), poster: media(b.poster) });
                break;
            case 'col': {
                const sub = [];
                collect(b.c ?? [], sub);
                const imgs = sub.filter((i) => i.k === 'img');
                const hs = sub.filter((i) => i.k === 'h');
                if (imgs.length === 1 && hs.length >= 1 && sub.every((i) => i.k === 'img' || i.k === 'h')) {
                    out.push({ k: 'card', card: { ...imgs[0].img, title: plain(hs.map((x) => x.html).join(' ')) } });
                } else out.push(...sub);
                break;
            }
            case 'section':
            case 'row':
                collect(b.c ?? [], out);
                break;
            default:
                break;
        }
    }
}

export function homeGroups(blocks) {
    const items = [];
    collect(blocks, items);
    const groups = [];
    let heading;
    let imgs = [];
    let cards = [];
    const flush = () => {
        if (imgs.length) groups.push({ kind: 'images', title: heading, items: imgs });
        if (cards.length) groups.push({ kind: 'cards', title: heading, items: cards });
        if (imgs.length || cards.length) heading = undefined;
        imgs = [];
        cards = [];
    };
    for (const it of items) {
        if (it.k === 'h') {
            flush();
            heading = it.html;
        } else if (it.k === 'img') {
            if (cards.length) flush();
            imgs.push(it.img);
        } else if (it.k === 'card') {
            if (imgs.length) flush();
            cards.push(it.card);
        } else if (it.k === 'carousel') {
            flush();
            groups.push({ kind: 'gallery', title: heading, items: it.items });
            heading = undefined;
        } else if (it.k === 'video') {
            const prev = groups.at(-1);
            const logo = !imgs.length && prev?.kind === 'images' && prev.items.length === 1 && !prev.title ? groups.pop().items[0] : imgs.length === 1 ? imgs[0] : undefined;
            if (imgs.length > 1) flush();
            imgs = [];
            groups.push({ kind: 'intro', title: heading, logo, video: { src: it.src, poster: it.poster } });
            heading = undefined;
        }
    }
    flush();
    return groups;
}

/** Listing page of a slideshow's items ("/styles/horror" → "/styles"). */
export const listHref = (items) => {
    const m = items.find((i) => i.href && !i.popup)?.href?.match(/^\/[^/]+/);
    return m ? m[0] : undefined;
};

/** "procreate.com" from a shop link. */
export const host = (href) => {
    try {
        return href && /^https?:/i.test(href) ? new URL(href).hostname.replace(/^www\./, '') : undefined;
    } catch {
        return undefined;
    }
};

/** Mostly-white, colourless picture (clip-art on white): shown as light lines on the dark design. */
export function markLight(img, target) {
    try {
        const c = document.createElement('canvas');
        c.width = c.height = 24;
        const ctx = c.getContext('2d', { willReadFrequently: true });
        if (!ctx || !target) return;
        ctx.drawImage(img, 0, 0, 24, 24);
        const d = ctx.getImageData(0, 0, 24, 24).data;
        let lum = 0;
        let sat = 0;
        for (let i = 0; i < d.length; i += 4) {
            const [r, g, b] = [d[i], d[i + 1], d[i + 2]];
            const mx = Math.max(r, g, b);
            const mn = Math.min(r, g, b);
            lum += 0.299 * r + 0.587 * g + 0.114 * b;
            sat += mx ? (mx - mn) / mx : 0;
        }
        const n = d.length / 4;
        if (lum / n > 185 && sat / n < 0.16) target.classList.add('is-light');
    } catch {
        /* picture from another site: left as it is */
    }
}
