// Module: customer. Appointment helpers shared by the detail, deposit, reschedule and cancel pages.
import { ref, watch } from 'vue';
import { api } from '@/lib/api';

/** Load one appointment by identifier; `set` replaces it after a write. */
export function useAppointment(id) {
    const data = ref(null);
    const error = ref(null);
    const loading = ref(true);
    async function load() {
        loading.value = true;
        error.value = null;
        try {
            data.value = await api.get(`/customer/appointments/${encodeURIComponent(id())}`);
        } catch (e) {
            error.value = e;
        } finally {
            loading.value = false;
        }
    }
    watch(id, load, { immediate: true });
    return { data, error, loading, reload: load, set: (a) => (data.value = a) };
}

export const CLOSED_STATUSES = ['CANCELLED', 'REFUND_INITIATED', 'REFUND_COMPLETED', 'CANCELLATION_REQUESTED'];
export const isClosed = (a) => CLOSED_STATUSES.includes(a.status);
/** Starts within the next 48 hours (late-change warning). */
export const within48h = (a) => Boolean(a.startAt) && new Date(a.startAt).getTime() - Date.now() < 48 * 3_600_000 && new Date(a.startAt).getTime() > Date.now();
