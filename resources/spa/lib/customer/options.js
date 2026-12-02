import { ref } from 'vue';
import { api } from '@/lib/api';

// Module: customer. Lookups (styles, subjects, placements, body map zones) and quote form choices,
// loaded once per page load.
function cached(path) {
    const value = ref(null);
    let pending = null;
    return () => {
        if (!value.value && !pending) {
            pending = api
                .get(path)
                .then((r) => (value.value = r))
                .catch(() => {
                    pending = null;
                });
        }
        return value;
    };
}

export const useLookups = cached('/customer/artists/lookups');
export const useQuoteOptions = cached('/customer/quotes/options');
