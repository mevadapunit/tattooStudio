// Module: customers (Admin › Customers, Studio › Customers / client profile, referrals, the public referral page).
const AdminCustomers = () => import('@/pages/customers/CustomersPage.vue');
const AdminCustomer = () => import('@/pages/customers/CustomerDetailPage.vue');
const StudioCustomers = () => import('@/pages/customers/StudioCustomersPage.vue');
const ClientProfile = () => import('@/pages/customers/ClientProfilePage.vue');
const AdminReferrals = () => import('@/components/customers/AdminReferrals.vue');
const ArtistReferrals = () => import('@/components/customers/ArtistReferrals.vue');
const PublicReferral = () => import('@/pages/customers/PublicReferralPage.vue');
const SiteLayout = () => import('@/components/public/SiteLayout.vue');

// Old email links (Blade /referral-accept/{token}, /referral-reject/{token}, success pages) → /referral/:token.
const toReferral = (reject = false) => (to) => ({ path: `/referral/${encodeURIComponent(to.params.token)}`, query: reject ? { action: 'reject' } : {} });

export default {
    admin: [
        { path: 'customers', component: AdminCustomers, meta: { title: 'Customers' } },
        { path: 'customers/:id(\\d+)', component: AdminCustomer, props: true, meta: { title: 'Customer' } },
        { path: 'referrals', component: AdminReferrals, meta: { title: 'Referrals' } },
    ],
    studio: [
        { path: 'customers', component: StudioCustomers, meta: { title: 'Customers', roles: ['ARTIST', 'SALES'] } },
        { path: 'customers/:id(\\d+)', component: ClientProfile, props: true, meta: { title: 'Client profile', roles: ['ARTIST', 'SALES'] } },
        { path: 'referrals', component: ArtistReferrals, meta: { title: 'Referrals', roles: ['ARTIST'] } },
    ],
    top: [
        {
            path: '/referral',
            component: SiteLayout,
            meta: { anyone: true },
            children: [{ path: ':token(.+)', component: PublicReferral, props: true, meta: { anyone: true, title: 'Your TattooMe referral' } }],
        },
        { path: '/referral-accept/:token(.+)', redirect: toReferral() },
        { path: '/referral-reject/:token(.+)', redirect: toReferral(true) },
        { path: '/referral-success/:token(.+)', redirect: toReferral() },
        { path: '/referral-rejected/:token(.+)', redirect: toReferral() },
    ],
};
