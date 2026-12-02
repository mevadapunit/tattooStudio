<script setup>
import { computed } from 'vue';
import { cn } from '@/lib/utils';
import { useAppPage } from '@/lib/site/app-pages';
import WpHero from '@/components/site/WpHero.vue';

/**
 * An app page inside the tattoome.net frame (tattoome-next components/wp/site-page.tsx): the same banner as
 * every imported page (dark photo, menu, serif title, optional subtitle), then the page content.
 *
 * Props (stable API for the public pages):
 *  - `title` / `intro`: the code's banner text. Omit `title` for a menu band only (pages that draw their own header).
 *  - `path`: the page's entry in Admin › Site pages ("contact-us"); its banner title, subtitle and image override
 *    the code's, and its SEO title / description are applied. Omit for pages with no entry.
 *  - `width`: content column (default max-w-7xl) · `class`: extra classes for <main>.
 *  - `kicker`: accepted for compatibility (the WordPress banner has no kicker line).
 * Slots: default (content) · `intro` (banner subtitle markup, instead of `intro`) · `hero` (extra markup under the subtitle).
 */
const props = defineProps({
    title: { type: String, default: undefined },
    intro: { type: String, default: null },
    path: { type: String, default: undefined },
    kicker: { type: String, default: null },
    width: { type: String, default: 'max-w-7xl' },
    class: { type: String, default: '' },
    fallbackDescription: { type: String, default: null },
});
const app = props.path !== undefined ? useAppPage(props.path, { title: props.title ? `${props.title} · TattooMe` : undefined, description: props.fallbackDescription }) : null;
const hero = computed(() => app?.hero.value ?? null);
const heroTitle = computed(() => (hero.value?.title ? undefined : props.title));
const compact = computed(() => !props.title && !hero.value?.title);
const useCodeIntro = computed(() => !hero.value?.intro);
</script>

<template>
    <WpHero :hero="hero" :title="heroTitle" :compact="compact">
        <template v-if="useCodeIntro && (intro || $slots.intro || $slots.hero)" #default>
            <slot name="intro">
                <p v-if="intro">{{ intro }}</p>
            </slot>
            <div v-if="$slots.hero" class="mx-auto mt-4 max-w-3xl"><slot name="hero" /></div>
        </template>
    </WpHero>
    <main id="main" :class="cn('mx-auto w-full flex-1 animate-page px-4 py-8 sm:px-6 sm:py-10', width, props.class)">
        <slot />
    </main>
</template>
