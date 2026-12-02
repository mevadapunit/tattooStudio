// Turns the computed styles recorded from the WordPress pages into inline styles (tattoome-next
// components/wp/style.ts). Fonts map to the --wp-* variables; big sizes and paddings shrink on phones.
import { media } from './links';

const FONT_VARS = {
    'Yeseva One': 'var(--wp-yeseva), serif',
    'Josefin Sans': 'var(--wp-josefin), sans-serif',
    Mulish: 'var(--wp-mulish), sans-serif',
    'Open Sans': 'var(--wp-opensans), sans-serif',
    Roboto: 'var(--wp-roboto), sans-serif',
    Syne: 'var(--wp-syne), sans-serif',
    Syncopate: 'var(--wp-syncopate), sans-serif',
    Poppins: 'var(--wp-poppins), sans-serif',
    'Carter One': 'var(--wp-carter), cursive',
    'Abril Fatface': 'var(--wp-abril), serif',
    'Orelega One': 'var(--wp-orelega), serif',
    Urbanist: 'var(--wp-urbanist), sans-serif',
    'Playfair Display': 'var(--wp-playfair), serif',
    'Pirata One': 'var(--wp-pirata), serif',
    UnifrakturMaguntia: 'var(--wp-unifraktur), serif',
    Manrope: 'var(--wp-manrope), sans-serif',
    Fraunces: 'var(--wp-fraunces), serif',
    Cinzel: 'var(--wp-cinzel), serif',
    'DM Serif Display': 'var(--wp-dmserif), serif',
    Chomsky: 'var(--wp-chomsky), serif',
    'Berkahi Blackletter': 'var(--wp-berkahi), serif',
    Killigrew: 'var(--wp-killigrew), serif',
    'Killigrew Stacatto': 'var(--wp-killigs), serif',
    Ahganirya: 'var(--wp-ahganirya), serif',
    'Biqaby Goku': 'var(--wp-biqaby), serif',
    'Riday Parcia': 'var(--wp-riday), serif',
    'Scribe Tales': 'var(--wp-scribe), serif',
    Obituary: 'var(--wp-obituary), serif',
    Bayone: 'var(--wp-bayone), serif',
    'Alter Bridge': 'var(--wp-alterbridge), serif',
    UnifrakturCook: 'var(--wp-unifcook), serif',
    Italiana: 'var(--wp-italiana), serif',
    'Cormorant Garamond': 'var(--wp-cormorant), serif',
    'Mrs Saint Delafield': 'var(--wp-delafield), cursive',
    'Grenze Gotisch': 'var(--wp-grenze), serif',
    'Great Vibes': 'var(--wp-greatvibes), cursive',
};
export const FONT_NAMES = Object.keys(FONT_VARS);
export const wpFont = (f) => (f ? (FONT_VARS[f] ?? `"${f}", sans-serif`) : undefined);

const px = (v) => (typeof v === 'string' && v.endsWith('px') ? parseFloat(v) : NaN);

/** 60px → clamp(36px, 4.45vw, 60px): the desktop size at 1366px wide, never below ~60% on phones. */
export function fluid(v, minRatio = 0.62, minPx = 0) {
    const n = px(v);
    if (!Number.isFinite(n)) return v;
    if (n <= 20) return v;
    const min = Math.max(minPx, Math.round(n * minRatio));
    return `clamp(${min}px, ${((n / 1366) * 100).toFixed(2)}vw, ${n}px)`;
}

const BOX_KEYS = ['backgroundColor', 'backgroundSize', 'backgroundPosition', 'border', 'borderRadius', 'boxShadow', 'color', 'minHeight'];
const TEXT_KEYS = ['color', 'fontWeight', 'fontStyle', 'letterSpacing', 'textAlign', 'textTransform', 'textShadow'];

export function textCss(s) {
    if (!s) return {};
    const out = {};
    for (const k of TEXT_KEYS) if (s[k]) out[k] = s[k];
    if (s.fontFamily) out.fontFamily = wpFont(s.fontFamily);
    if (s.fontSize) out.fontSize = fluid(s.fontSize);
    const fs = px(s.fontSize ?? '16px');
    const lh = px(s.lineHeight);
    if (Number.isFinite(lh) && Number.isFinite(fs) && fs > 0) out.lineHeight = String(Math.round((lh / fs) * 100) / 100);
    else if (s.lineHeight && s.lineHeight !== 'normal') out.lineHeight = s.lineHeight;
    return out;
}

export function boxCss(s, opts = {}) {
    if (!s) return {};
    const out = {};
    for (const k of BOX_KEYS) if (s[k]) out[k] = s[k];
    if (s.backgroundImage) out.backgroundImage = `url("${media(s.backgroundImage)}")`;
    if (s.backgroundGradient && !s.backgroundImage) out.backgroundImage = s.backgroundGradient;
    out.paddingTop = fluid(s.paddingTop, 0.4);
    out.paddingBottom = fluid(s.paddingBottom, 0.4);
    if (opts.padX !== false) {
        out.paddingLeft = fluid(s.paddingLeft, 0.5);
        out.paddingRight = fluid(s.paddingRight, 0.5);
    }
    if (s.minHeight && px(s.minHeight) > 0) out.minHeight = fluid(s.minHeight, 0.5);
    for (const k of Object.keys(out)) if (out[k] === undefined) delete out[k];
    return out;
}

/** "rgb(0, 0, 0)/0.6" → overlay style. */
export function overlayCss(o) {
    if (!o) return null;
    const [color, opacity] = o.split('/');
    return { backgroundColor: color, opacity: Number(opacity ?? 1) };
}
