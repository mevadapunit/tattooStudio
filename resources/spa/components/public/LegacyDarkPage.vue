<script setup>
import { computed } from 'vue';
import { cn } from '@/lib/utils';
import { media, wpHtml } from '@/lib/site/links';
import { useAppPage } from '@/lib/site/app-pages';
import WpHero from '@/components/site/WpHero.vue';

/**
 * Pages that keep the look of the old artists.tattoome.net app (contact, advertise, convention form, travelling
 * artists): full-width dark page in Roboto Slab under a black radial hero (tattoome-next components/site/legacy-dark.tsx).
 * `cf-legacy` (styles/site.css) restyles the form fields. `path`: the page's entry in Admin › Site pages, whose
 * banner title, subtitle and background override the code's. Exposes the page's editable `fields` to the slot.
 */
const props = defineProps({
    path: { type: String, default: undefined },
    title: { type: String, default: null },
    description: { type: String, default: null },
    bodyClass: { type: String, default: '' },
});
const app = props.path !== undefined ? useAppPage(props.path, { title: props.title ? `${props.title.replace(/\n/g, ' ')} · TattooMe` : undefined, description: props.description }) : null;
const hero = computed(() => app?.hero.value ?? null);
const fields = computed(() => app?.fields.value ?? {});
const bg = computed(() => hero.value?.s?.backgroundImage);
</script>

<template>
    <!-- `dark` on the outer box so the cf-legacy tokens on the inner one win over the dark theme's. -->
    <div class="dark [color-scheme:dark]">
    <div class="cf-legacy bg-[#181818] font-[family-name:var(--cf-slab)] text-white">
        <WpHero compact />
        <section
            data-tm-legacy-hero
            class="bg-[radial-gradient(circle_at_50%_30%,#3a3a3a,#000_70%)] bg-cover bg-center px-4 pt-[60px] pb-[50px] text-center md:pt-[70px]"
            :style="bg ? { backgroundImage: `linear-gradient(rgba(0,0,0,.6),rgba(0,0,0,.6)), url(&quot;${media(bg)}&quot;)` } : undefined"
        >
            <h1 v-if="hero?.title" data-tm-hero-title class="mx-auto max-w-[1116px] text-[clamp(30px,3.5vw,48px)] leading-[1.2] font-semibold" v-html="wpHtml(hero.title)" />
            <h1 v-else data-tm-hero-title class="mx-auto max-w-[1116px] text-[clamp(30px,3.5vw,48px)] leading-[1.2] font-semibold"><slot name="title">{{ title }}</slot></h1>
            <div v-if="hero?.intro" data-tm-hero-intro class="mt-5 text-[15px] leading-6 sm:text-base"><div class="wp-hero-intro" v-html="wpHtml(hero.intro)" /></div>
            <div v-else-if="$slots.intro" data-tm-hero-intro class="mt-5 text-[15px] leading-6 sm:text-base"><slot name="intro" /></div>
        </section>
        <main id="main" :class="cn('px-4 py-[50px] md:py-[60px]', bodyClass)">
            <slot :fields="fields" />
        </main>
    </div>
    </div>
</template>
