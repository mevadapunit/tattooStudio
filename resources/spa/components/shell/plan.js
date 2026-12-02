/** Plan gating for the artist panel (tattoome-next shell/plan-gate.tsx). */
export const UPGRADE_TO = '/studio/subscription';
export const PLAN_RESTRICTED_MESSAGE = 'This feature is not accessible in your current plan. If you want to use it, please upgrade your subscription plan.';

/** Artist pages locked on Limited Access. Comments is a tab inside Artworks and gates itself. */
const GATED_ROUTES = [
    { prefix: '/studio/payments', feature: 'payments', title: 'Payments' },
    { prefix: '/studio/customers', feature: 'customers', title: 'Customers' },
    { prefix: '/studio/expenses', feature: 'expenses', title: 'Expenses' },
    { prefix: '/studio/referrals', feature: 'referrals', title: 'Referrals' },
    { prefix: '/studio/banners', feature: 'banners', title: 'Banners' },
    { prefix: '/studio/carousel', feature: 'carousel', title: 'Carousel' },
    { prefix: '/studio/travel', feature: 'travel', title: 'Traveling' },
    { prefix: '/studio/social', feature: 'social', title: 'Meta posting' },
];
export const gatedRoute = (path) => GATED_ROUTES.find((r) => path === r.prefix || path.startsWith(`${r.prefix}/`)) ?? null;

/** Pages an artist may open before signing the license agreement (studio-shell.tsx PRE_AGREEMENT). */
export const PRE_AGREEMENT = ['/studio/agreement', '/studio/settings', '/studio/subscription', '/studio/notifications'];
