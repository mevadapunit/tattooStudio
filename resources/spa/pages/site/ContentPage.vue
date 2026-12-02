<script setup>
import { ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import NotFound from '@/pages/NotFound.vue';
import { isApiError } from '@/lib/api';
import { applySiteMeta } from '@/lib/site/meta';
import { fetchSitePage } from '@/lib/site/store';
import WpHero from '@/components/site/WpHero.vue';
import WpPageView from '@/components/site/WpPageView.vue';

/**
 * A page from Admin › Site pages (imported from tattoome.net), app/(wp)/[...slug]/page.tsx and the home page.
 * Old addresses of renamed pages redirect; missing or hidden pages show the 404 page.
 */
const props = defineProps({ home: Boolean });
const route = useRoute();
const router = useRouter();
const page = ref(null);
const state = ref('loading');

const pathOf = () => (props.home ? '' : decodeURIComponent(route.path).replace(/^\/+|\/+$/g, ''));

async function load() {
    const path = pathOf();
    state.value = 'loading';
    try {
        const res = await fetchSitePage(path);
        if (path !== pathOf()) return;
        if (res.redirect) {
            router.replace({ path: res.redirect, query: route.query, hash: route.hash });
            return;
        }
        if (res.kind !== 'CONTENT') throw Object.assign(new Error('Not found'), { status: 404 });
        page.value = res;
        state.value = 'ready';
        applySiteMeta(res, { path });
    } catch (e) {
        if (path !== pathOf()) return;
        state.value = isApiError(e) && e.status !== 404 && e.status !== 0 ? 'error' : 'missing';
        if (e?.status === 404 || (isApiError(e) && e.status === 404)) state.value = 'missing';
        document.title = 'Page not found · TattooMe';
    }
}
watch(() => route.path, load, { immediate: true });
</script>

<template>
    <template v-if="state === 'ready' && page">
        <WpPageView :key="page.path" :page="page" :home="home" />
    </template>
    <div v-else-if="state === 'missing'" class="bg-background text-foreground"><NotFound /></div>
    <template v-else>
        <WpHero />
        <main id="main" class="min-h-[60vh]">
            <p v-if="state === 'error'" class="mx-auto max-w-xl px-5 py-20 text-center">
                This page couldn't be loaded. <button type="button" class="underline" @click="load">Try again</button>
            </p>
        </main>
    </template>
</template>
