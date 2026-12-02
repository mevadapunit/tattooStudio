<script setup>
import { computed, onMounted, ref } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { format, formatDistanceToNowStrict } from 'date-fns';
import {
    ArrowRight,
    CalendarClock,
    CalendarDays,
    CalendarX2,
    CircleDollarSign,
    CreditCard,
    FileText,
    Footprints,
    HandCoins,
    Images,
    MessageSquareQuote,
    Plus,
    RefreshCw,
    UserPlus,
    Users,
    Wallet,
} from 'lucide-vue-next';
import { toast } from 'vue-sonner';
import { api, isApiError } from '@/lib/api';
import { auth } from '@/lib/auth';
import { useLiveReload } from '@/lib/live';
import { money, wall } from '@/lib/utils';
import TrendChart from '@/components/charts/TrendChart.vue';
import CustomerExtras from '@/components/dashboard/CustomerExtras.vue';
import DashboardCalendar from '@/components/dashboard/DashboardCalendar.vue';
import PlanCards from '@/components/dashboard/PlanCards.vue';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import StatCard from '@/components/ui/StatCard.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';

/** Role-aware home for every panel (tattoome-next dashboard/dashboard-home). Data: GET /dashboard. */
const KPI_ICON = {
    artists: Users,
    customers: Users,
    subscriptions: CreditCard,
    quotes: MessageSquareQuote,
    open: MessageSquareQuote,
    upcoming: CalendarClock,
    requests: UserPlus,
    revenue: CircleDollarSign,
    tips: HandCoins,
    appointments: CalendarDays,
    artworks: Images,
};

const route = useRoute();
const router = useRouter();
const d = ref(null);
const fetching = ref(true);
const error = ref(null);
const pending = computed(() => !d.value && fetching.value);
const user = computed(() => auth.user);
const role = computed(() => d.value?.role ?? user.value?.role ?? '');
const studioAdmin = computed(() => Boolean(user.value?.studioAdmin));

async function load() {
    fetching.value = true;
    error.value = null;
    try {
        d.value = await api.get('/dashboard');
    } catch (e) {
        if (e.code !== 'REDIRECT') error.value = isApiError(e) ? e.message : 'Please try again.';
    } finally {
        fetching.value = false;
    }
}
onMounted(() => {
    load();
    // Front-desk sessions bounced off owner-only pages land here with ?blocked=1.
    if (route.query.blocked === '1') {
        toast.info("That section isn't available for Studio Admin", { description: 'Sign in with the artist account to use it.' });
        const { blocked, ...rest } = route.query;
        router.replace({ query: rest });
    }
});
useLiveReload(load);

const greeting = (() => {
    const h = new Date().getHours();
    return h < 12 ? 'Good morning' : h < 18 ? 'Good afternoon' : 'Good evening';
})();
const today = format(new Date(), 'EEEE, MMMM d');

/** Role-aware quick actions under the greeting. */
const actions = computed(() => {
    const r = user.value?.role;
    if (r === 'ADMIN')
        return [
            { label: 'Create artist', to: '/admin/artists/new', icon: Plus, primary: true },
            { label: 'Artist requests', to: '/admin/artist-requests', icon: UserPlus },
            { label: 'Subscriptions', to: '/admin/subscriptions', icon: CreditCard },
        ];
    if (r === 'SALES')
        return [
            { label: 'Create artist', to: '/studio/artists/new', icon: Plus, primary: true },
            { label: 'My artists', to: '/studio/artists', icon: Users },
        ];
    if (r === 'ARTIST' && studioAdmin.value)
        return [
            { label: 'New appointment', to: '/studio/appointments?new=1', icon: Plus, primary: true },
            { label: 'Add walk-in', to: '/studio/walk-ins/new', icon: Footprints },
            { label: 'Calendar', to: '/studio/calendar', icon: CalendarDays },
        ];
    if (r === 'ARTIST')
        return [
            { label: 'New appointment', to: '/studio/appointments?new=1', icon: Plus, primary: true },
            { label: 'Add walk-in', to: '/studio/walk-ins/new', icon: Footprints },
            { label: 'Record payment', to: '/studio/payments?new=1', icon: Wallet },
        ];
    return [
        { label: 'Find an artist', to: '/account/artists', icon: Plus, primary: true },
        { label: 'My quotes', to: '/account/quotes', icon: FileText },
    ];
});

