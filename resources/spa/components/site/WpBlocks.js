import { Fragment, defineComponent, h } from 'vue';
import { cn } from '@/lib/utils';
import { media, wpHtml } from '@/lib/site/links';
import { boxCss, fluid, overlayCss, textCss, wpFont } from '@/lib/site/style';
import ScrollSlides from './ScrollSlides.vue';
import WpCarousel from './WpCarousel.vue';
import WpGallery from './WpGallery.vue';
import WpJokeForm from './WpJokeForm.vue';
import WpLink from './WpLink.vue';
import WpWidget from './WpWidget.vue';

// Renders the blocks imported from tattoome.net (tattoome-next components/wp/wp-blocks.tsx). Layout follows
// Kubio's: full-width sections with a 1232px boxed inner, rows of percentage-width columns that stack on
// phones, and post text limited to 840px. `edit`: admin preview — every block is wrapped in a box-less
// element carrying its address (data-bp="2.0.1"), with "+" inserters between top-level blocks.

const link = (props, children) => h(WpLink, props, () => children);

function InsertHere(index) {
    return h('div', { key: `ins-${index}`, 'data-insert': index, class: 'group/ins relative z-[70] h-0' }, [
        h('div', { class: 'absolute inset-x-0 -top-2 flex h-4 items-center justify-center opacity-0 transition-opacity group-hover/ins:opacity-100' }, [
            h('span', { 'aria-hidden': 'true', class: 'absolute inset-x-0 top-1/2 border-t-2 border-dashed border-[#2f7cff]/60' }),
            h(
                'button',
                {
                    type: 'button',
                    'data-insert-btn': index,
                    'aria-label': 'Add a section here',
                    title: 'Add a section here',
                    class: 'relative grid size-7 place-items-center rounded-full bg-[#2f7cff] font-sans text-lg leading-none text-white shadow-md hover:bg-[#1f63d6]',
                },
                '+',
            ),
        ]),
    ]);
}

const EditPlaceholder = (label, style, className) =>
    h(
        'div',
        {
            class: cn('mb-4 grid max-w-full place-items-center rounded-md border-2 border-dashed border-[#9aa4b2] bg-[#f1f3f6] p-4 text-center font-sans text-sm font-medium text-[#5b6472]', className),
            style,
        },
        label,
    );

const Html = (tag, html, cls, style, id) => h(tag, { id, class: cls, style, innerHTML: wpHtml(html) });

const justifyFor = (align) => (align === 'center' ? 'center' : align === 'right' || align === 'end' ? 'flex-end' : align ? 'flex-start' : undefined);
const sp = (b) => (b.m ? { marginTop: `${b.m[0]}px`, marginBottom: `${b.m[1]}px` } : undefined);
const narrow = (ctx) => (ctx.inPost ? 'mx-auto w-full max-w-[840px]' : '');
const px = (n) => (typeof n === 'number' ? `${n}px` : n);

function Svg(icon, className) {
    return h('span', {
        'aria-hidden': 'true',
        class: cn('wp-ico inline-block shrink-0', className),
        style: { width: px(icon.size ?? 24), height: px(icon.h ?? icon.size ?? 24), color: icon.color },
        innerHTML: icon.svg,
    });
}

