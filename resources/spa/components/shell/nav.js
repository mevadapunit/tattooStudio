/** Root link matches only itself; others also match their sub-pages. */
export function isActive(path, to, root) {
    return to === root ? path === root : path === to || path.startsWith(`${to}/`);
}

/** Collapsed rail: one icon per titled section; falls back to the section's first item icon (app-shell.tsx). */
export const SECTION_ICON = {
    People: 'Users',
    'My artists': 'Users',
    Money: 'Wallet',
    Billing: 'CreditCard',
    Content: 'Images',
    Showcase: 'Images',
    Grow: 'Sprout',
    Inbound: 'Inbox',
    System: 'Wrench',
};

export const PANEL = {
    ADMIN: { label: 'Admin', tint: 'bg-primary text-primary-foreground' },
    ARTIST: { label: 'Artist studio', tint: 'bg-accent text-accent-foreground' },
    SALES: { label: 'Sales', tint: 'bg-success text-white' },
    STUDIO_ADMIN: { label: 'Front desk', tint: 'bg-warning text-black' },
    CUSTOMER: { label: 'My account', tint: 'bg-ink text-ink-foreground' },
};

export const panelKey = (user) => (user?.role === 'ARTIST' && user.studioAdmin ? 'STUDIO_ADMIN' : user?.role);
