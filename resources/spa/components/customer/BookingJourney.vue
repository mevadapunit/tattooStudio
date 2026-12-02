<script setup>
import { computed } from 'vue';
import { CalendarDays, Check, MessageSquareText, PartyPopper, PenLine, Wallet, X } from 'lucide-vue-next';

/** Customer booking progress: Your idea → Artist's price → Pick a time → Pay deposit → Booked. */
const props = defineProps({ journey: { type: Object, required: true } });

const STEPS = [
    { key: 'describe', label: 'Your idea', icon: PenLine },
    { key: 'price', label: 'Artist’s price', icon: MessageSquareText },
    { key: 'time', label: 'Pick a time', icon: CalendarDays },
    { key: 'deposit', label: 'Pay deposit', icon: Wallet },
    { key: 'booked', label: 'Booked!', icon: PartyPopper },
];
const current = computed(() => STEPS.findIndex((s) => s.key === props.journey.step));
const at = computed(() => (props.journey.done ? STEPS.length : current.value));
const pct = computed(() => Math.round(((props.journey.done ? STEPS.length : current.value + 0.5) / STEPS.length) * 100));
const CurrentIcon = computed(() => STEPS[current.value]?.icon ?? Check);
</script>

<template>
    <section aria-label="Your booking progress" class="card mb-6 overflow-hidden">
        <div class="p-4 sm:hidden">
            <div class="flex items-center gap-3">
                <span :class="['grid size-10 shrink-0 place-items-center rounded-full', journey.done ? 'bg-success text-white' : journey.problem ? 'bg-danger text-white' : 'bg-primary text-primary-foreground']">
                    <Check v-if="journey.done" class="size-5" />
                    <X v-else-if="journey.problem" class="size-5" />
                    <component :is="CurrentIcon" v-else class="size-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">{{ journey.done ? 'All done' : `Step ${current + 1} of ${STEPS.length}` }}</p>
                    <p class="font-semibold leading-tight">{{ journey.done ? 'You’re booked!' : STEPS[current]?.label }}</p>
                </div>
            </div>
            <div class="mt-3 h-2 overflow-hidden rounded-full bg-muted" role="progressbar" :aria-valuenow="pct" aria-valuemin="0" aria-valuemax="100" aria-label="Booking progress">
                <div :class="['h-full rounded-full transition-[width] duration-500', journey.done ? 'bg-success' : journey.problem ? 'bg-danger' : 'bg-primary']" :style="{ width: `${pct}%` }" />
            </div>
        </div>

        <ol class="hidden items-start px-5 pb-3 pt-5 sm:flex">
            <li v-for="(s, i) in STEPS" :key="s.key" class="relative flex flex-1 flex-col items-center text-center" :aria-current="i === current && !journey.done ? 'step' : undefined">
                <span v-if="i > 0" aria-hidden="true" :class="['absolute right-1/2 top-5 h-0.5 w-full -translate-y-1/2', i <= at ? 'bg-success' : 'bg-border']" />
                <span
                    :class="[
                        'relative z-10 grid size-10 place-items-center rounded-full border-2 transition-colors',
                        i < at
                            ? 'border-success bg-success text-white'
                            : i === current && !journey.done
                              ? journey.problem
                                  ? 'border-danger bg-danger text-white'
                                  : 'border-primary bg-primary text-primary-foreground ring-4 ring-primary/15'
                              : 'border-border bg-card text-muted-foreground',
                    ]"
                >
                    <Check v-if="i < at" class="size-5" />
                    <X v-else-if="i === current && journey.problem" class="size-5" />
                    <component :is="s.icon" v-else class="size-[18px]" />
                </span>
                <span :class="['mt-2 text-xs font-medium', i === current && !journey.done ? 'text-foreground' : i < at ? 'text-foreground/80' : 'text-muted-foreground']">
                    {{ s.key === 'deposit' && journey.noDeposit ? 'No deposit' : s.label }}
                </span>
            </li>
        </ol>

        <p :class="['border-t px-4 py-3 text-sm sm:px-5', journey.done ? 'bg-success-soft' : journey.problem ? 'bg-danger-soft' : 'bg-primary-soft/50']">
            <strong class="font-semibold">{{ journey.done ? 'All set. ' : journey.problem ? 'Action needed. ' : 'Next: ' }}</strong>{{ journey.hint }}
        </p>
    </section>
</template>
