<script setup>
import { computed } from 'vue';
import { cn } from '@/lib/utils';
import { contactHref } from '@/lib/site/chrome';
import { wpHref } from '@/lib/site/links';
import { site } from '@/lib/site/store';
import ChromeIcon from './ChromeIcon.vue';
import WpSocial from './WpSocial.vue';

/** Black strip above the menu: address, phone, email and social links. */
const bar = computed(() => site.chrome.topBar);
const social = computed(() => (bar.value.showSocial ? site.chrome.social : []));
const show = computed(() => bar.value.show && (bar.value.items.length || social.value.length));
const hrefOf = (it) => (it.href ? wpHref(it.href) : contactHref(it.text));
</script>

<template>
    <div
        v-if="show"
        :class="cn('tm-topbar py-[5px] text-[14px] leading-[30px]', bar.showOnPhones ? 'block' : 'hidden md:block')"
        :style="{ backgroundColor: bar.bg || '#000', color: bar.color || 'rgba(255,255,255,.9)' }"
    >
        <div class="mx-auto flex max-w-[1272px] flex-wrap items-center justify-center gap-x-6 gap-y-1 px-5 md:flex-nowrap md:justify-between">
            <span :class="cn('hidden md:block md:flex-1', !social.length && 'md:hidden')" aria-hidden="true" />
            <ul class="flex flex-wrap items-center justify-center gap-x-5 gap-y-1">
                <li v-for="it in bar.items" :key="it.id">
                    <a
                        :href="hrefOf(it)"
                        :target="/^https?:/i.test(hrefOf(it)) ? '_blank' : undefined"
                        :rel="/^https?:/i.test(hrefOf(it)) ? 'noopener noreferrer' : undefined"
                        class="flex items-center gap-2 opacity-95 transition-opacity hover:opacity-100"
                    >
                        <ChromeIcon v-if="it.icon !== 'none'" :name="it.icon" class="size-4" />
                        <span class="font-[family-name:var(--tm-ui,var(--wp-mulish))]">{{ it.text }}</span>
                    </a>
                </li>
            </ul>
            <WpSocial v-if="social.length" :items="social" class="md:flex-1 md:flex-nowrap md:justify-end" />
        </div>
    </div>
</template>
