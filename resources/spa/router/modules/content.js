// Module: content (tutorials, conventions review, artist travel).
const TutorialsAdmin = () => import('@/pages/content/TutorialsAdminPage.vue');
const TutorialsLearn = () => import('@/pages/content/TutorialsLearnPage.vue');
const TutorialPlayer = () => import('@/pages/content/TutorialPlayerPage.vue');
const Conventions = () => import('@/pages/content/ConventionsPage.vue');
const ConventionDetail = () => import('@/pages/content/ConventionDetailPage.vue');
const ConventionEdit = () => import('@/pages/content/ConventionEditPage.vue');
const Travel = () => import('@/pages/content/TravelPage.vue');

export default {
    admin: [
        { path: 'tutorials', component: TutorialsAdmin, meta: { title: 'Tutorials' } },
        { path: 'conventions', component: Conventions, meta: { title: 'Conventions' } },
        { path: 'conventions/:id(\\d+)', component: ConventionDetail, props: true, meta: { title: 'Convention' } },
        { path: 'conventions/:id(\\d+)/edit', component: ConventionEdit, props: true, meta: { title: 'Edit convention' } },
    ],
    studio: [
        { path: 'tutorials', component: TutorialsLearn, meta: { title: 'Tutorials' } },
        { path: 'tutorials/:id', component: TutorialPlayer, props: true, meta: { title: 'Tutorial' } },
        { path: 'travel', component: Travel, meta: { title: 'Traveling' } },
    ],
};
