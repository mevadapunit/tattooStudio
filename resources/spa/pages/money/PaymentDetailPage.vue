<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Archive, ArchiveRestore, Ban, CheckCircle2, CircleDashed, FileDown, HandCoins, ImagePlus, Mail, MoreHorizontal, Pencil, Printer, Trash2, UserRound, Wallet } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { toast } from '@/lib/toast';
import { fmtDate, fmtDateTime } from '@/lib/format';
import { money } from '@/lib/utils';
import { hasEmail, isCard, moneyRole, payMethodLabel, usePanelBase } from '@/lib/money';
import PageHeader from '@/components/data/PageHeader.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import MenuSeparator from '@/components/ui/MenuSeparator.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import StatCard from '@/components/ui/StatCard.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import Tooltip from '@/components/ui/Tooltip.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import MedicalCell from '@/components/appointments/MedicalCell.vue';
import AftercareStep from '@/components/money/AftercareStep.vue';
import EditPaymentSheet from '@/components/money/EditPaymentSheet.vue';
import InstallmentModal from '@/components/money/InstallmentModal.vue';
import MoneyGate from '@/components/money/MoneyGate.vue';
import PaymentStatusBadge from '@/components/money/PaymentStatusBadge.vue';
import SumRow from '@/components/money/SumRow.vue';

const props = defineProps({ id: { type: [String, Number], required: true } });
const route = useRoute();
const router = useRouter();
const base = usePanelBase();
const { multi, studioAdmin } = moneyRole();
const p = ref(null);
const error = ref(null);
const editing = ref(false);
const installmentFor = ref(null);

async function load() {
    try {
        p.value = await api.get(`/money/payments/${props.id}`);
    } catch (e) {
        error.value = e;
    }
}
onMounted(async () => {
    await load();
    // ?installment=1 (appointments "Add installment") opens the modal once.
    if (route.query.installment === '1') {
        installmentFor.value = Number(props.id);
        router.replace({ query: { ...route.query, installment: undefined } });
    }
});
watch(() => props.id, load);
const t = computed(() => p.value?.totals);
const paidPct = computed(() => (t.value?.price > 0 ? Math.min(100, (t.value.paid / t.value.price) * 100) : 0));

async function run(fn) {
    try {
        const r = await fn();
        if (r?.message) toast.success(r.message);
        await load();
    } catch (e) {
        toast.error(e.message);
    }
}
async function reimburse(e) {
    const ok = await confirmAction(
        e.reimbursed
            ? { title: 'Mark as not reimbursed?', description: 'This card payment goes back to waiting for the shop to pay the artist.', confirmLabel: 'Mark not reimbursed' }
            : { title: 'Mark as reimbursed?', description: 'Records that the shop has paid the artist for this card payment.', confirmLabel: 'Mark reimbursed', tone: 'primary' },
    );
    if (ok) run(() => api.post(`/money/payments/${p.value.id}/installments/${e.index}/reimburse`, { reimbursed: !e.reimbursed }));
}
async function deleteEntry(e) {
    if (await confirmAction({ title: 'Delete this installment?', description: `${money(e.amount)} (${payMethodLabel(e.method)}) will be removed and the totals recalculated.`, confirmLabel: 'Delete installment', tone: 'danger' }))
        run(() => api.delete(`/money/payments/${p.value.id}/installments/${e.index}`));
}
async function clearCc() {
    const fee = t.value.ccFeesPending + t.value.tipFeePending;
    if (await confirmAction({ title: 'Clear card reimbursement?', description: `Marks every card payment on ${p.value.invoiceNumber} as reimbursed to the artist${fee ? ` (${money(fee)} in card fees settled)` : ''}.`, confirmLabel: 'Clear reimbursement', tone: 'primary' }))
        run(() => api.post(`/money/payments/${p.value.id}/clear-cc`));
}
async function setArchived(archived) {
    const ok = await confirmAction(archived ? { title: `Archive ${p.value.invoiceNumber}?`, description: 'Archived payments are hidden from the active list. You can restore them any time.', confirmLabel: 'Archive' } : { title: `Restore ${p.value.invoiceNumber}?`, description: 'It moves back to the active payments list.', confirmLabel: 'Restore' });
    if (ok) run(() => api.post('/money/payments/archive', { ids: [p.value.id], archived }));
}
async function sendReceipt() {
    if (await confirmAction({ title: 'Email the receipt?', description: `${p.value.customer.name} gets the receipt for this payment by email.`, confirmLabel: 'Send receipt', tone: 'primary' })) run(() => api.post(`/money/payments/${p.value.id}/receipt`));
}
async function remove() {
    if (!(await confirmAction({ title: `Delete ${p.value.invoiceNumber}?`, description: 'The payment and its installment history are removed permanently. The appointment is kept.', confirmLabel: 'Delete payment', tone: 'danger' }))) return;
    try {
        toast.success((await api.delete(`/money/payments/${p.value.id}`)).message);
        router.push(`${base.value}/payments`);
    } catch (e) {
        toast.error(e.message);
    }
}
const printHref = computed(() => router.resolve(`${base.value}/payments/${props.id}/invoice?print=1`).href);
const entryDate = (e) => (e.synthetic || e.date.length <= 10 ? fmtDate(e.date) : fmtDateTime(e.date.replace(' ', 'T')));
</script>

