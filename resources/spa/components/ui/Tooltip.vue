<script setup>
import { TooltipContent, TooltipPortal, TooltipRoot, TooltipTrigger } from 'reka-ui';

/** Hover / focus hint around a single child element. */
defineProps({ content: { type: String, default: null }, side: { type: String, default: 'top' } });
</script>

<template>
    <TooltipRoot v-if="content || $slots.content" :delay-duration="300">
        <TooltipTrigger as-child><slot /></TooltipTrigger>
        <TooltipPortal>
            <TooltipContent
                :side="side"
                :side-offset="6"
                class="z-[60] max-w-64 rounded-md bg-ink px-2 py-1 text-xs font-medium text-ink-foreground shadow-lg data-[state=delayed-open]:animate-pop dark:bg-popover dark:text-popover-foreground dark:ring-1 dark:ring-input"
            >
                <slot name="content">{{ content }}</slot>
            </TooltipContent>
        </TooltipPortal>
    </TooltipRoot>
    <slot v-else />
</template>
