<script setup>
import { computed, ref, watch } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { format } from 'date-fns';
import { ArrowLeft, Banknote, CalendarDays, Copy, FileText, MessageSquareQuote, NotebookPen, Printer, Wallet } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { auth } from '@/lib/auth';
import { fmtDate } from '@/lib/format';
import { toast } from '@/lib/toast';
import { cn, money, wall } from '@/lib/utils';
import { formatPhone } from '@/lib/customer/constants';
import { phoneHref } from '@/lib/customers';
import { useRequest } from '@/composables/useRequest';
import DataTable from '@/components/data/DataTable.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import LoadError from '@/components/ui/LoadError.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import StatCard from '@/components/ui/StatCard.vue';
import Tabs from '@/components/ui/Tabs.vue';
import Textarea from '@/components/ui/Textarea.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import ApptStatusBadge from '@/components/appointments/ApptStatusBadge.vue';
import AppointmentFormSheet from '@/components/appointments/AppointmentFormSheet.vue';
import AppointmentSheet from '@/components/appointments/AppointmentSheet.vue';
import InstallmentModal from '@/components/money/InstallmentModal.vue';
import CustomerTypeBadge from '@/components/quotes/CustomerTypeBadge.vue';
import QuoteStatusBadge from '@/components/quotes/QuoteStatusBadge.vue';
import CustomerJourney from '@/components/customers/CustomerJourney.vue';
import ArtworkGallery from '@/components/customers/ArtworkGallery.vue';

/**
 * Studio › Client profile (tattoome-next bookings ClientProfile): details, private note, and the
 * viewer's appointments / payments / consent forms / quotes / artworks with this customer.
 */
const props = defineProps({ id: { type: [String, Number], required: true } });
const route = useRoute();
const base = '/studio';
const multiArtist = computed(() => auth.user?.role === 'SALES' || auth.user?.role === 'ADMIN');
const artistId = computed(() => (/^\d+$/.test(String(route.query.artistId ?? '')) ? String(route.query.artistId) : null));
const back = { to: '/studio/customers', label: 'Customers' };

const q = useRequest(() => api.get(`/customers/${props.id}`, artistId.value ? { artistId: artistId.value } : undefined), { deps: () => [props.id, artistId.value] });
const p = computed(() => q.data.value);
const c = computed(() => p.value?.customer);
const tab = ref('appointments');

const fmtDay = (v, pattern) => (v ? format(wall(`${String(v).slice(0, 10)}T00:00:00`), pattern) : '—');
const fmtWall = (v) => (v ? format(wall(v), 'EEE, MMM d, yyyy · h:mm a') : 'Walk-in');

// Private note.
const note = ref('');
const savingNote = ref(false);
watch(() => c.value?.note, (v) => (note.value = v ?? ''), { immediate: true });
const noteDirty = computed(() => note.value !== (c.value?.note ?? ''));
async function saveNote() {
    savingNote.value = true;
    try {
        const r = await api.put(`/customers/${props.id}/note`, { note: note.value || null });
        toast.success(r.message);
        q.reload();
    } catch (e) {
        toast.error(e.message);
    } finally {
        savingNote.value = false;
    }
}

// Appointment quick view and copy.
const openAppt = ref(null);
const copy = ref({ open: false, id: null });
const copyById = (appointmentId) => {
    if (p.value.appointments.some((a) => a.id === appointmentId)) copy.value = { open: true, id: appointmentId };
    else toast.error("That appointment isn't available to copy.");
};

// Installment on a payment (loads the payment detail first, like the payments page).
const installment = ref({ open: false, payment: null });
async function addInstallment(paymentId) {
    try {
        installment.value = { open: true, payment: await api.get(`/money/payments/${paymentId}`) };
    } catch (e) {
        toast.error(e.message);
    }
}
const invoiceUrl = (paymentId) => api.url(`/money/payments/${paymentId}/invoice`);

