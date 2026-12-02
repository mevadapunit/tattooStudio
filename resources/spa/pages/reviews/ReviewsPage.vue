<script setup>
import { computed, ref, watch } from 'vue';
import { MessageSquareQuote, Percent, Send, Star, X } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { auth } from '@/lib/auth';
import { confirmAction } from '@/lib/confirm';
import { fmtAgo, fmtDate, fmtDateTime } from '@/lib/format';
import { useLiveReload } from '@/lib/live';
import { toast } from '@/lib/toast';
import { RATING_LABEL, REVIEW_LINK_DAYS, REVIEW_TABS } from '@/lib/reviews';
import { useList } from '@/composables/useList';
import DataTable from '@/components/data/DataTable.vue';
import FilterSelect from '@/components/data/FilterSelect.vue';
import ListToolbar from '@/components/data/ListToolbar.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import SearchBox from '@/components/data/SearchBox.vue';
import Segmented from '@/components/data/Segmented.vue';
import Button from '@/components/ui/Button.vue';
import DateRangePicker from '@/components/ui/DateRangePicker.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import Modal from '@/components/ui/Modal.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import StatCard from '@/components/ui/StatCard.vue';
import ReviewStatusBadge from '@/components/reviews/ReviewStatusBadge.vue';
import Stars from '@/components/reviews/Stars.vue';

/**
 * /admin/reviews and /studio/reviews: the artist sees their own, admins everyone's (artist filter +
 * resend). Sales, the front desk and customers never get here (router + API both refuse).
 */
const isAdmin = computed(() => auth.user?.role === 'ADMIN');
const base = computed(() => (isAdmin.value ? '/admin' : '/studio'));
const list = useList('/reviews', { sort: '-requestedAt', filters: { status: 'all', from: '', to: '', artistId: '', reviewId: '' } });
const f = list.state.filters;

// Tiles and tab counts follow the date / artist filters, not the tab, search or single-row link.
const summary = ref(null);
async function loadSummary() {
    try {
        summary.value = await api.get('/reviews/summary', { from: f.from || undefined, to: f.to || undefined, artistId: f.artistId || undefined });
    } catch {
        summary.value = null;
    }
}
watch(() => [f.from, f.to, f.artistId], loadSummary, { immediate: true });
useLiveReload(() => (list.reload(), loadSummary()));

const artists = ref([]);
if (isAdmin.value) api.get('/appointments/form-options').then((o) => (artists.value = o.artists ?? [])).catch(() => {});

const range = computed({
    get: () => ({ from: f.from || undefined, to: f.to || undefined }),
    set: (v) => Object.assign(f, { from: v?.from ?? '', to: v?.to ?? '' }),
});
const tabs = computed(() => REVIEW_TABS.map((t) => ({ ...t, count: summary.value?.counts?.[t.value] })));
const open = ref(null);
const modalOpen = computed({ get: () => !!open.value, set: (v) => !v && (open.value = null) });

const columns = computed(() => [
    { key: 'customer', label: 'Customer', sortKey: 'customerName', primary: true, class: 'max-w-[13rem]' },
    { key: 'design', label: 'Tattoo' },
    ...(isAdmin.value ? [{ key: 'artist', label: 'Artist', hideOnMobile: true }] : []),
    { key: 'rating', label: 'Stars', sortKey: 'rating' },
    { key: 'comment', label: 'Comment', hideOnMobile: true, class: 'max-w-[13rem]' },
    { key: 'status', label: 'Status' },
    { key: 'requestedAt', label: 'Requested', sortKey: 'requestedAt', hideOnMobile: true },
    { key: 'submittedAt', label: 'Reviewed', sortKey: 'submittedAt' },
]);

