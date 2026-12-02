// Header & footer settings (Admin › Site pages › Header & footer), tattoome-next components/wp/chrome.tsx.
// Until an admin saves them the website uses DEFAULT_CHROME: the tattoome.net menu, top bar and footer.
import site from './site.json';

export const COMPANY = { name: 'TattooMe', address: '623 W PCH, Long Beach, CA 90806', email: 'info@tattoome.net', phone: '951-415-5054' };
export const LEGAL_FOOTER_LINKS = [
    ['Privacy Policy', '/privacy-policy-3'],
    ['Terms', '/privacy-policy-3'],
    ['Your Privacy Choices', '/privacy-choices'],
    ['Deposit Policy', '/deposit-policy'],
    ['Contact', '/contact-us'],
];
export const FOOTER_PART_PATH = 'site-footer';
export const CONTACT_ICONS = ['map', 'phone', 'mail', 'clock', 'globe', 'user', 'none'];
export const SOCIAL_PLATFORMS = ['facebook', 'instagram', 'youtube', 'tiktok', 'whatsapp', 'website', 'profile', 'email'];

export const THEME_DEFAULTS = {
    preset: 'original',
    design: 'noir',
    sectionGradient: true,
    gradientFrom: '',
    gradientTo: '',
    accentColor: '',
    heroEyebrow: 'The Ultimate Tattoo Community',
    cta1Label: 'Find an Artist',
    cta1Href: '/artist-locator',
    cta2Label: 'Explore Styles',
    cta2Href: '/styles',
    ctaBandTitle: 'Your next piece starts here.',
    ctaBandText: 'Find licensed artists near you, explore every style and book with confidence.',
    marquee: 'Blackwork, Fine Line, Japanese, Realism, Traditional, Neo-Traditional, Lettering, Dotwork, Watercolor, Tribal',
    titleFont: 'Yeseva One',
    bannerFont: 'Yeseva One',
    headingFont: 'Yeseva One',
    bodyFont: 'Josefin Sans',
    uiFont: 'Mulish',
    accentFont: 'Yeseva One',
    animations: true,
    animStyle: 'fade-up',
    parallax: true,
    finish: 'matte',
    grain: 5,
};

const HEADER_DEFAULTS = {
    logoType: 'text', logoText: '', logoImage: '', footerLogoImage: '', logoHeight: 40, logoFont: '', logoSize: 24, logoColor: '',
    layout: 'spread', background: 'transparent', bgColor: '', sticky: false, color: '', hoverColor: '', fontFamily: '', fontSize: 16,
    fontWeight: '400', uppercase: false, underline: true, dropBg: '', dropColor: '', dropHoverBg: '', dropHoverColor: '',
    button: { show: false, label: 'Book now', href: '/artist-locator', newTab: false, bg: '', color: '' },
    menu: [],
};
const FOOTER_DEFAULTS = {
    mode: 'standard', bg: '', color: '', linkColor: '', showLogo: true, tagline: '', showSocial: true, links: 'main', customLinks: [],
    copyright: '© {year} {site}. All rights reserved.', showAddress: true,
};
const TOPBAR_DEFAULTS = { show: true, showOnPhones: false, bg: '', color: '', items: [], showSocial: true };

const link = (x) => ({ newTab: false, ...x });
/** Fills the schema defaults into a (partial) chrome object, like zod's parse in the reference. */
export function withDefaults(c) {
    const h = c?.header ?? {};
    return {
        header: {
            ...HEADER_DEFAULTS,
            ...h,
            button: { ...HEADER_DEFAULTS.button, ...(h.button ?? {}) },
            menu: (h.menu ?? []).map((m) => ({ ...link(m), children: (m.children ?? []).map(link) })),
        },
        topBar: { ...TOPBAR_DEFAULTS, ...(c?.topBar ?? {}), items: (c?.topBar?.items ?? []).map((i) => ({ icon: 'none', href: '', ...i })) },
        social: c?.social ?? [],
        theme: { ...THEME_DEFAULTS, ...(c?.theme ?? {}) },
        footer: { ...FOOTER_DEFAULTS, ...(c?.footer ?? {}), customLinks: (c?.footer?.customLinks ?? []).map(link) },
    };
}

let n = 0;
const nid = (p) => `${p}${++n}`;