const tabs = computed(() => [
    { value: 'appointments', label: 'Appointments', count: p.value?.appointments.length },
    { value: 'payments', label: 'Payments', count: p.value?.payments.rows.length },
    { value: 'forms', label: 'Medical forms', count: p.value?.forms.length },
    { value: 'quotes', label: 'Quotes', count: p.value?.quotes.length },
    { value: 'artworks', label: 'Artworks', count: p.value?.stats.artworks },
]);
const apptColumns = computed(() => [
    { key: 'design', label: 'Appointment', primary: true },
    { key: 'start', label: 'Date & time' },
    ...(multiArtist.value ? [{ key: 'artist', label: 'Artist', hideOnMobile: true }] : []),
    { key: 'quote', label: 'Quote', align: 'right', hideOnMobile: true },
    { key: 'status', label: 'Status' },
    { key: 'booked', label: 'Booked', hideOnMobile: true },
]);
const paymentColumns = [
    { key: 'design', label: 'Design', primary: true },
    { key: 'date', label: 'Date' },
    { key: 'invoice', label: 'Invoice', class: 'whitespace-nowrap' },
    { key: 'price', label: 'Price', align: 'right', hideOnMobile: true },
    { key: 'paid', label: 'Paid', align: 'right' },
    { key: 'due', label: 'Due', align: 'right' },
    { key: 'tips', label: 'Tips', align: 'right', hideOnMobile: true },
    { key: 'fees', label: 'CC fees', align: 'right', hideOnMobile: true },
    { key: 'methods', label: 'Method', hideOnMobile: true },
    { key: 'shop', label: 'Shop', align: 'right', hideOnMobile: true },
    { key: 'artist', label: 'Artist', align: 'right', hideOnMobile: true },
];
const formColumns = [
    { key: 'date', label: 'Date', primary: true },
    { key: 'appointment', label: 'Appointment' },
];
const quoteColumns = computed(() => [
    { key: 'design', label: 'Quote', primary: true },
    { key: 'created', label: 'Created' },
    ...(multiArtist.value ? [{ key: 'artist', label: 'Artist', hideOnMobile: true }] : []),
    { key: 'price', label: 'Price', align: 'right' },
    { key: 'status', label: 'Status' },
]);
const totals = computed(() => {
    const t = p.value?.payments.totals;
    return t
        ? [
              ['Total price', t.price],
              ['Paid', t.paid],
              ['Due', t.due],
              ['Tips', t.tips],
              ['CC fees', t.fees],
              ['Shop', t.shop],
              ['Artist', t.artist],
          ]
        : [];
});
const info = computed(() => {
    const x = c.value;
    if (!x) return [];
    return [
        { label: 'Name', value: [x.firstName, x.lastName].filter(Boolean).join(' ') || null },
        { label: 'Phone', value: x.phone ? formatPhone(x.phone) : null, href: x.phone ? phoneHref(x.phone) : null, tabular: true },
        { label: 'Email', value: x.email, href: `mailto:${x.email}`, breakAll: true },
        { label: 'Address', value: [x.address, x.address2, x.city, x.state, x.zipcode, x.country].filter(Boolean).join(', ') || null },
        { label: 'Date of birth', value: x.dob ? fmtDay(x.dob, 'MM-dd-yyyy') : null },
        { label: 'Sex', value: x.sex ? x.sex.charAt(0) + x.sex.slice(1).toLowerCase() : null },
    ];
});
</script>