<template>
    <MoneyGate>
        <div v-if="error" class="card">
            <EmptyState :icon="Wallet" title="Payment not found" body="It may have been deleted, or it belongs to another artist.">
                <template #action><Button variant="outline" size="sm" :to="`${base}/payments`">Back to payments</Button></template>
            </EmptyState>
        </div>
        <div v-else-if="!p" class="space-y-5">
            <div class="space-y-2"><Skeleton class="h-3 w-20" /><Skeleton class="h-7 w-56" /><Skeleton class="h-4 w-72" /></div>
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4"><Skeleton v-for="i in 4" :key="i" class="h-24 rounded-xl" /></div>
            <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_320px]"><Skeleton class="h-80 rounded-xl" /><Skeleton class="h-80 rounded-xl" /></div>
        </div>
        <template v-else>
            <PageHeader :back="{ to: `${base}/payments`, label: 'Payments' }" :title="p.invoiceNumber" :description="`${p.customer.name} · ${p.design ?? 'Tattoo'} · ${fmtDate(p.date)}`">
                <template #meta><PaymentStatusBadge :status="p.status" :archived="p.isArchived" /></template>
                <template #actions>
                    <Button v-if="t.due > 0" size="sm" @click="installmentFor = p.id"><HandCoins /> Add installment</Button>
                    <Button size="sm" variant="outline" :href="printHref" target="_blank"><Printer /> Print</Button>
                    <Button size="sm" variant="outline" :href="api.url(`/money/payments/${p.id}/invoice.pdf`)"><FileDown /> PDF</Button>
                    <RowMenu label="More actions">
                        <template #trigger><Button variant="outline" size="icon-sm" aria-label="More actions"><MoreHorizontal /></Button></template>
                        <MenuItem :icon="Pencil" @select="editing = true">Edit payment</MenuItem>
                        <MenuItem :icon="Mail" :disabled="!hasEmail(p.customer.email)" @select="sendReceipt">Email receipt</MenuItem>
                        <MenuSeparator />
                        <MenuItem :icon="ImagePlus" :to="`${base}/artworks?new=1&paymentId=${p.id}`">Upload artwork from this job</MenuItem>
                        <MenuItem :icon="UserRound" :to="`${base}/customers/${p.customer.id}`">Customer profile & consent</MenuItem>
                        <MenuItem v-if="t.hasPendingCard" :icon="Ban" @select="clearCc">Clear CC reimbursement</MenuItem>
                        <MenuSeparator />
                        <MenuItem v-if="p.isArchived" :icon="ArchiveRestore" @select="setArchived(false)">Restore from archive</MenuItem>
                        <MenuItem v-else :icon="Archive" :disabled="t.due > 0" @select="setArchived(true)">{{ t.due > 0 ? 'Archive (balance due)' : 'Archive' }}</MenuItem>
                        <MenuItem :icon="Trash2" tone="danger" @select="remove">Delete payment</MenuItem>
                    </RowMenu>
                </template>
            </PageHeader>

            <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
                <StatCard :style="{ '--i': 0 }" label="Price" :value="money(t.price)" />
                <StatCard :style="{ '--i': 1 }" label="Paid" :value="money(t.paid)">
                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-muted"><div class="h-full rounded-full bg-success transition-[width] duration-500" :style="{ width: `${paidPct}%` }" /></div>
                </StatCard>
                <StatCard :style="{ '--i': 2 }" label="Balance due" :hint="t.due > 0 ? 'Add an installment when paid' : 'Paid in full'">
                    <template #value><span :class="t.due > 0 && 'text-danger'">{{ money(t.due) }}</span></template>
                </StatCard>
                <StatCard :style="{ '--i': 3 }" label="Tips" :value="money(t.tips)" :hint="p.tipMethod ? payMethodLabel(p.tipMethod) : null" />
            </div>
            <AftercareStep class="mb-5" :payment-id="p.id" :state="p.aftercare" :name="p.customer.name" :email="hasEmail(p.customer.email) ? p.customer.email : null" @sent="load" />

            <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_320px]">
                <div class="min-w-0 space-y-5">
                    <Card class="overflow-hidden">
                        <div class="flex items-start justify-between gap-3 px-5 pt-5">
                            <div>
                                <h2 class="text-base font-semibold">Payment history</h2>
                                <p class="text-[13px] text-muted-foreground">{{ p.log.length }} entr{{ p.log.length === 1 ? 'y' : 'ies' }} · card entries stay pending until reimbursed</p>
                            </div>
                            <Button v-if="t.due > 0" size="sm" variant="soft" @click="installmentFor = p.id"><HandCoins /> Installment</Button>
                        </div>
                        <div v-if="!p.log.length" class="p-5"><EmptyState :icon="Wallet" title="No payments recorded yet" body="Add an installment when the customer pays." /></div>
                        <div v-else class="overflow-x-auto">
                            <table class="mt-3 w-full text-sm">
                                <thead class="border-y bg-muted/40 text-left text-xs text-muted-foreground">
                                    <tr><th class="px-5 py-2.5 font-medium">Payment</th><th class="px-3 py-2.5 font-medium">Paid at</th><th class="px-3 py-2.5 text-right font-medium">Tip</th><th class="px-3 py-2.5 font-medium">Status</th><th class="w-12" /></tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(e, i) in p.log" :key="`${e.index}-${i}`" class="border-b last:border-0">
                                        <td class="px-5 py-3">
                                            <span class="flex min-w-0 items-center gap-3">
                                                <span :class="['grid size-8 shrink-0 place-items-center rounded-full text-xs font-semibold', isCard(e.method) ? 'bg-primary-soft text-primary' : 'bg-success-soft text-success']">{{ i + 1 }}</span>
                                                <span class="font-medium"><span class="tabular">{{ money(e.amount) }}</span> · {{ payMethodLabel(e.method) }}<span v-if="e.label" class="ml-1.5 text-xs font-normal text-muted-foreground">({{ e.label }})</span></span>
                                            </span>
                                        </td>
                                        <td class="tabular px-3 py-3 text-muted-foreground">{{ entryDate(e) }}</td>
                                        <td class="px-3 py-3 text-right">
                                            <span v-if="e.tips > 0" class="block">{{ money(e.tips) }}<span v-if="e.tipMethod" class="text-muted-foreground"> · {{ payMethodLabel(e.tipMethod) }}</span><span v-if="e.tipCcFee > 0" class="block text-xs text-muted-foreground">fee {{ money(e.tipCcFee) }}</span></span>
                                            <span v-else class="text-muted-foreground">—</span>
                                        </td>
                                        <td class="px-3 py-3">
                                            <Tooltip v-if="isCard(e.method)" :content="e.synthetic ? 'Legacy entry' : e.reimbursed ? 'Click to mark as not reimbursed' : 'Click when the shop has paid the artist'">
                                                <button type="button" :disabled="e.synthetic" :class="['inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset transition', e.reimbursed ? 'bg-success-soft text-success ring-success/20' : 'bg-warning-soft text-[oklch(0.5_0.12_75)] ring-warning/25 hover:brightness-95 dark:text-warning']" @click="reimburse(e)">
                                                    <CheckCircle2 v-if="e.reimbursed" class="size-3.5" /><CircleDashed v-else class="size-3.5" /> {{ e.reimbursed ? 'Reimbursed' : 'Reimburse' }}
                                                </button>
                                            </Tooltip>
                                            <Badge v-else tone="neutral">Settled</Badge>
                                        </td>
                                        <td class="pr-3 text-right"><Button v-if="!e.synthetic" variant="ghost" size="icon-sm" class="text-muted-foreground hover:text-danger" aria-label="Delete entry" @click="deleteEntry(e)"><Trash2 /></Button></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </Card>

                    <Card>
                        <CardHeader title="Details" />
                        <CardBody>
                            <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                                <div><dt class="text-xs text-muted-foreground">Customer</dt><dd class="mt-0.5 flex items-center gap-2 font-medium">{{ p.customer.name }}<Badge v-if="p.customer.walkIn" tone="neutral">Walk-in</Badge></dd></div>
                                <div><dt class="text-xs text-muted-foreground">Contact</dt><dd class="mt-0.5">{{ [hasEmail(p.customer.email) ? p.customer.email : null, p.customer.phone].filter(Boolean).join(' · ') || '—' }}</dd></div>
                                <div>
                                    <dt class="text-xs text-muted-foreground">Appointment</dt>
                                    <dd class="mt-0.5">
                                        <span v-if="p.appointment" class="flex flex-wrap items-center gap-2"><RouterLink :to="`${base}/appointments/${p.appointment.id}`" class="font-medium text-primary hover:underline">#{{ p.appointment.identifier }}</RouterLink><StatusBadge v-if="p.appointment.status" :status="p.appointment.status" /></span>
                                        <template v-else>Walk-in</template>
                                    </dd>
                                </div>
                                <div><dt class="text-xs text-muted-foreground">Medical form</dt><dd class="mt-0.5"><MedicalCell context="payment" :submitted="p.consent.submitted" :form-id="p.consent.formId" :target="p.consent.quoteId ? { quoteId: p.consent.quoteId } : p.appointment ? { appointmentId: p.appointment.id } : null" :can-view="!studioAdmin" @sent="load" /></dd></div>
                                <div><dt class="text-xs text-muted-foreground">Job date</dt><dd class="mt-0.5">{{ fmtDate(p.date) }}</dd></div>
                                <div><dt class="text-xs text-muted-foreground">Design</dt><dd class="mt-0.5">{{ p.design || '—' }}</dd></div>
                                <div><dt class="text-xs text-muted-foreground">Placement</dt><dd class="mt-0.5">{{ p.placement || '—' }}</dd></div>
                                <div v-if="multi && p.artist"><dt class="text-xs text-muted-foreground">Artist</dt><dd class="mt-0.5">{{ p.artist.name }}</dd></div>
                                <div><dt class="text-xs text-muted-foreground">Recorded by</dt><dd class="mt-0.5">{{ p.recordedBy?.name ?? '—' }}</dd></div>
                                <div class="sm:col-span-2"><dt class="text-xs text-muted-foreground">Notes</dt><dd class="mt-0.5 whitespace-pre-line">{{ p.notes || '—' }}</dd></div>
                            </dl>
                        </CardBody>
                    </Card>
                </div>

                <aside class="space-y-5">
                    <Card>
                        <CardHeader title="Split" :description="p.artist ? `Shop ${p.artist.shopPercentage}% · artist ${100 - p.artist.shopPercentage}%` : null" />
                        <CardBody class="space-y-0.5">
                            <div class="mb-3 flex h-2 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                                <span class="h-full bg-[var(--chart-1)]" :style="{ width: `${t.paid ? (t.artistAmount / t.paid) * 100 : 0}%` }" />
                                <span class="h-full flex-1 border-l-2 border-card bg-[var(--chart-2)]" />
                            </div>
                            <SumRow label="Artist share" :value="money(t.artistAmount)" />
                            <SumRow label="Shop share" :value="money(t.shopAmount)" />
                            <SumRow label="Tips" :value="money(t.tips)" />
                            <SumRow v-if="t.cardGross > 0" label="Paid by card" :value="money(t.cardGross)" />
                            <SumRow label="Card fees" :hint="t.ccFeesPending > 0 ? 'pending' : null" :value="money(t.ccFeesTotal)" />
                            <SumRow v-if="t.tipCcFees > 0" label="Tip card fees" :hint="t.tipFeePending > 0 ? 'pending' : null" :value="money(t.tipCcFees)" />
                            <SumRow label="Artist net" :value="money(t.artistNet)" strong />
                            <div v-if="t.hasPendingCard" class="mt-3 rounded-lg bg-warning-soft p-3 text-[13px]">
                                <p class="font-medium">{{ money(t.ccFeesPending + t.tipFeePending) }} card fees pending</p>
                                <p class="text-muted-foreground">Due to artist: {{ money(t.dueArtist) }}</p>
                                <Button size="xs" variant="outline" class="mt-2" @click="clearCc"><Ban /> Clear reimbursement</Button>
                            </div>
                        </CardBody>
                    </Card>
                    <Card v-if="p.artist">
                        <CardBody class="flex items-center gap-3">
                            <UserAvatar :name="p.artist.name" :src="p.artist.avatarUrl" class="size-10" />
                            <div class="min-w-0"><p class="truncate text-sm font-medium">{{ p.artist.name }}</p><p class="truncate text-xs text-muted-foreground">{{ p.artist.shopName ?? p.artist.email }}</p></div>
                        </CardBody>
                    </Card>
                </aside>
            </div>

            <EditPaymentSheet :payment="editing ? p : null" @close="editing = false" @saved="load" />
            <InstallmentModal :payment-id="installmentFor" @close="installmentFor = null" @saved="load" />
        </template>
    </MoneyGate>
</template>
