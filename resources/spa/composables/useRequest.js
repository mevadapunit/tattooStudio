import { ref, watch } from 'vue';

/**
 * Load something once (and again on reload / when `deps` change).
 *   const r = useRequest(() => api.get(`/appointments/${props.id}`), { deps: () => props.id });
 *   r.data, r.loading, r.error, r.reload()
 */
export function useRequest(fn, { deps = null, immediate = true, initial = null } = {}) {
    const data = ref(initial);
    const loading = ref(immediate);
    const error = ref(null);
    let seq = 0;

    async function reload() {
        const mine = ++seq;
        loading.value = true;
        error.value = null;
        try {
            const res = await fn();
            if (mine === seq) data.value = res;
            return res;
        } catch (e) {
            if (mine === seq) error.value = e;
        } finally {
            if (mine === seq) loading.value = false;
        }
    }

    if (deps) watch(deps, reload);
    if (immediate) reload();
    return { data, loading, error, reload };
}