function Embed(src, w, hh, className, style) {
    const yt = /(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([\w-]{6,})/.exec(src ?? '');
    const url = yt ? `https://www.youtube-nocookie.com/embed/${yt[1]}` : src;
    if (!/^https:\/\//.test(url ?? '')) return null;
    return h('div', { class: cn('mb-4', className), style }, [
        h('iframe', {
            src: url,
            title: 'Embedded content',
            loading: 'lazy',
            allow: 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen; xr-spatial-tracking',
            allowfullscreen: true,
            class: cn('mx-auto block w-full border-0', yt && !(w && hh) && 'aspect-video'),
            style: w && hh ? { maxWidth: px(w), aspectRatio: `${w} / ${hh}` } : yt ? undefined : { height: px(hh ?? 480) },
        }),
    ]);
}

function render(b, key, ctx) {
    if (!b || typeof b !== 'object' || typeof b.t !== 'string') return null;
    const path = ctx.at + key;
    const node = renderBlock(b, key, ctx, path);
    const hide = b.hide === 'mobile' || b.hide === 'desktop' ? b.hide : undefined;
    if (ctx.edit) return h('div', { key, 'data-bp': path, 'data-bt': b.t, 'data-hide': hide, style: { display: 'contents' } }, [node]);
    if (hide) return h('div', { key, class: cn('contents', hide === 'mobile' ? 'max-md:hidden' : 'md:hidden') }, [node]);
    return node;
}

function SlidesSection(b, ctx, path, child) {
    const kids = b.c ?? [];
    const rowAt = kids.findIndex((c) => c?.t === 'row');
    const row = rowAt >= 0 ? kids[rowAt] : null;
    const intro = kids.map((c, i) => (i === rowAt ? null : render(c, i, child(false)))).filter(Boolean);
    const slides = (row?.c ?? []).map((c, i) => {
        const inner = c?.t === 'col' ? (c.c ?? []).map((x, j) => render(x, j, child(false, `${path}.${rowAt}.${i}.`))) : [render(c, i, child(false, `${path}.${rowAt}.`))];
        return h('div', { key: i, class: 'h-full bg-cover bg-center', style: c?.t === 'col' ? { ...boxCss(c.s), textAlign: c.align ?? undefined } : undefined }, inner);
    });
    return h('section', { 'data-fx': 'slides', class: 'relative w-full bg-cover bg-center', style: { ...boxCss(b.s, { padX: false }), textAlign: b.align ?? undefined } }, [
        h(ScrollSlides, { intro: intro.length ? intro : null, slides, edit: ctx.edit }),
    ]);
}

function renderBlock(b, key, ctx, path) {
    const child = (inPost, at = `${path}.`) => ({ ...ctx, inPost, at, gapTotal: undefined });
    switch (b.t) {
        case 'section': {
            if (b.fx === 'slides') return SlidesSection(b, ctx, path, child);
            const ov = overlayCss(b.s?.overlay);
            const inner = b.inner ?? (b.boxed ? 'boxed' : 'full');
            const minH = typeof b.minH === 'number' && b.minH > 0 ? b.minH : 0;
            const flex = !!minH || !!b.vAlign;
            return h(
                'section',
                {
                    key,
                    'data-fx': b.fx && b.fx !== 'auto' ? b.fx : undefined,
                    class: cn('relative w-full bg-cover bg-center', flex && 'flex flex-col', b.vAlign === 'center' && 'justify-center', b.vAlign === 'end' && 'justify-end'),
                    style: {
                        ...boxCss(b.s, { padX: false }),
                        ...(minH ? { minHeight: `clamp(${Math.round(minH * 0.6)}px, ${((minH / 1366) * 100).toFixed(2)}vw, ${minH}px)` } : {}),
                        textAlign: b.align ?? undefined,
                    },
                },
                [
                    ov && h('div', { 'aria-hidden': 'true', class: 'pointer-events-none absolute inset-0', style: ov }),
                    h(
                        'div',
                        {
                            class: cn(
                                'relative',
                                inner !== 'edge' && 'px-4 sm:px-5',
                                inner === 'boxed' ? 'mx-auto max-w-[1232px] lg:px-0' : inner === 'narrow' ? 'mx-auto max-w-[800px]' : 'w-full',
                                flex && 'w-full',
                                b.pull && 'z-10',
                            ),
                            style: b.pull ? { marginTop: `clamp(${b.pull}px, ${((b.pull / 1366) * 100).toFixed(2)}vw, ${Math.round(b.pull * 0.4)}px)` } : undefined,
                        },
                        (b.c ?? []).map((c, i) => render(c, i, child(false))),
                    ),
                ],
            );
        }
        case 'row': {
            const kids = b.c ?? [];
            const gap = typeof b.colGap === 'number' && b.colGap > 0 ? b.colGap : 0;
            const cols = kids.filter((c) => c?.t === 'col').length;
            return h(
                'div',
                {
                    key,
                    'data-row': '',
                    class: cn('flex w-full flex-wrap', ctx.inPost && 'mx-auto max-w-[1232px]', b.reverseMobile && 'max-md:flex-col-reverse'),
                    style: { ...boxCss(b.s), justifyContent: b.justify, alignItems: b.items === 'normal' ? undefined : b.items, ...(gap ? { gap: `${gap}px` } : {}) },
                },
                kids.map((c, i) => render(c, i, { ...child(ctx.inPost), gapTotal: gap && cols > 1 ? gap * (cols - 1) : undefined })),
            );
        }
        case 'col': {
            const s = boxCss(b.s);
            return h(
                'div',
                {
                    key,
                    'data-col': '',
                    class: cn('flex w-full min-w-0 flex-col md:max-w-[var(--w)] md:basis-[var(--w)]', b.v === 'center' && 'justify-center', b.v === 'end' && 'justify-end'),
                    style: {
                        '--w': ctx.gapTotal ? `calc(${b.w}% - ${Math.round(ctx.gapTotal * b.w) / 100}px)` : `${b.w}%`,
                        '--wp-justify': justifyFor(b.align),
                        padding: px(b.pad ?? 12),
                        textAlign: b.align ?? undefined,
                    },
                },
                [
                    h(
                        'div',
                        { class: cn('bg-cover bg-center', (s.backgroundColor || s.border || s.backgroundImage || s.boxShadow) && 'h-full'), style: s },
                        (b.c ?? []).map((c, i) => render(c, i, child(false))),
                    ),
                ],
            );
        }
        case 'h': {
            const tag = `h${Math.min(6, Math.max(1, b.l || 2))}`;
            const html = String(b.html ?? '').replace(/<a [^>]*><\/a>/g, '');
            const ownLink = /<a\s[^>]*>\s*[^<\s]/.test(html);
            const id = b.id && !html.includes(`id="${b.id}"`) ? b.id : undefined;
            const el = Html(tag, html, cn('wp-inline mb-4 scroll-mt-6', narrow(ctx)), { ...textCss(b.s), ...sp(b) }, id);
            return b.href && !ownLink ? link({ key, href: b.href, class: 'block transition-opacity hover:opacity-80' }, [el]) : el;
        }
        case 'p':
            return Html('p', b.html ?? '', cn('wp-inline mb-4', narrow(ctx)), { ...textCss(b.s), ...sp(b) });
        case 'list':
            return Html('div', b.html ?? '', cn('wp-inline wp-list mb-4', narrow(ctx)), { ...textCss(b.s), ...sp(b) });
        case 'rich':
            return Html('div', b.html ?? '', cn('wp-inline wp-list wp-rich mb-4', narrow(ctx)), { ...textCss(b.s), ...sp(b) });
        case 'iconlist':
            return h(
                'ul',
                { key, class: cn('mb-4 space-y-2', narrow(ctx)), style: { ...textCss(b.s), ...sp(b) } },
                (b.items ?? []).map((it, i) => {
                    const span = h('span', { class: 'wp-inline', innerHTML: wpHtml(it.html) });
                    return h('li', { key: i, class: 'flex items-start gap-2' }, [
                        h('span', { 'aria-hidden': 'true', class: 'mt-2 size-1.5 shrink-0 rounded-full bg-current' }),
                        it.href ? link({ href: it.href, class: 'hover:underline' }, [span]) : span,
                    ]);
                }),
            );
        case 'img': {
            const align = b.align === 'center' ? 'items-center' : b.align === 'right' ? 'items-end' : 'items-start';
            if (!b.src) {
                if (!ctx.edit) return null;
                const pw = b.full ? undefined : (b.dw ?? b.w ?? 800);
                return h('div', { key, class: cn('flex', b.align === 'center' ? 'justify-center' : b.align === 'right' ? 'justify-end' : 'justify-start', narrow(ctx)), style: sp(b) }, [
                    EditPlaceholder('Choose an image', { maxWidth: px(pw), ...(b.fixedH ? { height: px(b.fixedH) } : { aspectRatio: `${b.w ?? 4} / ${b.h ?? 3}` }), borderRadius: b.radius }, 'w-full'),
                ]);
            }
            const w = b.w ?? b.dw ?? 800;
            const hh = b.h ?? Math.round((w * 3) / 4);
            const display = b.dw ?? w;
            const img = h('img', {
                src: media(b.src),
                alt: b.alt ?? '',
                width: w,
                height: hh,
                loading: 'lazy',
                decoding: 'async',
                class: cn('block h-auto max-w-full', b.fixedH && !b.square && 'w-full object-cover', b.square && 'aspect-square object-cover'),
                style: {
                    width: b.square ? px(display) : b.fixedH || b.full ? '100%' : px(display),
                    height: b.square ? 'auto' : b.fixedH ? px(b.fixedH) : undefined,
                    borderRadius: b.radius,
                    boxShadow: b.shadow,
                    border: b.border,
                    objectFit: b.fit ?? undefined,
                },
            });
            return h('figure', { key, class: cn('mb-4 flex flex-col', align, narrow(ctx)), style: sp(b) }, [
                b.href ? link({ href: b.href, target: b.target, class: 'block max-w-full' }, [img]) : img,
                b.cap ? Html('span', b.cap, 'wp-inline mt-2 block text-center text-sm text-[#666]') : null,
            ]);
        }
        case 'video':
            if (!b.src) return ctx.edit ? EditPlaceholder('Choose a video', { ...sp(b), maxWidth: px(b.dw) }, cn('aspect-video w-full', narrow(ctx))) : null;
            return h('div', { key, class: cn('mb-4', narrow(ctx)), style: sp(b) }, [
                h('video', {
                    src: media(b.src),
                    poster: media(b.poster),
                    controls: b.controls ?? !b.autoplay,
                    autoplay: b.autoplay,
                    loop: b.loop,
                    muted: b.muted ?? b.autoplay,
                    playsinline: true,
                    preload: 'metadata',
                    class: 'mx-auto block h-auto w-full object-contain',
                    style: b.dw && b.dh ? { maxWidth: px(b.dw), aspectRatio: `${b.dw} / ${b.dh}` } : undefined,
                }),
            ]);
        case 'embed':
            if (ctx.edit && !/^https:\/\/\S+\.\S+/.test(b.src ?? '')) return EditPlaceholder('Paste a YouTube / Vimeo link in the settings', { ...sp(b), maxWidth: px(b.w) }, cn('mx-auto aspect-video w-full', narrow(ctx)));
            return Embed(b.src, b.w, b.h, narrow(ctx), sp(b));
        case 'buttons':
            return h(
                'div',
                {
                    key,
                    class: cn('mb-4 flex flex-wrap gap-3', narrow(ctx)),
                    style: { justifyContent: b.align && !['normal', 'flex-start', 'start'].includes(b.align) ? b.align : 'var(--wp-justify, flex-start)', ...sp(b) },
                },
                (b.items ?? []).map((it, i) => {
                    const s = it.s ?? {};
                    return link(
                        {
                            key: i,
                            href: it.href,
                            target: it.target,
                            class: cn(
                                'inline-flex items-center justify-center transition-opacity hover:opacity-85',
                                !b.link && !s.backgroundColor && !s.border && 'rounded-[4px] bg-[#0d0d0d] px-6 py-3 text-white',
                                b.link && 'underline-offset-4 hover:underline',
                            ),
                            style: { ...textCss(s), backgroundColor: s.backgroundColor, border: s.border, borderRadius: s.borderRadius, padding: s.padding, textDecoration: s.textDecoration },
                        },
                        [
                            it.icon && !it.iconAfter ? Svg(it.icon, 'mr-2') : null,
                            h('span', { class: 'wp-inline', innerHTML: wpHtml(it.label) }),
                            it.icon && it.iconAfter ? Svg(it.icon, 'ml-2') : null,
                        ],
                    );
                }),
            );
        case 'hr': {
            if (b.icon) {
                const line = () => h('span', { 'aria-hidden': 'true', class: 'h-0 flex-1', style: { borderTop: `${b.thick ?? 1}px solid ${b.color ?? '#ddd'}` } });
                return h('div', { key, class: cn('mx-auto my-4 flex items-center', narrow(ctx)), style: { width: `${b.widthPct ?? 100}%`, gap: px(b.gap ?? 10), ...sp(b) } }, [line(), Svg(b.icon), line()]);
            }
            return h('hr', {
                key,
                class: cn('mx-auto my-6 border-0', narrow(ctx)),
                style: { borderTop: `${b.thick ?? 1}px solid ${b.color ?? '#ddd'}`, width: b.widthPct ? `${b.widthPct}%` : undefined, maxWidth: b.width && !b.width.endsWith('%') ? b.width : undefined, ...sp(b) },
            });
        }
        case 'icon': {
            const icon = h('span', { class: 'inline-grid place-items-center', style: { ...b.box, color: b.color } }, [Svg(b)]);
            return h(
                'div',
                { key, class: cn('flex', b.align === 'left' ? 'justify-start' : b.align === 'right' ? 'justify-end' : 'justify-center', narrow(ctx)), style: { marginBottom: px(b.mb ?? 10) } },
                [b.href ? link({ href: b.href, class: 'transition-opacity hover:opacity-80' }, [icon]) : icon],
            );
        }
        case 'space':
            return h('div', { key, 'aria-hidden': 'true', style: { height: `clamp(${Math.round(b.h * 0.5)}px, ${((b.h / 1366) * 100).toFixed(2)}vw, ${b.h}px)` } });
        case 'code':
            return h('pre', { key, class: cn('mb-4 overflow-x-auto rounded-md bg-[#f4f4f4] p-4 text-sm whitespace-pre-wrap', narrow(ctx)), style: sp(b) }, b.text);
        case 'table':
            return h('div', { key, class: cn('mb-4 overflow-x-auto', narrow(ctx)), style: sp(b) }, [
                h('table', { class: 'w-full border-collapse text-left text-[15px]' }, [
                    h(
                        'tbody',
                        (b.rows ?? []).map((r, i) =>
                            h(
                                'tr',
                                { key: i, class: 'border-b border-[#e5e5e5]' },
                                r.map((c, j) => h(c.h ? 'th' : 'td', { key: j, class: c.h ? 'p-2 font-semibold' : 'p-2', innerHTML: wpHtml(c.html) })),
                            ),
                        ),
                    ),
                ]),
            ]);
        case 'gallery':
            if (ctx.edit && !b.items?.length) return EditPlaceholder('Gallery: add images in the settings', undefined, 'mx-auto h-40 w-full max-w-[840px]');
            return h(WpGallery, { key, items: b.items ?? [], search: !!b.search, template: b.template ?? '', cols: b.cols ?? 4, itemW: b.itemW });
        case 'faq':
            return h(
                'div',
                { key, class: 'mx-auto mb-6 w-full', style: { maxWidth: px(b.width ?? 840) } },
                (b.items ?? []).map((it, i) =>
                    h('details', { key: i, name: `faq-${path}`, class: 'group/faq my-[5px] overflow-hidden rounded-[5px] border border-[#ccc]' }, [
                        h(
                            'summary',
                            {
                                class: 'flex cursor-pointer list-none items-center justify-between gap-3 bg-[#f8f8f8] p-2.5 tracking-normal [&::-webkit-details-marker]:hidden',
                                style: { fontSize: `clamp(17px, ${(((it.qSize ?? 25) / 1366) * 100).toFixed(2)}vw, ${it.qSize ?? 25}px)` },
                            },
                            [
                                it.img?.src ? h('img', { src: media(it.img.src), alt: it.img.alt ?? '', width: 240, height: 240, loading: 'lazy', class: 'size-[clamp(96px,17.5vw,240px)] shrink-0 object-cover' }) : null,
                                h('span', { class: 'text-right' }, it.q),
                            ],
                        ),
                        h(
                            'div',
                            { class: 'wp-faq-answer bg-[#cccccc] bg-cover bg-center p-[15px] tracking-normal', style: it.bg ? { backgroundImage: `url("/spa/site/wp-content/faq/${it.bg}.png")` } : undefined },
                            (it.c ?? []).map((c, j) => render(c, j, child(false, `${path}.${i}.`))),
                        ),
                    ]),
                ),
            );
        case 'carousel':
            return h(WpCarousel, { key, items: b.items ?? [], autoplay: b.autoplay ?? true });
        case 'posts':
            return h(
                'div',
                { key, class: 'flex flex-wrap' },
                (b.items ?? []).map((p, i) =>
                    h('div', { key: i, class: 'w-full p-2 md:w-[var(--pw)]', style: { '--pw': p.w ? `${p.w}px` : '33.333%' } }, [
                        h('article', { class: 'bg-white p-[15px] text-left' }, [
                            p.img?.src
                                ? link({ href: p.href, class: 'block' }, [
                                      h('img', { src: media(p.img.src), alt: p.img.alt ?? '', width: p.img.w ?? 600, height: p.img.h ?? 450, loading: 'lazy', class: 'w-full object-cover', style: { aspectRatio: p.imgRatio ?? '4/3' } }),
                                  ])
                                : p.imgMissing
                                  ? link({ href: p.href, class: 'block w-full', 'aria-label': p.title }, [
                                        h('span', { class: 'block w-full', style: { aspectRatio: p.imgRatio ?? '4/3', backgroundColor: p.imgBg ?? 'rgb(204, 204, 204)' } }),
                                    ])
                                  : null,
                            p.category || p.meta?.length
                                ? h('div', { class: 'mt-px' }, [
                                      p.category
                                          ? h('span', { class: 'inline-flex items-center pr-2.5 text-[13px] leading-[18.2px] font-normal text-[#323232]' }, [
                                                p.category,
                                                h('span', { 'aria-hidden': 'true', class: 'ml-2.5 inline-block size-[5px] rounded-full bg-[#3f3f3f]' }),
                                            ])
                                          : null,
                                      ...(p.meta ?? []).map((m, j) => link({ key: j, href: p.href, class: 'block text-[13px] leading-[19.5px] font-semibold text-[#656565] hover:underline' }, [m])),
                                  ])
                                : null,
                            h(
                                'h4',
                                {
                                    class: 'mt-0.5 [overflow-wrap:anywhere] text-[#0d0d0d]',
                                    style: { fontFamily: wpFont(p.ts?.fontFamily ?? 'Yeseva One'), fontSize: fluid(p.ts?.fontSize ?? '22.4px', 0.8), lineHeight: 1.4 },
                                },
                                [p.href ? link({ href: p.href }, [p.title]) : p.title],
                            ),
                            p.excerpt ? h('p', { class: 'mt-2 text-[15px]' }, p.excerpt) : null,
                            h('hr', { class: 'mt-2.5 border-0 border-b border-[rgba(13,13,13,0.2)]' }),
                        ]),
                    ]),
                ),
            );
        case 'widget':
            if (b.action?.replace(/\/+$/, '') === '/jokes') return h(WpJokeForm, { key });
            return h(WpWidget, { key, kind: b.kind, class: narrow(ctx) });
        default:
            return null;
    }
}

export default defineComponent({
    name: 'WpBlocks',
    props: { blocks: { type: Array, default: () => [] }, post: Boolean, edit: Boolean },
    setup(props) {
        return () => {
            const list = (props.blocks ?? []).map((b, i) => render(b, i, { inPost: props.post, edit: props.edit, at: '' }));
            if (!props.edit) return h(Fragment, list);
            const out = [];
            list.forEach((node, i) => {
                out.push(InsertHere(i));
                out.push(h(Fragment, { key: `b-${i}` }, [node]));
            });
            out.push(InsertHere(list.length));
            return h(Fragment, out);
        };
    },
});
