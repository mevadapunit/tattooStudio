import { BriefcaseBusiness, Palette, ShieldCheck, Store, UserRound } from 'lucide-vue-next';
import { TM } from './utils';

/** Login choices, in the order of the Laravel "Log In with" screen. */
export const ROLE_OPTIONS = [
    {
        slug: 'admin',
        title: 'Admin Login',
        description: 'Main account: artists, subscriptions, payments and content',
        icon: ShieldCheck,
        tint: 'bg-ink text-ink-foreground',
    },
    {
        slug: 'sales',
        title: 'Sales Login',
        description: 'Sales team: onboard and support your artists',
        icon: BriefcaseBusiness,
        tint: 'bg-accent-soft text-accent',
    },
    {
        slug: 'artist',
        title: 'Artist Login',
        description: 'Tattoo artists: bookings, quotes, payments and portfolio',
        icon: Palette,
        tint: 'bg-primary-soft text-primary',
        canReset: true,
        signup: { label: "Don't have an artist account?", cta: 'Request one', to: '/artist-signup' },
    },
    {
        slug: 'studio',
        title: 'Studio Admin Login',
        description: "Receptionist for an artist's studio: walk-ins and appointments",
        icon: Store,
        tint: 'bg-muted text-foreground',
        studioAdmin: true,
    },
    {
        slug: 'customer',
        title: 'Customer Login',
        description: 'Clients: your quotes, appointments and invoices',
        icon: UserRound,
        tint: 'bg-success-soft text-success',
        canReset: true,
        signup: { label: 'New to TattooMe?', cta: 'Create an account', to: '/register' },
    },
];

export const roleBySlug = (slug) => ROLE_OPTIONS.find((r) => r.slug === slug) ?? null;
