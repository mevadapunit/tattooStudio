import { ref } from 'vue';
import { api } from '@/lib/api';

/** Billing log filter options (plan names in each log + artists), loaded once per page. */
const options = ref(null);
let pending = null;
export function useLogOptions() {
    if (!options.value && !pending) {
        pending = api
            .get('/billing/admin/logs/options')
            .then((r) => (options.value = r))
            .catch(() => {})
            .finally(() => (pending = null));
    }
    return options;
}
