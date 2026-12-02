<script setup>
import { computed, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { CalendarCheck, CalendarPlus, ChevronLeft, ChevronRight, Footprints, Hourglass, MessageSquareQuote, PenLine, Sparkles, UserCheck, UserPlus, Users } from 'lucide-vue-next';
import { fmtDate, fmtDateTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import Skeleton from '@/components/ui/Skeleton.vue';

/**
 * Customer journey (tattoome-next CustomerJourney): signed up or walked in → consent signed →
 * became a customer → quotes, appointments, tattoos done. `panel` is "/admin" or "/studio" for links.
 */
const props = defineProps({ steps: { type: Array, default: null }, panel: { type: String, default: '/admin' } });

const ICON = { joined: UserPlus, walkin: Footprints, consent: PenLine, customer: UserCheck, linked: Users, quote: MessageSquareQuote, booked: CalendarPlus, done: Sparkles, pending: Hourglass };
/** The milestones ("walked in", "became a customer") stand out; the rest are quieter. */
const TONE = {
    walkin: 'bg-warning-soft text-warning ring-warning/30',
    joined: 'bg-primary-soft text-primary ring-primary/30',
    customer: 'bg-success-soft text-success ring-success/30',
    done: 'bg-success-soft text-success ring-success/30',
    pending: 'bg-muted text-muted-foreground ring-border border-dashed',
};
const PAGE = 6;

const page = ref(0);
const pages = computed(() => Math.max(Math.ceil((props.steps?.length ?? 0) / PAGE), 1));
const at = computed(() => Math.min(page.value, pages.value - 1));
const shown = computed(() => props.steps?.slice(at.value * PAGE, at.value * PAGE + PAGE) ?? []);

const hrefOf = (s) => (s.appointmentId ? `${props.panel}/appointments/${s.appointmentId}` : s.quoteId ? `${props.panel}/quotes/${s.quoteId}` : null);
const whenOf = (s) => (s.at ? (s.dateOnly ? fmtDate(s.at) : fmtDateTime(s.at)) : null);
const detailOf = (s) => [s.detail, s.artist ? `with ${s.artist}` : null].filter(Boolean).join(' · ');
</script>

<template>
    <Card class="h-fit">
        <CardHeader title="Customer journey" description="From the first visit to today." />
        <CardBody>
            <div v-if="!steps" class="space-y-4">
                <div v-for="i in 3" :key="i" class="flex gap-3">
                    <Skeleton class="size-8 rounded-full" />
                    <div class="flex-1 space-y-1.5">
                        <Skeleton class="h-4 w-32" />
                        <Skeleton class="h-3 w-24" />
                    </div>
                </div>
            </div>
            <p v-else-if="!steps.length" class="text-[13px] text-muted-foreground">No history yet.</p>
            <template v-else>
                <ol class="relative space-y-4">
                    <li v-for="(s, i) in shown" :key="`${s.kind}-${s.at}-${i}`" class="relative flex gap-3">
                        <span v-if="i < shown.length - 1" class="absolute -bottom-4 left-4 top-9 w-px bg-border" aria-hidden="true" />
                        <span :class="cn('relative grid size-8 shrink-0 place-items-center rounded-full ring-1', TONE[s.kind] ?? 'bg-muted text-foreground/70 ring-border')">
                            <component :is="ICON[s.kind] ?? CalendarCheck" class="size-4" />
                        </span>
                        <div class="min-w-0 flex-1 pt-0.5">
                            <component
                                :is="hrefOf(s) ? RouterLink : 'div'"
                                v-bind="hrefOf(s) ? { to: hrefOf(s), class: 'block rounded-md outline-none hover:text-primary focus-visible:ring-2 focus-visible:ring-primary' } : {}"
                            >
                                <p :class="cn('text-sm font-medium leading-tight', s.kind === 'pending' && 'text-muted-foreground')">{{ s.title }}</p>
                                <p v-if="whenOf(s)" class="tabular mt-0.5 text-xs text-muted-foreground">{{ whenOf(s) }}</p>
                                <p v-if="s.detail || s.artist" class="mt-0.5 text-xs text-muted-foreground">{{ detailOf(s) }}</p>
                            </component>
                        </div>
                    </li>
                </ol>
                <div v-if="pages > 1" class="mt-4 flex items-center justify-between gap-2 border-t pt-3">
                    <span class="tabular text-xs text-muted-foreground">{{ at * PAGE + 1 }}–{{ Math.min(at * PAGE + PAGE, steps.length) }} of {{ steps.length }}</span>
                    <div class="flex items-center gap-1">
                        <Button type="button" variant="outline" size="icon-xs" aria-label="Earlier steps" title="Earlier steps" :disabled="at === 0" @click="page = at - 1"><ChevronLeft /></Button>
                        <span class="tabular px-1 text-xs text-muted-foreground">{{ at + 1 }} / {{ pages }}</span>
                        <Button type="button" variant="outline" size="icon-xs" aria-label="Later steps" title="Later steps" :disabled="at === pages - 1" @click="page = at + 1"><ChevronRight /></Button>
                    </div>
                </div>
            </template>
        </CardBody>
    </Card>
</template>
