// Module: artistaccount. The signed-in artist's own profile, the license agreement and the
// account-hold page.
const Profile = () => import('@/pages/artistaccount/ProfilePage.vue');
const Agreement = () => import('@/pages/artistaccount/AgreementPage.vue');
const AccountBlocked = () => import('@/pages/artistaccount/AccountBlockedPage.vue');

export default {
    studio: [{ path: 'profile', component: Profile, meta: { title: 'Artist Profile', roles: ['ARTIST'] } }],
    // The agreement runs outside the panel shell, like the Blade page: an unverified artist can't use
    // the panel yet (its API calls answer 409 REDIRECT back here), so the shell would bounce them.
    top: [
        { path: '/studio/agreement', component: Agreement, meta: { title: 'License agreement', roles: ['ARTIST'] } },
        { path: '/account-blocked', component: AccountBlocked, meta: { title: 'Account on hold', anyone: true } },
    ],
};
