<script setup>
import { RouterLink } from 'vue-router';
import { asset } from '@/lib/utils';
import { useMergedAttrs } from '@/lib/attrs';

/**
 * Wordmark. `auto` follows the theme (both images render, CSS picks one, no flash);
 * `onDark` always uses the white version for permanently dark surfaces.
 */
defineOptions({ inheritAttrs: false });
defineProps({ to: { type: String, default: null }, tone: { type: String, default: 'auto' } });
const { cls } = useMergedAttrs('relative inline-block h-6 w-[150px]');
const ink = asset('spa/brand/logo-ink.png');
const paper = asset('spa/brand/logo-paper.png');
</script>

<template>
    <component :is="to ? RouterLink : 'span'" :to="to || undefined" :aria-label="to ? 'TattooMe' : undefined" class="inline-flex items-center rounded-md">
        <span :class="cls">
            <img v-if="tone === 'onDark'" :src="paper" alt="TattooMe" class="absolute inset-0 size-full object-contain object-left" />
            <template v-else>
                <img :src="ink" alt="TattooMe" class="absolute inset-0 size-full object-contain object-left dark:hidden" />
                <img :src="paper" alt="" aria-hidden="true" class="absolute inset-0 hidden size-full object-contain object-left dark:block" />
            </template>
        </span>
    </component>
</template>