<template>
    <div v-if="q.loading.value && !p" class="space-y-5">
        <Skeleton class="h-20 w-full max-w-md rounded-xl" />
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <Skeleton v-for="i in 4" :key="i" class="h-24 rounded-xl" />
        </div>
        <Skeleton class="h-72 rounded-xl" />
    </div>

    <div v-else-if="q.error.value && !p">
        <PageHeader title="Client profile" :back="back" />
        <Card>
            <LoadError :error="q.error.value" :title="q.error.value?.status === 404 ? 'Client not found' : 'Couldn\'t load this client'" @retry="q.reload()" />
        </Card>
    </div>

    <div v-else-if="p">
        <!-- Header (PageHeader with the avatar in the title) -->
        <div class="mb-6 animate-page space-y-2">
            <RouterLink :to="back.to" class="inline-flex items-center gap-1 text-[13px] font-medium text-muted-foreground transition-colors hover:text-foreground">
                <ArrowLeft class="size-3.5" /> {{ back.label }}
            </RouterLink>
            <div class="min-w-0 space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-semibold tracking-tight">
                        <span class="flex items-center gap-3">
                            <UserAvatar :name="c.name" :src="c.avatarUrl" class="size-11 ring-0" />
                            <span>{{ c.name }}</span>
                        </span>
                    </h1>
                    <CustomerTypeBadge :walk-in="c.isWalkIn" />
                </div>
                <p class="text-sm text-muted-foreground">{{ c.convertedDate ? `Converted as customer ${fmtDay(c.convertedDate, 'MM-dd-yyyy')}` : `Client since ${fmtDate(c.createdAt)}` }}</p>
            </div>
        </div>

        <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <StatCard label="Appointments" :value="p.stats.appointments" :hint="`${p.stats.upcoming} upcoming`" :icon="CalendarDays" :style="{ '--i': 0 }" />
            <StatCard label="Total paid" :value="money(p.stats.totalSpent)" :icon="Wallet" :style="{ '--i': 1 }" />
            <StatCard label="Balance due" :value="money(p.stats.balanceDue)" :icon="Wallet" :style="{ '--i': 2 }" />
            <StatCard label="Medical forms" :value="p.stats.forms" :icon="FileText" :style="{ '--i': 3 }" />
        </div>

        <div class="grid items-start gap-4 lg:grid-cols-[1fr_20rem]">
            <div class="min-w-0">
                <Tabs v-model="tab" :tabs="tabs">
                    <template #appointments>
                        <DataTable :rows="p.appointments" :columns="apptColumns" clickable empty-title="No appointments yet" @row-click="(a) => (openAppt = a.id)">
                            <template #cell-design="{ row }">
                                <span class="block min-w-0">
                                    <span class="block max-w-56 truncate font-medium">{{ row.designName ?? 'Appointment' }}</span>
                                    <span class="tabular block text-xs text-muted-foreground">#{{ row.identifier }}</span>
                                </span>
                            </template>
                            <template #cell-start="{ row }"><span class="tabular">{{ fmtWall(row.localStart) }}</span></template>
                            <template #cell-artist="{ row }"><span class="text-muted-foreground">{{ row.artist?.name ?? '—' }}</span></template>
                            <template #cell-quote="{ row }">{{ money(row.totalQuote) }}</template>
                            <template #cell-status="{ row }"><ApptStatusBadge :status="row.status" /></template>
                            <template #cell-booked="{ row }"><span class="text-muted-foreground">{{ fmtDate(row.createdAt) }}</span></template>
                            <template #actions="{ row }">
                                <Button variant="ghost" size="icon-sm" aria-label="Copy appointment" title="Copy appointment" @click.stop="copy = { open: true, id: row.id }"><Copy /></Button>
                            </template>
                            <template #empty><EmptyState :icon="CalendarDays" title="No appointments yet" /></template>
                        </DataTable>
                    </template>

                    <template #payments>
                        <Card v-if="p.payments.rows.length" class="overflow-hidden">
                            <dl class="grid grid-cols-2 gap-x-4 gap-y-3 px-4 py-4 sm:grid-cols-4 sm:px-5 xl:grid-cols-7">
                                <div v-for="[label, v] in totals" :key="label">
                                    <dt class="text-xs text-muted-foreground">{{ label }}</dt>
                                    <dd :class="cn('tabular text-sm font-semibold', label === 'Due' && v > 0 && 'text-danger')">{{ money(v) }}</dd>
                                </div>
                            </dl>
                            <div class="[&_.card]:rounded-none [&_.card]:border-0 [&_.card]:border-t [&_.card]:shadow-none">
                                <DataTable :rows="p.payments.rows" :columns="paymentColumns">
                                    <template #cell-design="{ row }"><span class="block max-w-48 truncate font-medium">{{ row.design ?? '—' }}</span></template>
                                    <template #cell-date="{ row }"><span class="tabular">{{ row.date ? fmtDay(row.date, 'MM/dd/yyyy') : '—' }}</span></template>
                                    <template #cell-invoice="{ row }">
                                        <div class="flex items-center gap-1.5">
                                            <Button
                                                type="button"
                                                size="icon-sm"
                                                variant="outline"
                                                :disabled="row.due <= 0"
                                                :aria-label="row.due > 0 ? `Add installment (${money(row.due)} due)` : 'Paid in full'"
                                                :title="row.due > 0 ? `Add installment (${money(row.due)} due)` : 'Paid in full'"
                                                @click="addInstallment(row.id)"
                                            >
                                                <Banknote />
                                            </Button>
                                            <Button size="icon-sm" :href="invoiceUrl(row.id)" target="_blank" aria-label="Print invoice" title="Print invoice"><Printer /></Button>
                                        </div>
                                    </template>
                                    <template #cell-price="{ row }">{{ money(row.price) }}</template>
                                    <template #cell-paid="{ row }"><span class="font-medium">{{ money(row.paid) }}</span></template>
                                    <template #cell-due="{ row }"><span :class="row.due > 0 ? 'font-medium text-danger' : 'text-muted-foreground'">{{ money(row.due) }}</span></template>
                                    <template #cell-tips="{ row }">{{ money(row.tips) }}</template>
                                    <template #cell-fees="{ row }">{{ money(row.fees) }}</template>
                                    <template #cell-methods="{ row }">{{ row.methods.join(', ') || '—' }}</template>
                                    <template #cell-shop="{ row }">{{ money(row.shop) }}</template>
                                    <template #cell-artist="{ row }">{{ money(row.artist) }}</template>
                                    <template #actions="{ row }">
                                        <Button v-if="row.appointmentId" variant="ghost" size="icon-sm" aria-label="Copy appointment" title="Copy appointment" @click.stop="copyById(row.appointmentId)"><Copy /></Button>
                                    </template>
                                </DataTable>
                            </div>
                        </Card>
                        <Card v-else><EmptyState :icon="Wallet" title="No payments done yet" /></Card>
                    </template>

                    <template #forms>
                        <DataTable :rows="p.forms" :columns="formColumns">
                            <template #cell-date="{ row }">
                                <span class="flex items-center gap-3">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-primary-soft text-primary"><FileText class="size-4" /></span>
                                    <span class="min-w-0">
                                        <span class="tabular block font-medium">{{ fmtDay(row.date, 'MM/dd/yyyy') }}</span>
                                        <span class="block text-xs text-muted-foreground">Consent &amp; medical history</span>
                                    </span>
                                </span>
                            </template>
                            <template #cell-appointment="{ row }">
                                <span v-if="row.appointmentIdentifier" class="tabular">#{{ row.appointmentIdentifier }}</span>
                                <Badge v-else tone="success">Walk-in</Badge>
                            </template>
                            <template #actions="{ row }">
                                <Button size="sm" variant="outline" :to="`${base}/medical-forms/${row.id}`"><FileText /> PDF</Button>
                            </template>
                            <template #empty><EmptyState :icon="FileText" title="No medical forms found" /></template>
                        </DataTable>
                    </template>

                    <template #quotes>
                        <DataTable :rows="p.quotes" :columns="quoteColumns" :row-to="(x) => (x.isWalkIn ? `${base}/walk-ins` : `${base}/quotes/${x.id}`)">
                            <template #cell-design="{ row }"><span class="block max-w-56 truncate font-medium">{{ row.designName ?? (row.isWalkIn ? 'Walk-in' : 'Quote') }}</span></template>
                            <template #cell-created="{ row }"><span class="text-muted-foreground">{{ fmtDate(row.createdAt) }}</span></template>
                            <template #cell-artist="{ row }"><span class="text-muted-foreground">{{ row.artist.name }}</span></template>
                            <template #cell-price="{ row }">{{ money(row.price) }}</template>
                            <template #cell-status="{ row }">
                                <Badge v-if="row.isWalkIn" tone="success">Walk-in</Badge>
                                <QuoteStatusBadge v-else :status="row.status" />
                            </template>
                            <template #empty><EmptyState :icon="MessageSquareQuote" title="No quotes yet" /></template>
                        </DataTable>
                    </template>

                    <template #artworks>
                        <Card>
                            <CardBody><ArtworkGallery :customer-id="Number(id)" :artist-id="artistId" /></CardBody>
                        </Card>
                    </template>
                </Tabs>
            </div>

            <div class="space-y-4 lg:sticky lg:top-20">
                <Card>
                    <CardHeader title="Client information" />
                    <CardBody>
                        <dl class="grid gap-x-6 gap-y-4">
                            <div v-for="it in info" :key="it.label" class="min-w-0">
                                <dt class="text-xs font-medium text-muted-foreground">{{ it.label }}</dt>
                                <dd class="mt-1 text-sm">
                                    <a v-if="it.href && it.value" :href="it.href" :class="cn('hover:underline', it.tabular && 'tabular', it.breakAll && 'break-all')">{{ it.value }}</a>
                                    <template v-else>{{ it.value ?? '—' }}</template>
                                </dd>
                            </div>
                        </dl>
                    </CardBody>
                </Card>
                <CustomerJourney :steps="p.journey" panel="/studio" />
                <Card>
                    <CardHeader title="Private note" description="Only you and your team see this.">
                        <template #actions><NotebookPen class="size-4 text-muted-foreground" /></template>
                    </CardHeader>
                    <CardBody class="space-y-3">
                        <Textarea v-model="note" rows="4" :maxlength="5000" placeholder="Allergies, preferences, skin notes…" aria-label="Private note" />
                        <div class="flex items-center justify-between">
                            <span class="tabular text-xs text-muted-foreground">{{ note.length }}/5000</span>
                            <Button size="sm" :disabled="!noteDirty" :loading="savingNote" loading-text="Saving" @click="saveNote">Save note</Button>
                        </div>
                    </CardBody>
                </Card>
            </div>
        </div>

        <InstallmentModal v-model:open="installment.open" :payment="installment.payment" @saved="q.reload()" />
        <AppointmentSheet v-model:id="openAppt" @copy="(a) => ((openAppt = null), (copy = { open: true, id: a.id }))" />
        <AppointmentFormSheet v-model:open="copy.open" mode="copy" :source-id="copy.id" @saved="q.reload()" />
    </div>
</template>
