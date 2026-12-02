// Module: artists. Artist management (Admin; Sales under /studio, own artists only),
// artist report, artist requests and the sales team (Admin).
const Artists = () => import('@/pages/artists/ArtistsPage.vue');
const ArtistDetail = () => import('@/pages/artists/ArtistDetailPage.vue');
const ArtistForm = () => import('@/pages/artists/ArtistFormPage.vue');

const artistRoutes = (meta) => [
    { path: 'artists', component: Artists, meta: { ...meta, title: meta.roles ? 'My artists' : 'Artists' } },
    { path: 'artists/new', component: ArtistForm, meta: { ...meta, title: 'Add artist' } },
    { path: 'artists/:id', component: ArtistDetail, props: true, meta: { ...meta, title: 'Artist' } },
    { path: 'artists/:id/edit', component: ArtistForm, props: true, meta: { ...meta, title: 'Edit artist' } },
];

export default {
    admin: [
        ...artistRoutes({}),
        { path: 'artist-report', component: () => import('@/pages/artists/ArtistReportPage.vue'), meta: { title: 'Artist report' } },
        { path: 'artist-requests', component: () => import('@/pages/artists/ArtistRequestsPage.vue'), meta: { title: 'Artist requests' } },
        { path: 'sales', component: () => import('@/pages/artists/SalesPage.vue'), meta: { title: 'Sales team' } },
        // The reference adds sales users in a sheet on the list (?new=1); keep the old path working.
        { path: 'sales/new', redirect: { path: '/admin/sales', query: { new: '1' } } },
        { path: 'sales/:id', component: () => import('@/pages/artists/SalesDetailPage.vue'), props: true, meta: { title: 'Sales user' } },
    ],
    studio: artistRoutes({ roles: ['SALES'] }),
};
