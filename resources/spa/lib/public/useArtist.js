import { ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { api, isApiError } from '@/lib/api';
import { artistSlug } from './artists';

/**
 * Loads a public artist profile by username or slug and moves the address to the clean /a/{slug}[/work]
 * (old links: /artist-details/Tammy%20Green, /a/Tammy%20Green). Sets the page title / description.
 */
export function useArtist(username, { suffix = '', meta } = {}) {
    const router = useRouter();
    const data = ref(null);
    const loading = ref(true);
    const gone = ref(false);
    const failed = ref(false);
    async function load() {
        loading.value = true;
        failed.value = gone.value = false;
        try {
            const a = await api.get(`/public/artists/${encodeURIComponent(username())}`);
            data.value = a;
            const slug = artistSlug(a.username);
            if (slug && username() !== slug) router.replace(`/a/${encodeURIComponent(slug)}${suffix}`);
            if (meta) {
                const m = meta(a);
                document.title = `${m.title} · TattooMe`;
                document.querySelector('meta[name="description"]')?.setAttribute('content', m.description);
            }
        } catch (e) {
            failed.value = true;
            gone.value = isApiError(e) && e.status === 404;
        } finally {
            loading.value = false;
        }
    }
    // The clean-address redirect changes `username`: no second load for the same artist.
    watch(username, (u) => (data.value && artistSlug(data.value.username) === u ? null : load()), { immediate: true });
    return { data, loading, gone, failed, reload: load };
}
