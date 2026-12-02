<script setup>
import { computed, ref, watch } from 'vue';
import { Crown, Gift, MessageSquareQuote, Sparkles, Star, UserPlus, Users } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { fmtDate } from '@/lib/format';
import { useLiveReload } from '@/lib/live';
import { cn, money } from '@/lib/utils';
import CardHeader from '../ui/CardHeader.vue';
import DateRangePicker from '../ui/DateRangePicker.vue';
import Skeleton from '../ui/Skeleton.vue';

/**
 * Dashboard per-plan cards (tattoome-next billing/plan-cards; admin: all artists, sales: theirs).
 * Without a range: artists currently on each plan; with a range: activity inside it.
 * Data: GET /dashboard/plans?from=&to=.
 */
defineProps({ title: { type: String, default: 'Plans' } });
const range = ref({});
const d = ref(null);
const fetching = ref(false);
const ranged = computed(() => Boolean(range.value.from || range.value.to));
const maxArtists = computed(() => Math.max(1, ...(d.value?.plans ?? []).map((p) => p.artists)));

async function load() {
    fetching.value = true;
    try {
        d.value = await api.get('/dashboard/plans', { from: range.value.from, to: range.value.to });
    } catch {
        d.value ??= { plans: [], totals: { artists: 0, onPlan: 0, noPlan: 0, revenue: 0, paidArtists: 0 }, range: {} };
    } finally {
        fetching.value = false;
    }
}
watch(range, load, { immediate: true, deep: true });
useLiveReload(load);

const planIcon = (p) => {
    const n = p.name.toLowerCase();
    return p.price <= 0 || n.includes('limited') ? Gift : n.includes('elite') ? Crown : n.includes('premium') ? Sparkles : Star;
};
const perMonth = (price) => (price <= 0 ? 'Free' : `$${price.toLocaleString('en-US', { minimumFractionDigits: price % 1 ? 2 : 0, maximumFractionDigits: 2 })}`);
const description = computed(() => {
    const x = d.value;
    if (!x) return 'Subscribers, revenue and quotes per plan';
    return ranged.value
        ? `${x.range.from ? fmtDate(x.range.from) : 'Start'} – ${fmtDate(x.range.to ?? x.range.asOf)} · ${money(x.totals.revenue)} subscription revenue`
        : `${x.totals.onPlan} of ${x.totals.artists} artists on a plan · ${x.totals.paidArtists} paying`;
});
</script>

<template>
    <div class="card">
        <CardHeader :title="title" :description="description">
            <template #actions><DateRangePicker v-model="range" placeholder="All time" /></template>
        </CardHeader>
        <div :class="cn('grid gap-px overflow-hidden bg-border sm:grid-cols-2 xl:grid-cols-4', fetching && d && 'opacity-70 transition-opacity', !(d && d.totals.noPlan > 0) && 'rounded-b-[inherit]')">
            <template v-if="!d">
                <div v-for="i in 4" :key="i" class="space-y-3 bg-card p-4">
                    <Skeleton class="h-4 w-24" />
                    <Skeleton class="h-8 w-16" />
                    <Skeleton class="h-2 w-full" />
                    <Skeleton class="h-3 w-32" />
                </div>
            </template>
            <div v-for="(p, i) in d?.plans ?? []" v-else :key="p.id" class="stagger bg-card p-4" :style="{ '--i': i }">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex min-w-0 items-center gap-2">
                        <span class="grid size-7 place-items-center rounded-md bg-muted text-foreground/80"><component :is="planIcon(p)" class="size-3.5" /></span>
                        <span class="truncate text-[13px] font-semibold">{{ p.name }}</span>
                    </div>
                    <span class="tabular text-xs text-muted-foreground">{{ p.price > 0 ? `${perMonth(p.price)}/mo` : 'Free' }}</span>
                </div>
                <div class="mt-3 flex items-baseline gap-1.5">
                    <span class="tabular text-2xl font-semibold tracking-tight">{{ p.artists.toLocaleString() }}</span>
                    <span class="text-xs text-muted-foreground">artist{{ p.artists === 1 ? '' : 's' }}</span>
                </div>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-muted">
                    <div class="h-full rounded-full bg-primary transition-[width] duration-500" :style="{ width: `${(p.artists / maxArtists) * 100}%` }" />
                </div>
                <p v-if="p.split" class="mt-1.5 text-xs text-muted-foreground">{{ p.split.trial }} on trial · {{ p.split.limited }} Limited Access</p>
                <dl class="mt-3 grid grid-cols-3 gap-2 border-t pt-3 text-xs">
                    <div>
                        <dt class="flex items-center gap-1 text-muted-foreground">Revenue</dt>
                        <dd class="tabular mt-0.5 text-[13px] font-semibold">{{ money(p.revenue) }}</dd>
                    </div>
                    <div>
                        <dt class="flex items-center gap-1 text-muted-foreground"><UserPlus class="size-3" /> New</dt>
                        <dd class="tabular mt-0.5 text-[13px] font-semibold">{{ ranged ? p.newSubscriptions : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="flex items-center gap-1 text-muted-foreground"><MessageSquareQuote class="size-3" /> Quotes</dt>
                        <dd class="tabular mt-0.5 text-[13px] font-semibold">{{ p.quotes.toLocaleString() }}</dd>
                    </div>
                </dl>
            </div>
        </div>
        <p v-if="d && d.totals.noPlan > 0" class="flex items-center gap-1.5 border-t px-5 py-2.5 text-xs text-muted-foreground">
            <Users class="size-3.5" /> {{ d.totals.noPlan }} artist{{ d.totals.noPlan === 1 ? '' : 's' }} without a plan {{ ranged ? 'in this period' : 'right now' }}
        </p>
    </div>
</template>
