import { reactive } from 'vue';
import { api } from './api';

/** Shared unread count for the bell and the notifications page. */
export const bell = reactive({
    unread: 0,
    latest: [],
    async refresh() {
        try {
            const res = await api.get('/notifications/summary');
            this.unread = res.unread;
            this.latest = res.latest;
        } catch {}
    },
});
