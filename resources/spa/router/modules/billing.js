import { auth } from '@/lib/auth';

// Module: billing (subscriptions, plans & features, subscription report, ACH, billing logs, retry link).
const AdminSubscriptions = () => import('@/pages/billing/AdminSubscriptionsPage.vue');
const AdminSubscriptionDetail = () => import('@/pages/billing/AdminSubscriptionDetailPage.vue');
const SubscriptionReport = () => import('@/pages/billing/SubscriptionReportPage.vue');
const Plans = () => import('@/pages/billing/PlansPage.vue');
const BillingLogs = () => import('@/pages/billing/BillingLogsPage.vue');
const StudioSubscription = () => import('@/pages/billing/StudioSubscriptionPage.vue');
const SalesSubscriptions = () => import('@/pages/billing/SalesSubscriptionsPage.vue');

export default {
    admin: [
        { path: 'subscriptions', component: AdminSubscriptions, meta: { title: 'Subscriptions' } },
        { path: 'subscriptions/:id(\\d+)', component: AdminSubscriptionDetail, props: true, meta: { title: 'Subscription' } },
        { path: 'subscription-report', component: SubscriptionReport, meta: { title: 'Subscription report' } },
        { path: 'plans', component: Plans, meta: { title: 'Plans & features' } },
        { path: 'billing-logs', component: BillingLogs, meta: { title: 'Billing logs' } },
        // Old SPA paths.
        { path: 'subscriptions/report', redirect: (to) => ({ path: '/admin/subscription-report', query: to.query }) },
        { path: 'artist-subscriptions', redirect: (to) => ({ path: '/admin/subscriptions', query: to.query }) },
        { path: 'plan-features', redirect: { path: '/admin/plans', query: { tab: 'features' } } },
    ],
    studio: [
        { path: 'subscription', component: StudioSubscription, meta: { title: 'Subscription & billing', roles: ['ARTIST'] } },
        // Sales: their artists' plans. Artists land on their own plan page.
        {
            path: 'subscriptions',
            component: SalesSubscriptions,
            meta: { title: 'Subscriptions', roles: ['ARTIST', 'SALES'] },
            beforeEnter: () => (auth.user?.role === 'ARTIST' ? '/studio/subscription' : true),
        },
    ],
    top: [
        { path: '/subscription/retry-payment/:token', component: () => import('@/pages/billing/RetryPaymentPage.vue'), meta: { title: 'Retry payment', anyone: true } },
        { path: '/billing/subscription', component: () => import('@/pages/billing/RoleRedirect.vue'), meta: { title: 'Subscription', anyone: true } },
    ],
};
