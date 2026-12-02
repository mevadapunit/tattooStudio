// Module: showcase. Artworks / banners / carousel for admin (all), sales (their artists) and artists (own);
// Meta settings for artists.
const Artworks = () => import('@/pages/showcase/ArtworksPage.vue');
const Banners = () => import('@/pages/showcase/BannersPage.vue');
const Carousel = () => import('@/pages/showcase/CarouselPage.vue');
const Social = () => import('@/pages/showcase/SocialPage.vue');

const pages = [
    { path: 'artworks', component: Artworks, meta: { title: 'Artworks' } },
    { path: 'banners', component: Banners, meta: { title: 'Banners' } },
    { path: 'carousel', component: Carousel, meta: { title: 'Carousel' } },
];

export default {
    admin: pages,
    studio: [...pages, { path: 'social', component: Social, meta: { title: 'Meta/Social Media', roles: ['ARTIST'] } }],
};
