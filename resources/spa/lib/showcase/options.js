import { computed, reactive } from 'vue';
import { api } from '@/lib/api';
import { auth } from '@/lib/auth';

/** Styles / subjects / placements (+ the artists admin and sales manage), loaded once per page load. */
export const options = reactive({ styles: [], subjects: [], placements: [], artists: [], loaded: false, loading: false });

let pending = null;
export function loadOptions() {
    if (options.loaded) return Promise.resolve(options);
    pending ??= api
        .get('/showcase/options')
        .then((r) => Object.assign(options, r, { loaded: true }))
        .finally(() => {
            options.loading = false;
            pending = null;
        });
    options.loading = true;
    return pending;
}

/** Admin and sales manage several artists: Artist column, filter and picker. */
export const isManager = computed(() => ['ADMIN', 'SALES'].includes(auth.user?.role));
export const isArtist = computed(() => auth.user?.role === 'ARTIST');

export const toOptions = (rows, label = 'title') => rows.map((r) => ({ value: String(r.id), label: String(r[label]).trim() }));

/** True when the API refused because the artist's plan (Limited Access) doesn't include the feature. */
export const isPlanError = (e) => e?.code === 'PLAN_RESTRICTED';
