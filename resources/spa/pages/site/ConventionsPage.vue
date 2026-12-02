<script setup>
import { computed, onMounted, ref } from 'vue';
import { applySiteMeta } from '@/lib/site/meta';
import { fetchSitePage } from '@/lib/site/store';
import ConventionsListing from '@/components/site/ConventionsListing.vue';
import WpBlocks from '@/components/site/WpBlocks.js';
import WpHero from '@/components/site/WpHero.vue';

/**
 * tattoome.net/conventions in its WordPress design (app/(wp)/conventions/page.tsx): banner, "Submit Your
 * Convention Here", "See If Your Favorite Artist Is Coming To Your City", with the live list of approved
 * conventions where the WordPress page had its "[pt_view …]" shortcode.
 */
const FALLBACK = { path: 'conventions', title: 'Tattoo Conventions · TattooMe', description: 'Explore current tattoo conventions in your town, see which artists are coming to your city, and submit your convention for free.' };
const page = ref(null);
onMounted(async () => {
    try {
        page.value = await fetchSitePage('conventions');
        applySiteMeta(page.value, FALLBACK);
    } catch {
        page.value = { title: 'Conventions', hero: null, blocks: [] };
        applySiteMeta(null, FALLBACK);
    }
});
const isListSlot = (b) => b.t === 'p' && /\[pt_view/.test(b.html);
const parts = computed(() => {
    const blocks = page.value?.blocks ?? [];
    const i = blocks.findIndex((b) => JSON.stringify(b).includes('[pt_view'));
    if (i < 0) return { before: blocks, after: [] };
    const section = blocks[i];
    const holdsOnlySlot = JSON.stringify(section).match(/"t":"(p|h|img|buttons)"/g)?.length === 1;
    return { before: blocks.slice(0, i), after: holdsOnlySlot ? blocks.slice(i + 1) : [section, ...blocks.slice(i + 1)].filter((b) => !isListSlot(b)) };
});
</script>

<template>
    <WpHero :hero="page ? { ...(page.hero ?? {}), title: page.hero?.title || 'Conventions' } : null" />
    <main id="main" class="flex-1 overflow-x-clip pb-[60px]">
        <template v-if="page">
            <WpBlocks :blocks="parts.before" post />
            <section aria-label="Upcoming conventions" class="mx-auto max-w-[1232px] px-4 py-8 sm:px-5 lg:px-0">
                <ConventionsListing />
            </section>
            <WpBlocks :blocks="parts.after" post />
        </template>
        <div v-else class="min-h-[60vh]" />
    </main>
</template>
