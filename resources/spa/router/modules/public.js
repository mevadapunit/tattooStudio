// Module: public. Website pages for visitors (no sign-in), in the public site layout, plus the admin inboxes
// of the public forms (Admin › Contact, Admin › Advertise).
const SiteLayout = () => import('@/components/public/SiteLayout.vue');
const AdvertiseHere = () => import('@/pages/public/AdvertiseHere.vue');
const AiArtwork = () => import('@/pages/public/AiArtwork.vue');
const AppSetupGuide = () => import('@/pages/public/AppSetupGuide.vue');
const ArtistDirectory = () => import('@/pages/public/ArtistDirectory.vue');
const ArtistLocator = () => import('@/pages/public/ArtistLocator.vue');
const ArtistProfile = () => import('@/pages/public/ArtistProfile.vue');
const ArtistWork = () => import('@/pages/public/ArtistWork.vue');
const CancellationPolicy = () => import('@/pages/public/CancellationPolicy.vue');
const ContactThankYou = () => import('@/pages/public/ContactThankYou.vue');
const ContactUs = () => import('@/pages/public/ContactUs.vue');
const ConventionForm = () => import('@/pages/public/ConventionForm.vue');
const ConventionDetail = () => import('@/pages/public/ConventionDetail.vue');
const ArtistTravelling = () => import('@/pages/public/ArtistTravelling.vue');
const ConventionThankYou = () => import('@/pages/public/ConventionThankYou.vue');
const ContactInbox = () => import('@/pages/inbox/ContactInboxPage.vue');
const AdvertiseInbox = () => import('@/pages/inbox/AdvertiseInboxPage.vue');
const open = { anyone: true };

export default {
    top: [
        {
            path: '/',
            component: SiteLayout,
            meta: open,
            children: [
                { path: 'artist-profile', component: ArtistDirectory, meta: { ...open, title: 'Find a tattoo artist' } },
                { path: 'a/:username', component: ArtistProfile, props: true, meta: { ...open, title: 'Artist' } },
                { path: 'a/:username/work', component: ArtistWork, props: true, meta: { ...open, title: 'Artwork' } },
                { path: 'artist-details/:username', redirect: (to) => `/a/${to.params.username}` },
                { path: 'artist-locator', component: ArtistLocator, meta: { ...open, title: 'Artist locator' } },
                { path: 'contact-us', component: ContactUs, meta: { ...open, title: 'Contact Us' } },
                { path: 'thankyou', component: ContactThankYou, meta: { ...open, title: 'Thank You' } },
                { path: 'advertise-here', component: AdvertiseHere, meta: { ...open, title: 'Advertise Here' } },
                { path: 'convention-form', component: ConventionForm, meta: { ...open, title: 'Submit Convention' } },
                { path: 'convention-thankyou', component: ConventionThankYou, meta: { ...open, title: 'Thank You' } },
                { path: 'convention-form/thank-you', redirect: '/convention-thankyou' },
                { path: 'convention/:id/:slug?', component: ConventionDetail, props: true, meta: { ...open, title: 'Convention' } },
                { path: 'artist-travelling', component: ArtistTravelling, meta: { ...open, title: 'Travelling artists' } },
                { path: 'ai-artwork/upload', component: AiArtwork, meta: { ...open, title: 'Tattoo Image Analyzer' } },
                { path: 'app-setup-guide', component: AppSetupGuide, meta: { ...open, title: 'App setup guide' } },
                { path: 'cancel-appointment-policy', component: CancellationPolicy, meta: { ...open, title: 'Cancellation Policy' } },
            ],
        },
    ],
    admin: [
        { path: 'contact', component: ContactInbox, meta: { title: 'Contact inbox', roles: ['ADMIN'] } },
        { path: 'advertise', component: AdvertiseInbox, meta: { title: 'Advertise requests', roles: ['ADMIN'] } },
    ],
};
