<script setup>
import { computed } from 'vue';
import { cn } from '@/lib/utils';
import { wpFont } from '@/lib/site/style';

const props = defineProps({ chrome: { type: Object, required: true }, class: { type: String, default: '' } });
const h = computed(() => props.chrome.header);
const name = computed(() => h.value.logoText || 'TattooMe');
</script>

<template>
    <img
        v-if="h.logoType === 'image' && h.logoImage"
        :src="h.logoImage"
        :alt="name"
        :style="{ height: `${h.logoHeight}px` }"
        :class="cn('block w-auto max-w-[220px] object-contain sm:max-w-[320px]', props.class)"
    />
    <span
        v-else
        :class="cn('block leading-tight font-semibold', props.class)"
        :style="{ fontFamily: wpFont(h.logoFont) ?? 'var(--wp-logo, var(--wp-mulish)), sans-serif', fontSize: `${h.logoSize}px`, color: h.logoColor || undefined }"
        >{{ name }}</span
    >
</template>
