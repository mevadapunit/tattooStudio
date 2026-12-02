// Module: auth. Sign-up, email verification, artist requests and two-step setup in the sign-in layout;
// Settings in every panel. /sign-in, /login, /forgot-password and /reset-password are in router/index.js.
const Register = () => import('@/pages/auth/Register.vue');
const VerifyEmail = () => import('@/pages/auth/VerifyEmail.vue');
const JoinAsArtist = () => import('@/pages/auth/JoinAsArtist.vue');
const TwoStepSetup = () => import('@/pages/auth/TwoStepSetup.vue');
const SetPassword = () => import('@/pages/auth/SetPassword.vue');
const Settings = () => import('@/components/settings/SecuritySettings.vue');
const settings = { path: 'settings', component: Settings, meta: { title: 'Settings' } };

export default {
    top: [{ path: '/set-password/:token', component: SetPassword, meta: { title: 'Set your password', anyone: true } }],
    auth: [
        { path: 'register', component: Register, meta: { title: 'Create account' } },
        { path: 'verify-email', component: VerifyEmail, meta: { title: 'Verify your email', anyone: true } },
        { path: 'join-as-artist', component: JoinAsArtist, meta: { title: 'Join as an artist' } },
        { path: 'artist-signup', redirect: '/join-as-artist' },
        { path: 'two-step-setup', component: TwoStepSetup, meta: { title: 'Set up two-step login', anyone: true } },
    ],
    admin: [settings],
    studio: [settings],
    account: [settings],
};
