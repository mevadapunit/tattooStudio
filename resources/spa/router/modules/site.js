// Module: site. The tattoome.net website (home, content pages, conventions) and Admin › Site pages.
const WpLayout = () => import('@/components/site/WpLayout.vue');
const ContentPage = () => import('@/pages/site/ContentPage.vue');
const ConventionsPage = () => import('@/pages/site/ConventionsPage.vue');
const SitePreview = () => import('@/pages/site/SitePreview.vue');
const AdminSitePages = () => import('@/pages/site/admin/SitePagesList.vue');
const AdminSitePageEditor = () => import('@/pages/site/admin/SitePageEditor.vue');
const AdminHeaderFooter = () => import('@/pages/site/admin/HeaderFooter.vue');
const open = { anyone: true };

export default {
    top: [
        {
            // `sensitive` ranks these above the shell's "/" redirect and other modules' same-path routes
            // (vue-router adds a bonus to case-sensitive paths), so / and /conventions are the website's.
            path: '/',
            component: WpLayout,
            sensitive: true,
            meta: open,
            children: [
                { path: '', name: 'site-home', component: ContentPage, props: { home: true }, sensitive: true, meta: { ...open, title: 'Find Your Inspiration' } },
                { path: 'conventions', component: ConventionsPage, sensitive: true, meta: { ...open, title: 'Tattoo Conventions' } },
                { path: 'site-preview', component: SitePreview, meta: { ...open, title: 'Page preview', sitePreview: true } },
                // Every other address: a page from Admin › Site pages, or the 404 page (static routes rank above this).
                { path: ':path(.*)+', name: 'site-page', component: ContentPage, meta: { ...open, title: 'TattooMe' } },
            ],
        },
    ],
    admin: [
        { path: 'site-pages', component: AdminSitePages, meta: { title: 'Site pages' } },
        { path: 'site-pages/header-footer', component: AdminHeaderFooter, meta: { title: 'Header & footer' } },
        { path: 'site-pages/:id(\\d+)', component: AdminSitePageEditor, props: true, meta: { title: 'Edit page' } },
    ],
};
