<script setup>
import { computed } from 'vue';
import { site } from '@/lib/site/store';
import WpBlocks from './WpBlocks.js';
import WpHero from './WpHero.vue';
import HomeShowcase from './home/HomeShowcase.vue';
import { homeGroups } from './home/extract';

/** Hero with the page title, then the page content (also used by the admin live preview). */
const props = defineProps({ page: { type: Object, required: true }, edit: Boolean, home: Boolean });
const hero = computed(() => ({ ...(props.page.hero ?? {}), title: props.page.hero?.title || props.page.title }));
const groups = computed(() => (props.home && !props.edit ? homeGroups(props.page.blocks ?? []) : []));
const showcase = computed(() => props.home && !props.edit && site.chrome.theme.design !== 'classic' && groups.value.length);
</script>

<template>
    <WpHero :hero="hero" :home="home" />
    <main id="main" class="overflow-x-clip pt-0 pb-[60px]">
        <HomeShowcase v-if="showcase" :groups="groups" />
        <WpBlocks v-else :blocks="page.blocks ?? []" post :edit="edit" />
    </main>
</template>
