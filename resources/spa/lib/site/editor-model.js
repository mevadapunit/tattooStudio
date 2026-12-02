// Page editor data and block-tree helpers (tattoome-next components/admin/site-pages/model.ts + seo.tsx checks).
// A block's address is its position path, e.g. "2.0.1" (blocks[2].c[0].c[1]); inside an FAQ block two numbers
// pick the item and the block in its answer ("4.1.0" = blocks[4].items[1].c[0]). The preview tags blocks the same way.

export const SEO_LIMITS = { titleMin: 30, titleMax: 60, descMin: 70, descMax: 160 };
export const SITE_NAME = 'TattooMe';

export const RESERVED_SITE_SEGMENTS = [
    '_next', 'api', 'admin', 'studio', 'account', 'site-preview', 'tinymce', 'wp-content', 'brand', 'conventions', 'app-setup-guide', 'uploads',
    'sign-in', 'login', 'register', 'forgot-password', 'join-as-artist', 'verify-email', 'logout',
    'account-blocked', 'consent', 'paid', 'referral', 'review', 'set-password', 'subscription', 'deposit', 'reschedule', 'cancel', 'confirm',
    'booking-success', 'submit-transaction', 'reschedule-appointment', 'cancel-appointment', 'confirm-appointment',
    'advertise-here', 'ai-artwork', 'artist-locator', 'artist-profile', 'artist-travelling', 'cancel-appointment-policy', 'contact-us', 'convention-form',
    'a', 'artist-details', 'convention', 'convention-thankyou', 'thankyou', 'merchandise', 'product', 'product-category',
    'user-login', 'my-account', 'user-profile', 'contactus', 'artists', 'cart', 'checkout', 'new-artist-signup', 'product-tag', 'author', 'wp-login.php', 'wp-admin',
    'favicon.ico', 'robots.txt', 'sitemap.xml',
    'spa', 'spa-api', 'storage', 'build', '__build', 'artist-signup',
];
const SITE_PATH_RE = /^[a-z0-9]+(?:-[a-z0-9]+)*(?:\/[a-z0-9]+(?:-[a-z0-9]+)*){0,3}$/;

