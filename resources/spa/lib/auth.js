import { reactive } from 'vue';
import { api } from './api';

/** Each role's home in the SPA (router paths, relative to /app). */
export const ROLE_HOME = { ADMIN: '/admin', SALES: '/studio', ARTIST: '/studio', CUSTOMER: '/account' };
export const ROLE_LABEL = { ADMIN: 'Admin', SALES: 'Sales', ARTIST: 'Artist', CUSTOMER: 'Customer' };

/**
 * Signed-in user, shared by every page. `user.nav` carries the sidebar for the role
 * (built server-side by App\Spa\SpaNav).
 */
export const auth = reactive({
    user: null,
    loaded: false,

    async load(force = false) {
        if (this.loaded && !force) return this.user;
        try {
            const res = await api.get('/me');
            this.user = res.user;
        } catch {
            this.user = null;
        }
        this.loaded = true;
        return this.user;
    },

    async login(payload) {
        const res = await api.post('/login', payload);
        this.user = res.user;
        this.loaded = true;
        return res.user;
    },

    async logout() {
        try {
            await api.post('/logout');
        } finally {
            this.user = null;
        }
    },

    home(user = this.user) {
        return user ? ROLE_HOME[user.role] : '/sign-in';
    },
});
