<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { cva } from 'class-variance-authority';
import { useMergedAttrs } from '@/lib/attrs';
import Spinner from './Spinner.vue';

/**
 * Button with the tattoome-next variants. Renders a RouterLink with `to`, a plain link with
 * `href` (Blade pages), otherwise a <button>.
 */
const props = defineProps({
    variant: { type: String, default: 'primary' },
    size: { type: String, default: 'md' },
    to: { type: [String, Object], default: null },
    href: { type: String, default: null },
    type: { type: String, default: 'button' },
    loading: Boolean,
    loadingText: { type: String, default: null },
    disabled: Boolean,
});
defineOptions({ inheritAttrs: false });

const variants = cva(
    'relative inline-flex select-none items-center justify-center gap-1.5 whitespace-nowrap rounded-lg font-medium transition-[background-color,color,box-shadow,transform,opacity,border-color] duration-150 active:scale-[0.98] disabled:pointer-events-none disabled:opacity-50 aria-disabled:pointer-events-none aria-disabled:opacity-50 [&_svg]:size-4 [&_svg]:shrink-0',
    {
        variants: {
            variant: {
                primary:
                    'bg-primary text-primary-foreground shadow-[inset_0_1px_0_rgb(255_255_255/0.18),0_1px_2px_rgb(16_24_40/0.12)] ring-1 ring-primary/80 ring-inset hover:brightness-[1.06]',
                ink: 'bg-ink text-ink-foreground shadow-xs hover:opacity-90',
                outline: 'border bg-card shadow-xs hover:bg-muted/70 hover:border-input',
                ghost: 'text-foreground/80 hover:bg-muted hover:text-foreground',
                soft: 'bg-primary-soft text-primary hover:brightness-95 dark:hover:brightness-110',
                danger: 'bg-danger text-white hover:brightness-110',
                link: 'h-auto px-0 text-primary underline-offset-4 hover:underline active:scale-100',
            },
            size: {
                xs: 'h-7 rounded-md px-2 text-xs [&_svg]:size-3.5',
                sm: 'h-8 px-2.5 text-[13px]',
                md: 'h-9 px-3.5 text-sm',
                lg: 'h-11 px-5 text-[15px]',
                icon: 'size-9',
                'icon-sm': 'size-8',
                'icon-xs': 'size-7 rounded-md [&_svg]:size-3.5',
            },
        },
    },
);

const { cls: classes, rest } = useMergedAttrs(() => variants({ variant: props.variant, size: props.size }));
const busy = computed(() => props.loading || props.disabled);
</script>

<template>
    <RouterLink v-if="to" :to="to" :class="classes" v-bind="rest" :aria-disabled="busy || undefined"><slot /></RouterLink>
    <a v-else-if="href" :href="href" :class="classes" v-bind="rest" :aria-disabled="busy || undefined"><slot /></a>
    <button v-else :type="type" :class="classes" v-bind="rest" :disabled="busy" :aria-busy="loading || undefined">
        <template v-if="loading">
            <Spinner class="size-4" />
            <span>{{ loadingText ?? '' }}<slot v-if="!loadingText" /></span>
        </template>
        <slot v-else />
    </button>
</template>
