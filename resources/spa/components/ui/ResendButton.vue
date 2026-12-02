<script setup>
import { computed } from 'vue';
import { RotateCw } from 'lucide-vue-next';
import { cn } from '@/lib/utils';
import { mmss, useCountdown } from '@/composables/useCountdown';

/**
 * "Resend code in 0:42" with a circular progress ring, then a "Resend code" button
 * (tattoome-next ui/countdown ResendButton). `until` = ms epoch when resending is allowed again.
 */
const props = defineProps({
    until: { type: Number, default: null },
    total: { type: Number, default: 60 },
    sending: Boolean,
    label: { type: String, default: 'Resend code' },
});
const emit = defineEmits(['resend']);
const left = useCountdown(() => props.until);
const waiting = computed(() => left.value > 0);
const C = 2 * Math.PI * 9;
const offset = computed(() => C * (1 - (waiting.value ? left.value / props.total : 0)));
</script>

<template>
    <button
        type="button"
        :disabled="waiting || sending"
        aria-live="polite"
        :class="
            cn(
                'inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-sm font-semibold transition-colors',
                waiting || sending ? 'cursor-default text-muted-foreground' : 'text-primary hover:bg-primary-soft',
            )
        "
        @click="emit('resend')"
    >
        <template v-if="waiting">
            <svg class="size-5 -rotate-90" viewBox="0 0 22 22" aria-hidden="true">
                <circle cx="11" cy="11" r="9" fill="none" stroke="currentColor" stroke-opacity="0.15" stroke-width="2.5" />
                <circle
                    cx="11"
                    cy="11"
                    r="9"
                    fill="none"
                    stroke="var(--primary)"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    :stroke-dasharray="C"
                    :stroke-dashoffset="offset"
                    class="transition-[stroke-dashoffset] duration-1000 ease-linear"
                />
            </svg>
            <span>{{ label }} in <span class="tabular-nums text-foreground">{{ mmss(left) }}</span></span>
        </template>
        <template v-else>
            <RotateCw :class="cn('size-4', sending && 'animate-spin')" />
            {{ sending ? 'Sending…' : label }}
        </template>
    </button>
</template>
