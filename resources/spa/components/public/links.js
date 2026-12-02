// Public site navigation (ported from tattoome-next components/site/site-links.ts).

export const MARKETING_URL = 'https://tattoome.net';

/** The marketing site's sections (Laravel front-layouts/top-navbar). */
export const MARKETING_LINKS = [
    ['Find Your Inspiration', MARKETING_URL],
    ['Ink Lover', `${MARKETING_URL}/ink-lover`],
    ['Community Forum', `${MARKETING_URL}/blog`],
    ['Tattoo Journey', `${MARKETING_URL}/faq`],
    ['Styles', `${MARKETING_URL}/styles`],
    ['Subjects', `${MARKETING_URL}/subjects`],
    ['Apprentice', `${MARKETING_URL}/scratchers-2`],
];

/** This app's own public pages (SPA routes). */
export const SITE_LINKS = [
    ['Find an artist', '/artist-profile'],
    ['Artist locator', '/artist-locator'],
    ['Travelling artists', '/artist-travelling'],
    ['Conventions', '/conventions'],
    ['Submit an event', '/convention-form'],
    ['Contact', '/contact-us'],
];

export const COMPANY = {
    address: '623 W PCH, Long Beach, CA 90806',
    email: 'info@tattoome.net',
    phone: '951-415-5054',
};

export const SOCIAL = [
    ['Instagram', 'https://www.instagram.com/tattoome_app/'],
    ['YouTube', 'https://www.youtube.com/@TattooMeApp'],
];

/** Where "Request a quote" leads: the customer quote form, through the customer sign-in for visitors. */
export function quoteHref(user, username, extra = {}) {
    const qs = new URLSearchParams({ artist: username, ...extra }).toString();
    const target = `/account/quotes/new?${qs}`;
    return user?.role === 'CUSTOMER' ? target : `/login?role=customer&next=${encodeURIComponent(target)}`;
}

/** Public profile path. */
export const profilePath = (username) => `/artist-details/${encodeURIComponent(username)}`;
