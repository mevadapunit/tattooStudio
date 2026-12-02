import { createRouter, createWebHistory } from 'vue-router';
import { toast } from 'vue-sonner';
import { auth, ROLE_HOME } from '@/lib/auth';
import { onUnauthenticated } from '@/lib/api';
import { TM } from '@/lib/utils';

const AuthLayout = () => import('@/layouts/AuthLayout.vue');
const PanelLayout = () => import('@/layouts/PanelLayout.vue');
const Dashboard = () => import('@/pages/panel/Dashboard.vue');

/**
 * Each module adds its pages in router/modules/<module>.js (default export):
 *   admin:   child routes of /admin    (ADMIN)
 *   studio:  child routes of /studio   (ARTIST and SALES; narrow with meta.roles, allow front desk with meta.studioAdmin)
 *   account: child routes of /account  (CUSTOMER)
 *   auth:    child routes of the sign-in layout (guests)
 *   top:     complete top-level routes (public site pages with their own layout, email-link pages)
 * Route meta: title, roles, studioAdmin, guest, anyone.
 */
const modules = Object.values(import.meta.glob('./modules/*.js', { eager: true })).map((m) => m.default ?? {});
const collect = (key) => modules.flatMap((m) => m[key] ?? []);

const routes = [
    ...collect('top'),
    {
        path: '/',
        component: AuthLayout,
        meta: { guest: true },
        children: [
            { path: 'sign-in', component: () => import('@/pages/auth/SignIn.vue'), meta: { title: 'Sign in' } },
            { path: 'login', component: () => import('@/pages/auth/Login.vue'), meta: { title: 'Sign in' } },
            { path: 'forgot-password', component: () => import('@/pages/auth/ForgotPassword.vue'), meta: { title: 'Forgot password' } },
            { path: 'reset-password', component: () => import('@/pages/auth/ResetPassword.vue'), meta: { title: 'Reset password', anyone: true } },
            ...collect('auth'),
        ],
    },
    {
        path: '/admin',
        component: PanelLayout,
        meta: { roles: ['ADMIN'] },
        children: [{ path: '', component: Dashboard, meta: { title: 'Dashboard' } }, ...collect('admin')],
    },
    {
        path: '/studio',
        component: PanelLayout,
        meta: { roles: ['ARTIST', 'SALES'] },
        children: [{ path: '', component: Dashboard, meta: { title: 'Dashboard', studioAdmin: true } }, ...collect('studio')],
    },
    {
        path: '/account',
        component: PanelLayout,
        meta: { roles: ['CUSTOMER'] },
        children: [{ path: '', component: Dashboard, meta: { title: 'Dashboard' } }, ...collect('account')],
    },
    { path: '/:pathMatch(.*)*', component: () => import('@/pages/NotFound.vue'), meta: { title: 'Page not found', anyone: true } },
];

export const router = createRouter({
    history: createWebHistory(TM.base || '/'),
    routes,
    scrollBehavior: (to, from, saved) => saved ?? (to.hash ? { el: to.hash } : to.path === from.path ? false : { top: 0 }),
});

router.beforeEach(async (to) => {
    await auth.load();
    // The deepest route that names roles decides (a /studio child may narrow ARTIST+SALES to one).
    const withRoles = [...to.matched].reverse().find((r) => r.meta.roles);
    const roles = withRoles?.meta.roles ?? [];
    const guest = to.matched.some((r) => r.meta.guest) && !to.meta.anyone;

    if (roles.length) {
        if (!auth.user) return { path: '/sign-in', query: { next: to.fullPath } };
        if (!roles.includes(auth.user.role)) return ROLE_HOME[auth.user.role];
        if (auth.user.studioAdmin && !to.meta.studioAdmin) {
            toast.info("That section isn't available for Studio Admin", { description: 'Sign in with the artist account to use it.' });
            return '/studio';
        }
    }
    if (guest && auth.user) return auth.home();
    return true;
});

router.afterEach((to) => {
    document.title = to.meta.title ? `${to.meta.title} · TattooMe` : 'TattooMe Studio';
});

// Session ended in another tab or expired: back to the sign-in screen.
onUnauthenticated(() => {
    auth.user = null;
    if (router.currentRoute.value.matched.some((r) => r.meta.roles)) {
        router.replace({ path: '/sign-in', query: { next: router.currentRoute.value.fullPath } });
    }
});
