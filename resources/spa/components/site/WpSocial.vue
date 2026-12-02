<script setup>
import { cn } from '@/lib/utils';
import { SOCIAL_LABEL } from '@/lib/site/chrome';
import { wpHref } from '@/lib/site/links';
import ChromeIcon from './ChromeIcon.vue';

const props = defineProps({ items: { type: Array, required: true }, class: { type: String, default: '' }, iconClass: { type: String, default: 'size-4' } });
const hrefOf = (s) => (s.platform === 'email' && !s.href.startsWith('mailto:') ? `mailto:${s.href}` : wpHref(s.href));
const external = (h) => !(h.startsWith('/') || h.startsWith('mailto:'));
</script>

<template>
    <ul :class="cn('flex flex-wrap items-center gap-2.5', props.class)">
        <li v-for="s in items" :key="s.id">
            <a
                :href="hrefOf(s)"
                :target="external(hrefOf(s)) ? '_blank' : undefined"
                :rel="external(hrefOf(s)) ? 'noopener noreferrer' : undefined"
                :aria-label="SOCIAL_LABEL[s.platform]"
                class="block transition-opacity hover:opacity-70"
            >
                <ChromeIcon :name="s.platform" :class="iconClass" />
            </a>
        </li>
    </ul>
</template>