function statusLine(r) {
    if (r.status === 'reviewed') return `Reviewed on ${fmtDateTime(r.submittedAt)}`;
    if (r.status === 'waiting') return `Review email sent ${fmtDateTime(r.remindedAt ?? r.requestedAt)} · waiting for ${r.customerName}. The link works until ${fmtDate(r.expiresAt)}.`;
    if (r.status === 'expired') return `The link expired on ${fmtDate(r.expiresAt)} without a review.`;
    return 'No email address for this customer, so no review was asked for.';
}

async function resend(r) {
    const ok = await confirmAction({
        title: `Email ${r.customerName} the review link again?`,
        description: `${r.email ?? 'They'} get${r.email ? 's' : ''} a new link that works for ${REVIEW_LINK_DAYS} days. The link in the earlier email stops working.`,
        confirmLabel: 'Resend',
        tone: 'primary',
    });
    if (!ok) return;
    try {
        toast.success((await api.post(`/reviews/${r.id}/resend`)).message);
        open.value = null;
        list.reload();
        loadSummary();
    } catch (e) {
        toast.error(e.message);
    }
}
const pct = (n) => (n == null ? '—' : `${n}%`);
</script>

<template>
    <PageHeader
        title="Reviews"
        :description="isAdmin ? 'What customers said about their tattoos, for every artist. Only the artist and admins can see these.' : 'What your customers said after their tattoo. Only you (and TattooMe admins) can see these.'"
    />

    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-3">
        <StatCard label="Average rating" :icon="Star" :loading="!summary" :value="summary?.average != null ? `${summary.average.toFixed(1)} / 5` : '—'" style="--i: 0">
            <template #hint>
                <Stars v-if="summary?.average != null" :rating="Math.round(summary.average)" class="align-middle" />
                <span v-else>No reviews yet</span>
            </template>
        </StatCard>
        <StatCard
            label="Reviews"
            :icon="MessageSquareQuote"
            :loading="!summary"
            :value="summary?.reviewed?.toLocaleString()"
            :hint="summary ? `${summary.counts.waiting} waiting · ${summary.counts.all} asked in total` : null"
            style="--i: 1"
        />
        <StatCard
            label="Response rate"
            :icon="Percent"
            :loading="!summary"
            :value="pct(summary?.responseRate ?? null)"
            :hint="summary ? `${summary.reviewed} of ${summary.emailed} emailed customer${summary.emailed === 1 ? '' : 's'} replied` : null"
            class="col-span-2 lg:col-span-1"
            style="--i: 2"
        />
    </div>

    <div v-if="f.reviewId" class="mb-3 flex flex-wrap items-center gap-2 rounded-xl border bg-primary-soft/40 px-3 py-2 text-[13px]">
        <span>Showing the review from your notification.</span>
        <Button size="xs" variant="outline" title="Shows every review again." @click="f.reviewId = ''"><X /> Show all reviews</Button>
    </div>

    <ListToolbar>
        <SearchBox v-model="list.state.q" placeholder="Search customer, design or comment" />
        <DateRangePicker v-model="range" />
        <FilterSelect v-if="isAdmin" v-model="f.artistId" label="Artist" :options="artists.map((a) => ({ value: String(a.id), label: a.name }))" />
    </ListToolbar>
    <div class="mb-3 flex">
        <Segmented v-model="f.status" label="Status" :options="tabs" />
    </div>

    <DataTable :list="list" :columns="columns" clickable :row-class="(r) => f.reviewId && String(r.id) === String(f.reviewId) && 'bg-primary-soft/40'" @row-click="(r) => (open = r)">
        <template #cell-customer="{ row }">
            <div class="min-w-0">
                <p class="truncate font-medium capitalize">{{ row.customerName }}</p>
                <p class="truncate text-xs text-muted-foreground">{{ row.email ?? 'No email' }}</p>
            </div>
        </template>
        <template #cell-design="{ row }">
            <div class="min-w-0">
                <p class="truncate">{{ row.designName ?? 'Tattoo' }}</p>
                <RouterLink v-if="row.appointment" :to="`${base}/appointments/${row.appointment.id}`" class="tabular text-xs font-medium text-primary hover:underline" @click.stop>#{{ row.appointment.identifier }}</RouterLink>
                <p v-else class="text-xs text-muted-foreground">Same-day walk-in</p>
            </div>
        </template>
        <template #cell-artist="{ row }"><span class="text-muted-foreground">{{ row.artist.name }}</span></template>
        <template #cell-rating="{ row }">
            <Stars v-if="row.rating" :rating="row.rating" />
            <span v-else class="text-muted-foreground">—</span>
        </template>
        <template #cell-comment="{ row }">
            <p v-if="row.comment" class="line-clamp-2 text-[13px]">{{ row.comment }}</p>
            <span v-else class="text-muted-foreground">—</span>
        </template>
        <template #cell-status="{ row }"><ReviewStatusBadge :status="row.status" /></template>
        <template #cell-requestedAt="{ row }">
            <span class="whitespace-nowrap text-muted-foreground" :title="fmtDateTime(row.requestedAt)">{{ fmtDate(row.requestedAt) }}</span>
        </template>
        <template #cell-submittedAt="{ row }">
            <span v-if="row.submittedAt" class="whitespace-nowrap text-muted-foreground" :title="fmtDateTime(row.submittedAt)">{{ fmtAgo(row.submittedAt) }}</span>
            <span v-else class="text-muted-foreground">—</span>
        </template>
        <template v-if="isAdmin" #actions="{ row }">
            <RowMenu v-if="row.canResend" :label="`Actions for ${row.customerName}'s review`">
                <MenuItem :icon="Send" @select="resend(row)">Resend review email</MenuItem>
            </RowMenu>
        </template>
        <template #empty>
            <EmptyState :icon="Star" title="No reviews here yet" body="When a tattoo is marked as done, the customer gets an email asking how it went. Their reviews show up here." />
        </template>
    </DataTable>

    <Modal
        v-model:open="modalOpen"
        :title="open ? `${open.customerName}'s review` : 'Review'"
        :description="open ? `${open.designName ?? 'Tattoo'}${open.appointment ? ` · #${open.appointment.identifier}` : ' · same-day walk-in'}${isAdmin ? ` · ${open.artist.name}` : ''}` : null"
    >
        <div v-if="open" class="space-y-4 text-sm">
            <div class="flex flex-wrap items-center gap-2">
                <ReviewStatusBadge :status="open.status" />
                <template v-if="open.rating">
                    <Stars :rating="open.rating" size="size-5" />
                    <span class="font-medium">{{ RATING_LABEL[open.rating] }}</span>
                </template>
            </div>
            <blockquote v-if="open.comment" class="whitespace-pre-line rounded-xl border bg-muted/40 p-3 leading-relaxed">{{ open.comment }}</blockquote>
            <p v-else-if="open.status === 'reviewed'" class="text-muted-foreground">No comment, just stars.</p>
            <p class="text-[13px] text-muted-foreground">{{ statusLine(open) }}</p>
            <dl class="grid grid-cols-2 gap-x-4 gap-y-1 text-[13px]">
                <dt class="text-muted-foreground">Requested</dt>
                <dd>{{ fmtDateTime(open.requestedAt) }}</dd>
                <template v-if="open.remindedAt">
                    <dt class="text-muted-foreground">Sent again</dt>
                    <dd>{{ fmtDateTime(open.remindedAt) }}</dd>
                </template>
                <dt class="text-muted-foreground">Reviewed</dt>
                <dd>{{ open.submittedAt ? fmtDateTime(open.submittedAt) : '—' }}</dd>
            </dl>
        </div>
        <template v-if="open" #footer>
            <Button variant="outline" @click="open = null">Close</Button>
            <Button v-if="isAdmin && open.canResend" title="Emails the customer a new review link that works for 30 days." @click="resend(open)"><Send /> Resend review email</Button>
        </template>
    </Modal>
</template>