export const DEFAULT_CHROME = withDefaults({
    header: {
        // The TattooMe wordmark: white over the dark header, dark on the white footer.
        logoType: 'image',
        logoImage: '/spa/site/logo-paper.png',
        footerLogoImage: '/spa/site/logo-ink.png',
        logoHeight: 30,
        logoText: 'TattooMe',
        logoFont: '',
        logoSize: 26,
        logoColor: '#ffffff',
        color: 'rgba(255, 255, 255, 0.8)',
        hoverColor: '#ffffff',
        fontFamily: '',
        fontSize: 15,
        fontWeight: '600',
        uppercase: true,
        button: { show: true, label: 'Find an Artist', href: '/artist-locator' },
        bgColor: '#111111',
        menu: site.menu.map((m) => ({
            id: nid('m'),
            label: m.label,
            href: m.href ?? '',
            children: (m.children ?? []).map((c) => ({ id: nid('m'), label: c.label, href: c.href ?? '' })),
        })),
    },
    topBar: {
        bg: '#000000',
        color: 'rgba(255, 255, 255, 0.9)',
        items: [
            { id: 't1', icon: 'map', text: '623 W PCH, Long Beach, CA 90806' },
            { id: 't2', icon: 'phone', text: '951-415-5054' },
            { id: 't3', icon: 'mail', text: 'info@tattoome.net' },
        ],
    },
    social: [
        { id: 's1', platform: 'facebook', href: 'https://www.facebook.com/profile.php?id=61573123924891' },
        { id: 's2', platform: 'instagram', href: 'https://www.instagram.com/tattoome_app/' },
        { id: 's3', platform: 'youtube', href: 'https://www.youtube.com/@TattooMeApp' },
        { id: 's4', platform: 'tiktok', href: 'https://www.tiktok.com/@tattoome_app' },
        { id: 's5', platform: 'profile', href: 'https://artists.tattoome.net/' },
    ],
    footer: { bg: '#ffffff', color: '#3f3f3f', linkColor: '#000000' },
});

/** Saved settings (from the API, already validated) on top of the defaults. */
export const resolveChrome = (raw) => (raw && typeof raw === 'object' && raw.header ? withDefaults(raw) : DEFAULT_CHROME);

/** Header menu in the shape the nav bar draws. */
export const navItems = (c) =>
    c.header.menu.map((m) => ({ label: m.label, href: m.href, newTab: m.newTab, children: m.children.map((x) => ({ label: x.label, href: x.href, newTab: x.newTab })) }));

export const SOCIAL_LABEL = { facebook: 'Facebook', instagram: 'Instagram', youtube: 'YouTube', tiktok: 'TikTok', whatsapp: 'WhatsApp', website: 'Website', profile: 'Sign in', email: 'Email' };
export const CONTACT_ICON_LABEL = { map: 'Map pin', phone: 'Phone', mail: 'Email', clock: 'Clock', globe: 'Globe', user: 'Person', none: 'No icon' };

/** Link for a top-bar item without its own link: phone → tel:, email → mailto:, address → map. */
export const contactHref = (t) => (/@/.test(t) ? `mailto:${t}` : /^[\d\s()+-]{7,}$/.test(t) ? `tel:${t.replace(/[^\d+]/g, '')}` : `https://maps.google.com/?q=${encodeURIComponent(t)}`);

/** "© {year} {site}. All rights reserved." */
export const fillCopyright = (text, year, siteName) => text.replaceAll('{year}', year).replaceAll('{site}', siteName);

