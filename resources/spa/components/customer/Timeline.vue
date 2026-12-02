<script setup>
import { Check, X } from 'lucide-vue-next';
import { cn } from '@/lib/utils';

/** "What happens next?" steps from the API: done / current / upcoming / failed. */
defineProps({ steps: { type: Array, required: true } });
</script>

<template>
    <ol class="relative space-y-5">
        <li v-for="(s, i) in steps" :key="s.key" class="stagger relative flex gap-3" :style="{ '--i': i }">
            <span v-if="i < steps.length - 1" :class="cn('absolute left-[13px] top-7 h-[calc(100%-4px)] w-0.5', s.state === 'done' ? 'bg-success/50' : 'bg-border')" aria-hidden="true" />
            <span
                :class="cn(
                    'relative z-10 grid size-7 shrink-0 place-items-center rounded-full border-2 text-xs font-bold',
                    s.state === 'done' && 'border-success bg-success text-white',
                    s.state === 'current' && 'border-primary bg-primary-soft text-primary',
                    s.state === 'failed' && 'border-danger bg-danger text-white',
                    s.state === 'upcoming' && 'border-border bg-card text-muted-foreground',
                )"
            >
                <Check v-if="s.state === 'done'" class="size-3.5" :stroke-width="3" />
                <X v-else-if="s.state === 'failed'" class="size-3.5" :stroke-width="3" />
                <template v-else>{{ i + 1 }}</template>
                <span v-if="s.state === 'current'" class="absolute inset-0 animate-ping rounded-full border-2 border-primary/40" />
            </span>
            <div class="min-w-0 pt-0.5">
                <p :class="cn('text-sm font-semibold', s.state === 'upcoming' && 'text-muted-foreground')">{{ s.title }}</p>
                <p class="text-[13px] text-muted-foreground">{{ s.body }}</p>
            </div>
        </li>
    </ol>
</template>