/** Turns any text into a valid address ("Ink Lover's Guide!" → "ink-lovers-guide"). */
export function slugifyPath(text) {
    return String(text ?? '')
        .toLowerCase()
        .normalize('NFKD')
        .replace(/[̀-ͯ]/g, '')
        .replace(/['’]/g, '')
        .split('/')
        .map((s) => s.replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, ''))
        .filter(Boolean)
        .slice(0, 4)
        .join('/');
}

/** Why an address can't be used, or null when it's fine. */
export function sitePathProblem(path) {
    if (!path) return 'Enter an address.';
    if (path.length > 120) return 'Keep the address under 120 characters.';
    if (!SITE_PATH_RE.test(path)) return 'Use lowercase letters, numbers and hyphens (and / between levels).';
    const first = path.split('/')[0];
    if (RESERVED_SITE_SEGMENTS.includes(first)) return `"/${first}" is used by the app. Choose another address.`;
    return null;
}

export const toDraft = (p) => ({
    title: p.title,
    path: p.path,
    status: p.status,
    hero: p.hero ?? {},
    blocks: p.blocks ?? (p.kind !== 'APP' ? [] : null),
    fields: p.fields && !Array.isArray(p.fields) ? p.fields : {},
    seoTitle: p.seoTitle ?? '',
    seoDescription: p.seoDescription ?? '',
    ogImage: p.ogImage ?? '',
    noindex: !!p.noindex,
});

export const BLOCK_LABEL = {
    section: 'Section', row: 'Columns', col: 'Column', h: 'Heading', icon: 'Icon', p: 'Paragraph', list: 'List', rich: 'Text', iconlist: 'Icon list',
    img: 'Image', video: 'Video', embed: 'Embed', buttons: 'Buttons', hr: 'Divider', space: 'Spacer', code: 'Code', table: 'Table', gallery: 'Gallery',
    faq: 'FAQ', carousel: 'Carousel', posts: 'Post cards', widget: 'Form / widget',
};

export const blockLabel = (b) => (b.t === 'section' && typeof b.label === 'string' && b.label.trim() ? b.label.trim().slice(0, 60) : (BLOCK_LABEL[b.t] ?? b.t));
export const isContainer = (b) => b?.t === 'section' || b?.t === 'row' || b?.t === 'col';

export const plainText = (html) =>
    String(html ?? '')
        .replace(/<[^>]+>/g, ' ')
        .replace(/&nbsp;/g, ' ')
        .replace(/&amp;/g, '&')
        .replace(/&#8217;|&rsquo;/g, '’')
        .replace(/&#8211;/g, '–')
        .replace(/&[a-z#0-9]+;/gi, '')
        .replace(/\s+/g, ' ')
        .trim();

function findText(list) {
    for (const b of list ?? []) {
        if (b.t === 'h' || b.t === 'p' || b.t === 'rich') {
            const t = plainText(b.html);
            if (t) return t;
        }
        if (isContainer(b)) {
            const t = findText(b.c);
            if (t) return t;
        }
    }
    return null;
}

/** Short description of a block for the outline. */
export function blockSummary(b) {
    const cut = (s, n = 60) => (s.length > n ? `${s.slice(0, n - 1)}…` : s);
    const n = (k, w) => `${k} ${w}${k === 1 ? '' : 's'}`;
    switch (b.t) {
        case 'h': case 'p': case 'list': case 'rich': return cut(plainText(b.html)) || '(empty)';
        case 'img': return cut(b.alt || b.src?.split('/').pop() || '(no image)');
        case 'video': return cut(b.src?.split('/').pop() || '(no video)');
        case 'embed': return cut(b.src ?? '');
        case 'buttons': return cut((b.items ?? []).map((i) => plainText(i.label)).join(' · ') || '(no buttons)');
        case 'iconlist': return cut((b.items ?? []).map((i) => plainText(i.html)).join(' · '));
        case 'gallery': case 'carousel': return n((b.items ?? []).length, 'image');
        case 'posts': return n((b.items ?? []).length, 'card');
        case 'faq': return n((b.items ?? []).length, 'question');
        case 'table': return `${(b.rows ?? []).length} rows`;
        case 'space': return `${b.h}px`;
        case 'col': return `${Math.round(b.w)}% wide · ${n((b.c ?? []).length, 'block')}`;
        case 'row': return n((b.c ?? []).length, 'column');
        case 'section': {
            const first = findText(b.c);
            return first ? cut(first, 50) : n((b.c ?? []).length, 'block');
        }
        case 'code': return cut(b.text ?? '');
        case 'widget': return b.kind ?? '';
        default: return '';
    }
}

// ── Addresses ──
export const parseAddr = (a) => (a === '' ? [] : a.split('.').map(Number));

export function getAt(blocks, addr) {
    const seg = parseAddr(addr);
    let list = blocks;
    let cur = null;
    for (let i = 0; i < seg.length; i++) {
        cur = list?.[seg[i]] ?? null;
        if (!cur) return null;
        if (i === seg.length - 1) return cur;
        if (cur.t === 'faq') {
            const item = cur.items?.[seg[++i]];
            if (!item) return null;
            list = item.c;
        } else if (isContainer(cur)) list = cur.c;
        else return null;
    }
    return cur;
}

export function splitAddr(addr) {
    const seg = parseAddr(addr);
    return { parent: seg.slice(0, -1).join('.'), index: seg[seg.length - 1] ?? 0 };
}

export function mapList(blocks, parent, fn) {
    const seg = parseAddr(parent);
    const walk = (list, i) => {
        if (i >= seg.length) return fn(list);
        const idx = seg[i];
        const b = list[idx];
        if (!b) return list;
        let next;
        if (b.t === 'faq') {
            const item = seg[i + 1];
            next = { ...b, items: b.items.map((it, k) => (k === item ? { ...it, c: walk(it.c ?? [], i + 2) } : it)) };
        } else if (isContainer(b)) next = { ...b, c: walk(b.c ?? [], i + 1) };
        else return list;
        return list.map((x, k) => (k === idx ? next : x));
    };
    return walk(blocks, 0);
}

export const updateAt = (blocks, addr, fn) => {
    const { parent, index } = splitAddr(addr);
    return mapList(blocks, parent, (list) => list.map((b, i) => (i === index ? fn(b) : b)));
};
export const removeAt = (blocks, addr) => {
    const { parent, index } = splitAddr(addr);
    return mapList(blocks, parent, (list) => list.filter((_, i) => i !== index));
};
export const insertAt = (blocks, parent, index, block) => mapList(blocks, parent, (list) => [...list.slice(0, index), block, ...list.slice(index)]);

export function moveAt(blocks, addr, dir) {
    const { parent, index } = splitAddr(addr);
    let moved = index;
    const next = mapList(blocks, parent, (list) => {
        const to = index + dir;
        if (to < 0 || to >= list.length) return list;
        const copy = [...list];
        [copy[index], copy[to]] = [copy[to], copy[index]];
        moved = to;
        return copy;
    });
    return { blocks: next, addr: [parent, moved].filter((x) => x !== '').join('.') };
}

export const childAddr = (parent, index) => (parent === '' ? String(index) : `${parent}.${index}`);

export function listLength(blocks, parent) {
    let n = 0;
    mapList(blocks, parent, (list) => {
        n = list.length;
        return list;
    });
    return n;
}

export function trail(blocks, addr) {
    const seg = parseAddr(addr);
    const out = [];
    let list = blocks;
    const at = [];
    for (let i = 0; i < seg.length; i++) {
        const b = list?.[seg[i]];
        if (!b) break;
        at.push(seg[i]);
        if (b.t === 'faq' && i < seg.length - 1) {
            const item = seg[++i];
            out.push({ addr: at.join('.'), block: b, item });
            at.push(item);
            list = b.items[item]?.c ?? [];
            continue;
        }
        out.push({ addr: at.join('.'), block: b });
        if (isContainer(b)) list = b.c;
    }
    return out;
}

// ── New blocks ──
export const NEW_BLOCKS = [
    { t: 'rich', label: 'Text', hint: 'Paragraphs, headings, lists, links' },
    { t: 'h', label: 'Heading', hint: 'A title on its own' },
    { t: 'img', label: 'Image', hint: 'Picture with optional link' },
    { t: 'buttons', label: 'Buttons', hint: 'One or more call-to-action buttons' },
    { t: 'row', label: 'Columns', hint: 'Side-by-side content' },
    { t: 'section', label: 'Section', hint: 'Full-width band with background' },
    { t: 'video', label: 'Video', hint: 'Uploaded MP4 / WebM' },
    { t: 'embed', label: 'Embed', hint: 'YouTube, Vimeo, map…' },
    { t: 'gallery', label: 'Gallery', hint: 'Grid of images' },
    { t: 'faq', label: 'FAQ', hint: 'Questions that open on click' },
    { t: 'hr', label: 'Divider', hint: 'Horizontal line' },
    { t: 'space', label: 'Spacer', hint: 'Empty vertical space' },
    { t: 'table', label: 'Table', hint: 'Rows and cells' },
    { t: 'iconlist', label: 'Bullet list', hint: 'Short items with dots' },
    { t: 'code', label: 'Code', hint: 'Preformatted text' },
];

export function newBlock(t) {
    switch (t) {
        case 'rich': return { t: 'rich', html: '<p>Write something…</p>' };
        case 'h': return { t: 'h', l: 2, html: 'New heading', s: { fontFamily: 'Yeseva One', fontSize: '38px', textAlign: 'center', color: 'rgb(13, 13, 13)' } };
        case 'p': return { t: 'p', html: 'New paragraph' };
        case 'img': return { t: 'img', src: '', alt: '', w: 800, h: 600, dw: 800, align: 'center' };
        case 'buttons': return { t: 'buttons', items: [{ label: 'Learn more', href: '/' }], align: 'center' };
        case 'row': return { t: 'row', c: [newBlock('col'), newBlock('col')].map((c) => ({ ...c, w: 50 })) };
        case 'col': return { t: 'col', w: 50, c: [newBlock('rich')] };
        case 'section': return { t: 'section', boxed: true, s: { paddingTop: '60px', paddingBottom: '60px' }, c: [newBlock('h'), newBlock('rich')] };
        case 'video': return { t: 'video', src: '', controls: true };
        case 'embed': return { t: 'embed', src: 'https://www.youtube.com/watch?v=', w: 560, h: 315 };
        case 'gallery': return { t: 'gallery', cols: 3, items: [] };
        case 'faq': return { t: 'faq', items: [{ q: 'Question?', c: [newBlock('rich')] }] };
        case 'hr': return { t: 'hr', color: '#dddddd', thick: 1 };
        case 'space': return { t: 'space', h: 40 };
        case 'table': return { t: 'table', rows: [[{ h: true, html: 'Heading' }, { h: true, html: 'Heading' }], [{ h: false, html: 'Cell' }, { h: false, html: 'Cell' }]] };
        case 'iconlist': return { t: 'iconlist', items: [{ html: 'First item' }, { html: 'Second item' }] };
        case 'code': return { t: 'code', text: '' };
        case 'list': return { t: 'list', html: '<ul><li>Item</li></ul>' };
        case 'carousel': return { t: 'carousel', items: [] };
        case 'posts': return { t: 'posts', items: [] };
        case 'icon': return { t: 'icon', svg: '', size: 40 };
        case 'widget': return { t: 'widget', kind: 'contact' };
        default: return { t: 'rich', html: '<p></p>' };
    }
}

// ── SEO ──
function walk(list, fn) {
    for (const b of list ?? []) {
        if (!b) continue;
        fn(b);
        if (isContainer(b)) walk(b.c, fn);
        if (b.t === 'faq') (b.items ?? []).forEach((it) => walk(it.c, fn));
    }
}

export function contentStats(blocks) {
    let words = 0;
    let images = 0;
    let noAlt = 0;
    let h1 = 0;
    const imgs = [];
    walk(blocks ?? [], (b) => {
        if (b.t === 'h' || b.t === 'p' || b.t === 'rich' || b.t === 'list') words += plainText(b.html).split(' ').filter(Boolean).length;
        if (b.t === 'rich') h1 += (String(b.html ?? '').match(/<h1[\s>]/g) ?? []).length;
        if (b.t === 'h' && b.l === 1) h1++;
        if (b.t === 'img' && b.src) {
            images++;
            imgs.push(b.src);
            if (!b.alt?.trim()) noAlt++;
        }
    });
    return { words, images, noAlt, h1, imgs };
}

export const seoTitleOf = (d) => d.seoTitle?.trim() || `${plainText(d.title)} · ${SITE_NAME}`;

export function seoChecks(d, kind) {
    const title = seoTitleOf(d);
    const desc = d.seoDescription?.trim() ?? '';
    const stats = contentStats(d.blocks);
    const heroTitle = plainText(d.hero?.title ?? '') || plainText(d.title);
    const checks = [
        { ok: title.length >= SEO_LIMITS.titleMin && title.length <= SEO_LIMITS.titleMax ? true : 'warn', label: `Search title: ${title.length} characters`, hint: `Aim for ${SEO_LIMITS.titleMin}–${SEO_LIMITS.titleMax} so Google shows it in full.` },
        { ok: !desc ? false : desc.length >= SEO_LIMITS.descMin && desc.length <= SEO_LIMITS.descMax ? true : 'warn', label: desc ? `Description: ${desc.length} characters` : 'No search description', hint: `Write ${SEO_LIMITS.descMin}–${SEO_LIMITS.descMax} characters about what the page offers.` },
        { ok: !!heroTitle, label: heroTitle ? 'Page has a main heading (H1)' : 'No main heading', hint: "The banner title is the page's H1." },
    ];
    if (kind === 'CONTENT') {
        checks.push(
            { ok: stats.h1 === 0 ? true : 'warn', label: stats.h1 ? `${stats.h1} extra H1 heading${stats.h1 > 1 ? 's' : ''} in the content` : 'One H1 only', hint: 'Use H2–H4 inside the page; the banner is the H1.' },
            { ok: stats.noAlt === 0 ? true : 'warn', label: stats.noAlt ? `${stats.noAlt} of ${stats.images} images without alt text` : `All ${stats.images} images have alt text`, hint: 'Describe each picture in a few words.' },
            { ok: stats.words >= 300 ? true : 'warn', label: `${stats.words} words of text`, hint: 'Pages with 300+ words tend to rank better.' },
        );
    }
    checks.push(
        { ok: d.path.length <= 75 ? true : 'warn', label: `Address /${d.path}`, hint: 'Short, readable addresses work best.' },
        { ok: d.ogImage || stats.imgs[0] || d.hero?.s?.backgroundImage ? true : 'warn', label: d.ogImage ? 'Share image set' : 'Share image: first picture on the page', hint: 'Shown when the link is shared on Facebook, X, WhatsApp…' },
        { ok: d.noindex ? 'warn' : true, label: d.noindex ? 'Hidden from search engines' : 'Search engines may index this page' },
    );
    if (d.status === 'HIDDEN') checks.push({ ok: false, label: 'Page is hidden: visitors get “not found”' });
    return checks;
}

export function seoScore(checks) {
    const pts = checks.reduce((n, c) => n + (c.ok === true ? 1 : c.ok === 'warn' ? 0.5 : 0), 0);
    return Math.round((pts / checks.length) * 100);
}

/** Drops empty values so styles stay small. */
export function patchStyle(s, patch) {
    const out = { ...(s ?? {}), ...patch };
    for (const k of Object.keys(out)) if (out[k] === undefined || out[k] === '') delete out[k];
    return Object.keys(out).length ? out : undefined;
}

export const LINKS_LIST = 'site-page-links';
