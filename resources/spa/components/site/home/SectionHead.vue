<script setup>
import { computed } from 'vue';
import { cn } from '@/lib/utils';
import { wpHtml } from '@/lib/site/links';
import { plain } from './extract';

/** `titleAsLabel`: the section's name is the small line itself ("—— Tattoo Styles"), with no second heading. */
const props = defineProps({ label: { type: String, default: '' }, title: { type: String, default: undefined }, center: Boolean, titleAsLabel: Boolean });
const asLabel = computed(() => props.titleAsLabel && !!props.title);
</script>

<template>
    <div :class="cn('mb-10 flex flex-col gap-6 md:mb-14', center ? 'items-center text-center' : 'md:flex-row md:items-end md:justify-between')">
        <div :class="cn('max-w-3xl', center && 'mx-auto')">
            <p data-rv :class="cn('tm-kicker', !asLabel && 'mb-4')" :role="asLabel ? 'heading' : undefined" :aria-level="asLabel ? 2 : undefined">
                <span aria-hidden="true" class="tm-kicker-line" />
                <span>{{ asLabel ? plain(title) : label }}</span>
            </p>
            <h2 v-if="title && !asLabel" data-rv style="--d: 80ms" :class="cn('tm-h2', plain(title).length > 60 && 'is-long')" v-html="wpHtml(title)" />
        </div>
        <div v-if="$slots.action" data-rv style="--d: 160ms"><slot name="action" /></div>
    </div>
</template>
