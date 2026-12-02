<script setup>
import { ArrowRight, CalendarCheck2, CalendarClock, CircleDollarSign, Search, Sparkles, Wallet } from 'lucide-vue-next';
import { RouterLink } from 'vue-router';
import { fmtDate } from '@/lib/format';
import { money } from '@/lib/utils';
import Alert from '../ui/Alert.vue';
import Button from '../ui/Button.vue';
import CardHeader from '../ui/CardHeader.vue';
import EmptyState from '../ui/EmptyState.vue';
import Skeleton from '../ui/Skeleton.vue';
import StatCard from '../ui/StatCard.vue';
import StatusBadge from '../ui/StatusBadge.vue';
import CustomerStatus from '../customer/CustomerStatus.vue';
import PriceTag from '../customer/PriceTag.vue';

/**
 * Customer dashboard extras (tattoome-next customer/customer-dashboard): deposit-due alert,
 * confirmed / upcoming / unpaid / ready-to-book cards, "Book appointments" and upcoming list.
 * `extras` comes with GET /dashboard (null while loading).
 */
defineProps({ extras: { type: Object, default: null } });
const apptHref = (identifier) => `/account/appointments/${encodeURIComponent(identifier)}`;
const bookHref = (id) => `/account/quotes/${id}/book`;
const tile = (iso) => {
    const [y, m, d] = iso.split('-').map(Number);
    return { month: new Date(y, m - 1, d).toLocaleString('en-US', { month: 'short' }), day: d };
};
</script>

<template>
    <div class="space-y-6">
        <Alert v-if="extras && extras.stats.depositDue > 0" tone="warning" :title="extras.stats.depositDue === 1 ? 'A deposit is due' : `${extras.stats.depositDue} deposits are due`">
            Pay your deposit to lock in your slot. Unpaid bookings may be released by the artist.
            <template #action><Button size="sm" variant="outline" to="/account/appointments?status=action">Pay now</Button></template>
        </Alert>

        <section aria-label="Bookings at a glance" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            <StatCard label="Confirmed appointments" :icon="CalendarCheck2" :value="extras?.stats.confirmed.toLocaleString()" :loading="!extras" :style="{ '--i': 0 }" />
            <StatCard label="Upcoming" :icon="CalendarClock" :value="extras?.stats.upcoming.toLocaleString()" :loading="!extras" :style="{ '--i': 1 }" />
            <StatCard label="Unpaid balance" :icon="Wallet" :loading="!extras" :style="{ '--i': 2 }">
                <template v-if="extras" #value><span :class="extras.stats.unpaidTotal > 0 ? 'text-danger' : undefined">{{ money(extras.stats.unpaidTotal) }}</span></template>
                <template v-if="extras" #hint>
                    <RouterLink v-if="extras.stats.unpaidCount" to="/account/invoices" class="hover:text-foreground">
                        {{ extras.stats.unpaidCount }} invoice{{ extras.stats.unpaidCount === 1 ? '' : 's' }} due →
                    </RouterLink>
                    <template v-else>All paid up</template>
                </template>
            </StatCard>
            <StatCard label="Ready to book" :icon="Sparkles" :value="extras?.bookable.length.toLocaleString()" hint="Quotes with a price" :loading="!extras" :style="{ '--i': 3 }" />
        </section>

        <div class="grid gap-6 xl:grid-cols-2">
            <div class="card">
                <CardHeader title="Book appointments" description="Quotes your artists have priced.">
                    <template #actions><Button variant="ghost" size="sm" to="/account/quotes">All quotes <ArrowRight /></Button></template>
                </CardHeader>
                <ul v-if="!extras" class="divide-y">
                    <li v-for="i in 3" :key="i" class="flex items-center gap-3 px-5 py-4">
                        <Skeleton class="size-11 rounded-xl" />
                        <div class="flex-1 space-y-2"><Skeleton class="h-3.5 w-1/2" /><Skeleton class="h-3 w-1/3" /></div>
                        <Skeleton class="h-8 w-20" />
                    </li>
                </ul>
                <ul v-else-if="extras.bookable.length" class="divide-y">
                    <li v-for="(b, i) in extras.bookable" :key="b.id" class="stagger flex flex-wrap items-center gap-3 px-5 py-3.5" :style="{ '--i': i }">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <p class="truncate font-medium">{{ b.designName ?? 'Tattoo' }}</p>
                                <StatusBadge :status="b.status" />
                            </div>
                            <p class="truncate text-xs text-muted-foreground">
                                {{ b.artist?.name }} · {{ fmtDate(b.createdAt) }}<template v-if="b.deposit > 0"> · {{ money(b.deposit) }} deposit</template>
                            </p>
                        </div>
                        <PriceTag :price="b.price" :original="b.originalPrice" :discounted="b.originalPrice != null && b.originalPrice > b.price" class="text-sm" />
                        <Button size="sm" :to="bookHref(b.id)">Book now</Button>
                    </li>
                </ul>
                <EmptyState v-else :icon="CircleDollarSign" title="Nothing to book yet" body="When an artist sends you a price, it shows up here so you can pick a time.">
                    <template #action><Button size="sm" variant="outline" to="/account/artists"><Search /> Find an artist</Button></template>
                </EmptyState>
            </div>

            <div class="card">
                <CardHeader title="Upcoming appointments">
                    <template #actions><Button variant="ghost" size="sm" to="/account/appointments">All appointments <ArrowRight /></Button></template>
                </CardHeader>
                <ul v-if="!extras" class="divide-y">
                    <li v-for="i in 3" :key="i" class="flex items-center gap-3 px-5 py-4">
                        <Skeleton class="size-11 rounded-xl" />
                        <div class="flex-1 space-y-2"><Skeleton class="h-3.5 w-1/2" /><Skeleton class="h-3 w-1/3" /></div>
                    </li>
                </ul>
                <ul v-else-if="extras.upcoming.length" class="divide-y">
                    <li v-for="(a, i) in extras.upcoming" :key="a.id" class="stagger" :style="{ '--i': i }">
                        <RouterLink :to="apptHref(a.identifier)" class="flex items-center gap-3 px-5 py-3.5 transition-colors hover:bg-muted/40">
                            <div v-if="a.date" class="grid size-12 shrink-0 place-items-center rounded-xl bg-primary-soft text-center leading-none text-primary">
                                <span>
                                    <span class="block text-[10px] font-bold uppercase">{{ tile(a.date).month }}</span>
                                    <span class="tabular block text-lg font-extrabold">{{ tile(a.date).day }}</span>
                                </span>
                            </div>
                            <div v-else class="grid size-12 shrink-0 place-items-center rounded-xl bg-muted text-muted-foreground"><CalendarClock class="size-5" /></div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium">{{ a.designName ?? 'Tattoo session' }}</p>
                                <p class="truncate text-xs text-muted-foreground">
                                    {{ a.startAt ? new Date(a.startAt).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' }) : 'Time to be set' }} · {{ a.artist?.name }} ·
                                    <span class="tabular">#{{ a.identifier }}</span>
                                </p>
                                <div class="mt-1 sm:hidden"><CustomerStatus :status="a.status" /></div>
                            </div>
                            <div class="hidden flex-col items-end gap-1 sm:flex">
                                <CustomerStatus :status="a.status" />
                                <span v-if="a.totalQuote != null" class="tabular text-xs text-muted-foreground">{{ money(a.totalQuote) }}</span>
                            </div>
                        </RouterLink>
                    </li>
                </ul>
                <EmptyState v-else :icon="CalendarClock" title="No upcoming appointments" body="Book a priced quote to get on an artist's calendar." />
            </div>
        </div>
    </div>
</template>