const kpiValue = (k) => (k.format === 'money' ? money(k.value) : Number(k.value).toLocaleString());
const sum = (rows, key) => (rows ?? []).reduce((a, r) => a + Number(r[key] ?? 0), 0);
const apptDate = (a) => wall(a.startAt);
const apptHref = (a) => (role.value === 'CUSTOMER' ? `/account/appointments/${encodeURIComponent(a.identifier ?? a.id)}` : `/studio/appointments/${a.id}`);
</script>

<template>
    <div class="space-y-6">
        <div class="flex animate-page flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <p class="text-[13px] font-medium text-muted-foreground">{{ today }}</p>
                <h1 class="text-2xl font-semibold tracking-tight">{{ greeting }}, {{ user.name.split(' ')[0] }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Button v-for="a in actions" :key="a.to" :to="a.to" :variant="a.primary ? 'primary' : 'outline'" size="sm"><component :is="a.icon" /> {{ a.label }}</Button>
                <Button variant="ghost" size="icon-sm" aria-label="Refresh" :disabled="fetching" @click="load"><RefreshCw :class="fetching && 'animate-spin'" /></Button>
            </div>
        </div>

        <Alert v-if="error" tone="danger" title="Couldn't load your dashboard">
            {{ error }}
            <template #action><Button size="sm" variant="outline" @click="load">Retry</Button></template>
        </Alert>

        <RouterLink v-if="d?.subscription" to="/studio/subscription" class="card card-hover group flex items-center gap-3 px-4 py-3">
            <span class="grid size-9 place-items-center rounded-lg bg-primary-soft text-primary"><CreditCard class="size-4" /></span>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-medium">{{ d.subscription.planName }} plan <Badge tone="success" class="ml-1">Active</Badge></p>
                <p class="text-xs text-muted-foreground">
                    {{ d.subscription.expiresAt ? `Renews or expires on ${format(wall(d.subscription.expiresAt), 'MMM d, yyyy')}` : 'Your plan is active.' }}
                </p>
            </div>
            <ArrowRight class="size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
        </RouterLink>

        <section aria-label="Key numbers" class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4">
            <template v-if="pending"><StatCard v-for="i in 4" :key="i" loading /></template>
            <StatCard v-for="(k, i) in d?.kpis ?? []" v-else :key="k.key" :label="k.label" :icon="KPI_ICON[k.key]" :value="kpiValue(k)" :hint="k.hint" :style="{ '--i': i }" />
        </section>

        <CustomerExtras v-if="role === 'CUSTOMER'" :extras="d?.extras ?? null" />
        <PlanCards v-if="role === 'ADMIN' || role === 'SALES'" :title="role === 'SALES' ? 'My artists by plan' : 'Plans'" />

        <DashboardCalendar />

        <section v-if="(pending || d?.trend) && role !== 'CUSTOMER'" class="grid gap-4 lg:grid-cols-2">
            <template v-if="role === 'ADMIN'">
                <TrendChart
                    title="New sign-ups"
                    description="Artists and customers per month"
                    kind="bar"
                    :loading="pending"
                    :data="d?.trend?.growth"
                    :series="[
                        { key: 'artists', label: 'Artists', color: '--chart-1' },
                        { key: 'customers', label: 'Customers', color: '--chart-2' },
                    ]"
                />
                <TrendChart
                    title="Subscription revenue"
                    description="Amount paid on new and renewed plans"
                    value-format="money"
                    :loading="pending"
                    :data="d?.trend?.revenue"
                    :series="[{ key: 'revenue', label: 'Revenue', color: '--chart-1' }]"
                />
            </template>
            <template v-else-if="role === 'ARTIST'">
                <TrendChart
                    v-if="d?.trend?.revenue"
                    title="Revenue"
                    description="Payments and tips per month"
                    value-format="money"
                    :data="d.trend.revenue"
                    :series="[
                        { key: 'revenue', label: 'Revenue', color: '--chart-1' },
                        { key: 'tips', label: 'Tips', color: '--chart-2' },
                    ]"
                />
                <TrendChart
                    title="Bookings"
                    description="Appointments per month"
                    kind="bar"
                    :loading="pending"
                    :data="d?.trend?.bookings"
                    :series="[
                        { key: 'booked', label: 'Booked', color: '--chart-1' },
                        { key: 'cancelled', label: 'Cancelled', color: '--chart-2' },
                    ]"
                />
            </template>
            <TrendChart
                v-else-if="role === 'SALES'"
                title="Artists onboarded"
                description="New artists you created per month"
                kind="bar"
                :loading="pending"
                :data="d?.trend?.growth"
                :series="[{ key: 'artists', label: 'Artists', color: '--chart-1' }]"
            />
        </section>

        <div class="grid gap-4 lg:grid-cols-2">
            <div v-if="role !== 'ADMIN'" :class="['card', role === 'CUSTOMER' && 'lg:col-span-2']">
                <CardHeader title="Upcoming appointments">
                    <template #actions>
                        <Button :to="role === 'CUSTOMER' ? '/account/appointments' : '/studio/appointments'" variant="ghost" size="sm">View all <ArrowRight /></Button>
                    </template>
                </CardHeader>
                <ul v-if="pending" class="divide-y">
                    <li v-for="i in 3" :key="i" class="flex items-center gap-4 px-5 py-3.5">
                        <Skeleton class="size-11 rounded-lg" />
                        <div class="flex-1 space-y-2"><Skeleton class="h-3.5 w-1/2" /><Skeleton class="h-3 w-1/3" /></div>
                    </li>
                </ul>
                <ul v-else-if="d?.nextAppointments?.length" class="divide-y">
                    <li v-for="(a, i) in d.nextAppointments" :key="a.id" class="stagger" :style="{ '--i': i }">
                        <RouterLink :to="apptHref(a)" class="flex items-center gap-4 px-5 py-3 transition-colors hover:bg-muted/40">
                            <div class="grid size-11 shrink-0 place-items-center rounded-lg border bg-card text-center leading-none">
                                <span v-if="a.startAt">
                                    <span class="block text-[10px] font-semibold uppercase text-primary">{{ format(apptDate(a), 'MMM') }}</span>
                                    <span class="tabular block text-base font-semibold">{{ format(apptDate(a), 'd') }}</span>
                                </span>
                                <CalendarClock v-else class="size-4 text-muted-foreground" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">{{ a.designName || 'Tattoo session' }}</p>
                                <p class="truncate text-xs text-muted-foreground">
                                    {{ a.customer?.name ?? a.artist?.name }}<template v-if="a.startAt"> · {{ format(apptDate(a), 'h:mm a') }} · in {{ formatDistanceToNowStrict(apptDate(a)) }}</template>
                                </p>
                            </div>
                            <StatusBadge v-if="a.status" :status="a.status" class="hidden sm:inline-flex" />
                        </RouterLink>
                    </li>
                </ul>
                <EmptyState v-else :icon="CalendarX2" title="Nothing booked yet" body="New bookings show up here as soon as they're made." />
            </div>

            <div v-if="role === 'ADMIN'" class="card lg:col-span-2">
                <CardHeader title="Newest artists">
                    <template #actions><Button to="/admin/artists" variant="ghost" size="sm">View all <ArrowRight /></Button></template>
                </CardHeader>
                <ul class="divide-y">
                    <template v-if="pending">
                        <li v-for="i in 4" :key="i" class="flex items-center gap-3 px-5 py-3">
                            <Skeleton class="size-8 rounded-full" />
                            <Skeleton class="h-3.5 w-48" />
                        </li>
                    </template>
                    <li v-for="(a, i) in d?.recentArtists ?? []" v-else :key="a.id" class="stagger" :style="{ '--i': i }">
                        <RouterLink :to="`/admin/artists/${a.id}`" class="flex items-center gap-3 px-5 py-3 transition-colors hover:bg-muted/40">
                            <UserAvatar :name="a.name" :src="a.avatarUrl" class="size-8 ring-0" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">{{ a.name }}</p>
                                <p class="truncate text-xs text-muted-foreground">{{ a.email }}</p>
                            </div>
                            <span v-if="a.createdAt" class="hidden text-xs text-muted-foreground sm:block">Joined {{ format(wall(a.createdAt), 'MMM d, yyyy') }}</span>
                            <Badge :tone="a.isActive ? 'success' : 'danger'" dot>{{ a.isActive ? 'Active' : 'Blocked' }}</Badge>
                        </RouterLink>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</template>
