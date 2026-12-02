// Module: customer reviews. Artist (own) and admin; sales and the front desk never see them.
// The public /review/<token> page from the "How was your tattoo?" email uses the email-link layout.
const Reviews = () => import('@/pages/reviews/ReviewsPage.vue');
const ReviewPublic = () => import('@/pages/reviews/ReviewPublicPage.vue');
const LinkLayout = () => import('@/components/quotes/ConsentLayout.vue');

export default {
    admin: [{ path: 'reviews', component: Reviews, meta: { title: 'Reviews' } }],
    studio: [{ path: 'reviews', component: Reviews, meta: { title: 'Reviews', roles: ['ARTIST'] } }],
    top: [
        {
            path: '/review',
            component: LinkLayout,
            meta: { anyone: true },
            children: [{ path: ':token', component: ReviewPublic, props: true, meta: { title: 'Review your tattoo', anyone: true } }],
        },
    ],
};