// SVG icons of the tattoome.net top bar and social links (Font Awesome 4 shapes the WordPress theme used).
export const WP_SVG = {
    map: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1049.8953 1896.0833"><path d="M768 640q0-106-75-181t-181-75-181 75-75 181 75 181 181 75 181-75 75-181zm256 0q0 109-33 179l-364 774q-16 33-47.5 52t-67.5 19-67.5-19-46.5-52L33 819Q0 749 0 640q0-212 150-362t362-150 362 150 150 362z"></path></svg>',
    phone: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1536 1896.0833"><path d="M1280 1193q0-11-2-16t-18-16.5-40.5-25-47.5-26.5-45.5-25-28.5-15q-5-3-19-13t-25-15-21-5q-15 0-36.5 20.5t-39.5 45-38.5 45T885 1167q-7 0-16.5-3.5T853 1157t-17-9.5-14-8.5q-99-55-170-126.5T525 842q-2-3-8.5-14t-9.5-17-6.5-15.5T497 779q0-13 20.5-33.5t45-38.5 45-39.5T628 631q0-10-5-21t-15-25-13-19q-3-6-15-28.5T555 492t-26.5-47.5-25-40.5-16.5-18-16-2q-48 0-101 22-46 21-80 94.5T256 631q0 16 2.5 34t5 30.5 9 33 10 29.5 12.5 33 11 30q60 164 216.5 320.5T843 1358q6 2 30 11t33 12.5 29.5 10 33 9 30.5 5 34 2.5q57 0 130.5-34t94.5-80q22-53 22-101zm256-777v960q0 119-84.5 203.5T1248 1664H288q-119 0-203.5-84.5T0 1376V416q0-119 84.5-203.5T288 128h960q119 0 203.5 84.5T1536 416z"></path></svg>',
    mail: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1792 1896.0833"><path d="M1792 710v794q0 66-47 113t-113 47H160q-66 0-113-47T0 1504V710q44 49 101 87 362 246 497 345 57 42 92.5 65.5t94.5 48 110 24.5h2q51 0 110-24.5t94.5-48 92.5-65.5q170-123 498-345 57-39 100-87zm0-294q0 79-49 151t-122 123q-376 261-468 325-10 7-42.5 30.5t-54 38-52 32.5-57.5 27-50 9h-2q-23 0-50-9t-57.5-27-52-32.5-54-38T639 1015q-91-64-262-182.5T172 690q-62-42-117-115.5T0 438q0-78 41.5-130T160 256h1472q65 0 112.5 47t47.5 113z"></path></svg>',
    facebook: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1536 1896.0833"><path d="M1248 128q119 0 203.5 84.5T1536 416v960q0 119-84.5 203.5T1248 1664h-188v-595h199l30-232h-229V689q0-56 23.5-84t91.5-28l122-1V369q-63-9-178-9-136 0-217.5 80T820 666v171H620v232h200v595H288q-119 0-203.5-84.5T0 1376V416q0-119 84.5-203.5T288 128h960z"></path></svg>',
    instagram: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1536 1896.0833"><path d="M1024 896q0-106-75-181t-181-75-181 75-75 181 75 181 181 75 181-75 75-181zm138 0q0 164-115 279t-279 115-279-115-115-279 115-279 279-115 279 115 115 279zm108-410q0 38-27 65t-65 27-65-27-27-65 27-65 65-27 65 27 27 65zM768 266q-7 0-76.5-.5t-105.5 0-96.5 3-103 10T315 297q-50 20-88 58t-58 88q-11 29-18.5 71.5t-10 103-3 96.5 0 105.5.5 76.5-.5 76.5 0 105.5 3 96.5 10 103T169 1349q20 50 58 88t88 58q29 11 71.5 18.5t103 10 96.5 3 105.5 0 76.5-.5 76.5.5 105.5 0 96.5-3 103-10 71.5-18.5q50-20 88-58t58-88q11-29 18.5-71.5t10-103 3-96.5 0-105.5-.5-76.5.5-76.5 0-105.5-3-96.5-10-103T1367 443q-20-50-58-88t-88-58q-29-11-71.5-18.5t-103-10-96.5-3-105.5 0-76.5.5zm768 630q0 229-5 317-10 208-124 322t-322 124q-88 5-317 5t-317-5q-208-10-322-124T5 1213q-5-88-5-317t5-317q10-208 124-322t322-124q88-5 317-5t317 5q208 10 322 124t124 322q5 88 5 317z"></path></svg>',
    youtube: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1536 1896.0833"><path d="M919 1303v-157q0-50-29-50-17 0-33 16v224q16 16 33 16 29 0 29-49zm184-122h66v-34q0-51-33-51t-33 51v34zM532 915v70h-80v423h-74V985h-78v-70h232zm201 126v367h-67v-40q-39 45-76 45-33 0-42-28-6-17-6-54v-290h66v270q0 24 1 26 1 15 15 15 20 0 42-31v-280h67zm252 111v146q0 52-7 73-12 42-53 42-35 0-68-41v36h-67V915h67v161q32-40 68-40 41 0 53 42 7 21 7 74zm251 129v9q0 29-2 43-3 22-15 40-27 40-80 40-52 0-81-38-21-27-21-86v-129q0-59 20-86 29-38 80-38t78 38q21 29 21 86v76h-133v65q0 51 34 51 24 0 30-26 0-1 .5-7t.5-16.5V1281h68zM785 457v156q0 51-32 51t-32-51V457q0-52 32-52t32 52zm533 713q0-177-19-260-10-44-43-73.5t-76-34.5q-136-15-412-15-275 0-411 15-44 5-76.5 34.5T238 910q-20 87-20 260 0 176 20 260 10 43 42.5 73t75.5 35q137 15 412 15t412-15q43-5 75.5-35t42.5-73q20-84 20-260zM563 519l90-296h-75l-51 195-53-195h-78q7 23 23 69l24 69q35 103 46 158v201h74V519zm289 81V470q0-58-21-87-29-38-78-38-51 0-78 38-21 29-21 87v130q0 58 21 87 27 38 78 38 49 0 78-38 21-27 21-87zm181 120h67V350h-67v283q-22 31-42 31-15 0-16-16-1-2-1-26V350h-67v293q0 37 6 55 11 27 43 27 36 0 77-45v40zm503-304v960q0 119-84.5 203.5T1248 1664H288q-119 0-203.5-84.5T0 1376V416q0-119 84.5-203.5T288 128h960q119 0 203.5 84.5T1536 416z"></path></svg>',
    tiktok: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512"><path d="M448,209.91a210.06,210.06,0,0,1-122.77-39.25V349.38A162.55,162.55,0,1,1,185,188.31V278.2a74.62,74.62,0,1,0,52.23,71.18V0l88,0a121.18,121.18,0,0,0,1.86,22.17h0A122.18,122.18,0,0,0,381,102.39a121.43,121.43,0,0,0,67,20.14Z"></path></svg>',
    profile: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1354.8114 1896.0833"><path d="M1280 1399q0 109-62.5 187t-150.5 78H213q-88 0-150.5-78T0 1399q0-85 8.5-160.5t31.5-152 58.5-131 94-89T327 832q131 128 313 128t313-128q76 0 134.5 34.5t94 89 58.5 131 31.5 152 8.5 160.5zm-256-887q0 159-112.5 271.5T640 896 368.5 783.5 256 512t112.5-271.5T640 128t271.5 112.5T1024 512z"></path></svg>',
};
