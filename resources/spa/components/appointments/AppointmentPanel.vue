<script setup>
import { computed, ref } from 'vue';
import {
    Archive,
    ArchiveRestore,
    Ban,
    CalendarClock,
    CheckCircle2,
    Copy,
    CreditCard,
    ExternalLink,
    FileText,
    Mail,
    MoreHorizontal,
    Pencil,
    Phone,
    ReceiptText,
    ShieldCheck,
    ShieldX,
    Sparkles,
    Trash2,
    Undo2,
} from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { fmtDate, fmtDateTime } from '@/lib/format';
import { toast } from '@/lib/toast';
import { money } from '@/lib/utils';
import { changed, fmtPhone, fmtRange, fmtWall, hoursLabel, panel } from '@/lib/appointments';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import MenuSeparator from '@/components/ui/MenuSeparator.vue';
import RowMenu from '@/components/ui/RowMenu.vue';
import ApptStatusBadge from '@/components/appointments/ApptStatusBadge.vue';
import ConsentBadge from '@/components/quotes/ConsentBadge.vue';
import CustomerTypeBadge from '@/components/quotes/CustomerTypeBadge.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import AppointmentReviewCard from '@/components/reviews/AppointmentReviewCard.vue';
import ReasonModal from './ReasonModal.vue';
import RescheduleModal from './RescheduleModal.vue';

/** Everything you can see and do with one appointment (sheet and detail page). */
const props = defineProps({ appt: { type: Object, required: true }, compact: Boolean });
const emit = defineEmits(['copy', 'edit', 'deleted']);
const p = panel();

const modal = ref(null);
const busy = ref(null);
const a = computed(() => props.appt);
const c = computed(() => props.appt.can);
const who = computed(() => a.value.customer?.name ?? 'the customer');
const remaining = computed(() => a.value.payment?.totalDue ?? Math.max(0, (a.value.totalQuote ?? 0) - (a.value.depositAmount ?? 0)));
const depositStatus = computed(() => ['DEPOSIT_SUBMITTED', 'DEPOSIT_VERIFICATION_FAILED'].includes(a.value.status) && a.value.depositRequired);

/** Runs a mutation: success toast + refresh. Errors toast here unless a modal shows them (`quiet`). */
async function run(key, fn, quiet = false) {
    busy.value = key;
    try {
        const res = await fn();
        if (res?.message) toast.success(res.message);
        changed();
        return res;
    } catch (e) {
        if (!quiet) toast.error(e.message || 'Something went wrong. Please try again.');
        throw e;
    } finally {
        busy.value = null;
    }
}
const modalReschedule = computed({ get: () => modal.value === 'reschedule', set: (v) => !v && (modal.value = null) });
const post = (path, body) => api.post(`/appointments/${a.value.id}${path}`, body);

async function verify() {
    const ok = await confirmAction(
        depositStatus.value
            ? { title: `Verify ${who.value}'s ${money(a.value.depositAmount)} deposit?`, description: `The booking is confirmed, ${who.value} is emailed and the deposit is recorded in payments.`, confirmLabel: 'Verify deposit', tone: 'primary' }
            : { title: `Confirm appointment #${a.value.identifier}?`, description: `The booking is confirmed and ${who.value} is emailed.`, confirmLabel: 'Confirm', tone: 'primary' },
    );
    if (ok) await run('verify', () => post('/deposit', { decision: 'verify' })).catch(() => {});
}
async function sendConsent() {
    const ok = await confirmAction(
        a.value.consent.state === 'sent'
            ? { title: `Send the consent form to ${who.value} again?`, description: `${Who.value} gets the same form link by email.`, confirmLabel: 'Send', tone: 'primary' }
            : { title: `Send the consent form to ${who.value}?`, description: `${Who.value} gets the medical history / consent form link by email.`, confirmLabel: 'Send', tone: 'primary' },
    );
    if (ok) await run('consent', () => post('/consent')).catch(() => {});
}
async function toggleArchive() {
    const ok = await confirmAction(
        a.value.isArchived
            ? { title: `Restore appointment #${a.value.identifier}?`, description: 'It moves back to your active list.', confirmLabel: 'Restore', tone: 'primary' }
            : { title: `Move appointment #${a.value.identifier} to the archive?`, description: 'It leaves your active list and calendar. You can restore it any time.', confirmLabel: 'Archive', tone: 'primary' },
    );
    if (ok) await run('archive', () => api.post('/appointments/archive', { ids: [a.value.id], archived: !a.value.isArchived })).catch(() => {});
}
async function remove() {
    const ok = await confirmAction({ title: `Delete appointment #${a.value.identifier}?`, description: "This can't be undone.", confirmLabel: 'Delete', tone: 'danger' });
    if (!ok) return;
    await run('delete', () => api.delete(`/appointments/${a.value.id}`)).then(() => emit('deleted')).catch(() => {});
}

const Who = computed(() => a.value.customer?.name ?? 'The customer');
const reviewNote = computed(() =>
    a.value.customer?.email && !a.value.customer.email.endsWith('.invalid') ? `${Who.value} is emailed a link to review the tattoo (only once per appointment).` : "No review email: there's no email address on file.",
);
const reviewVersion = ref(0);
async function markDone() {
    const ok = await confirmAction({
        title: `Mark ${a.value.customer?.name ? `${a.value.customer.name}'s tattoo` : 'this tattoo'} as done?`,
        description: `Appointment #${a.value.identifier} is marked as completed. ${reviewNote.value}`,
        confirmLabel: 'Mark as done',
        tone: 'primary',
    });
    if (ok) await run('done', () => post('/done', { done: true })).then(() => reviewVersion.value++).catch(() => {});
}

const paymentNew = computed(() => `${p.base}/payments/new?appointmentId=${a.value.id}`);
const paymentShow = computed(() => (a.value.payment ? `${p.base}/payments/${a.value.payment.id}` : null));
const customerLink = computed(() => (a.value.customer && c.value.viewCustomer ? `${p.base}/customers/${a.value.customer.id}` : null));
const q = computed(() => a.value.quote);
</script>

<template>
    <div class="space-y-5">
        <!-- Summary -->
        <div class="rounded-xl border bg-gradient-to-br from-primary-soft/50 via-card to-card p-4">
            <div class="flex flex-wrap items-center gap-2">
                <ApptStatusBadge :status="a.status" />
                <CustomerTypeBadge v-if="a.customer" :walk-in="q?.isWalkIn" />
                <Badge v-if="a.isArchived">Archived</Badge>
                <Badge v-if="a.completedAt" tone="success"><Sparkles class="size-3" /> Tattoo done</Badge>
                <span class="tabular ml-auto text-xs text-muted-foreground">#{{ a.identifier }}</span>
            </div>
            <p class="mt-3 text-lg font-semibold tracking-tight">{{ a.designName || 'Tattoo appointment' }}</p>
            <p class="mt-0.5 text-sm text-muted-foreground">
                {{ a.startAt ? `${fmtWall(a.startAt, 'EEEE, MMM d, yyyy')} · ${fmtRange(a)}` : 'No date set' }}
                <template v-if="a.durationHours"> · {{ hoursLabel(a.durationHours) }}</template>
            </p>
            <p v-if="a.oldStartAt" class="mt-1 text-xs text-muted-foreground">Previously {{ fmtDateTime(a.oldStartAt) }}</p>
        </div>

        <Alert v-if="a.status === 'DEPOSIT_SUBMITTED'" tone="warning" title="Deposit waiting for verification">
            {{ who }} sent {{ money(a.depositAmount) }} via {{ a.paymentMethod || '—' }}<template v-if="a.transactionId"> (transaction {{ a.transactionId }})</template>. Check your account, then verify or reject it.
        </Alert>
        <Alert v-if="a.status === 'DEPOSIT_VERIFICATION_FAILED' && a.reason" tone="danger" title="Deposit rejected">{{ a.reason }}</Alert>
        <Alert v-if="['CANCELLED', 'CANCELLATION_REQUESTED'].includes(a.status) && a.reason" tone="info" title="Cancellation reason">{{ a.reason }}</Alert>
        <Alert v-if="a.status === 'RESCHEDULED' && a.reason" tone="info" title="Reschedule reason">{{ a.reason }}</Alert>

        <!-- The customer's review (artist + admin only; the card loads nothing for anyone else). -->
        <AppointmentReviewCard :appointment-id="a.id" :version="reviewVersion" />

        <!-- Actions -->
        <div class="flex flex-wrap gap-2">
            <!-- Only once the customer can have been in the chair: the session has started and no deposit is outstanding. -->
            <Button v-if="c.done" size="sm" variant="soft" :loading="busy === 'done'" loading-text="Saving" :title="`Marks the tattoo as finished. ${reviewNote}`" @click="markDone"><Sparkles /> Tattoo done</Button>
            <Button v-if="c.verifyDeposit" size="sm" :loading="busy === 'verify'" loading-text="Saving" @click="verify">
                <ShieldCheck v-if="depositStatus" /><CheckCircle2 v-else /> {{ depositStatus ? 'Verify deposit' : 'Confirm booking' }}
            </Button>
            <Button v-if="c.rejectDeposit" size="sm" variant="outline" :disabled="Boolean(busy)" @click="modal = 'reject'"><ShieldX /> Reject deposit</Button>
            <Button v-if="c.reschedule" size="sm" variant="outline" :disabled="Boolean(busy)" @click="modal = 'reschedule'"><CalendarClock /> Reschedule</Button>
            <Button v-if="c.makePayment" size="sm" variant="soft" :to="paymentNew"><CreditCard /> Make payment</Button>
            <Button v-if="c.addInstallment && paymentShow" size="sm" variant="soft" :to="paymentShow"><ReceiptText /> Add installment</Button>
            <Button v-if="c.refund" size="sm" variant="outline" :disabled="Boolean(busy)" @click="modal = 'refund'"><Undo2 /> Record refund</Button>
            <RowMenu label="More actions" align="start">
                <template #trigger>
                    <Button size="sm" variant="ghost" aria-label="More actions"><MoreHorizontal /> More</Button>
                </template>
                <MenuItem v-if="c.edit" :icon="Pencil" @select="emit('edit', a)">Edit appointment</MenuItem>
                <MenuItem :icon="Copy" @select="emit('copy', a)">Copy appointment</MenuItem>
                <MenuItem v-if="c.sendConsent" :icon="Mail" @select="sendConsent">Send consent form</MenuItem>
                <MenuItem v-if="compact" :icon="ExternalLink" :to="`${p.base}/appointments/${a.id}`">Open full page</MenuItem>
                <MenuItem :icon="a.isArchived ? ArchiveRestore : Archive" @select="toggleArchive">{{ a.isArchived ? 'Restore from archive' : 'Move to archive' }}</MenuItem>
                <MenuSeparator />
                <MenuItem v-if="c.cancel" :icon="Ban" tone="danger" @select="modal = 'cancel'">Cancel appointment</MenuItem>
                <MenuItem :icon="Trash2" tone="danger" @select="remove">Delete</MenuItem>
            </RowMenu>
        </div>

        <!-- People -->
        <div class="grid gap-3 sm:grid-cols-2">
            <div v-if="a.customer" class="rounded-xl border p-3.5">
                <p class="text-xs font-medium text-muted-foreground">Customer</p>
                <div class="mt-2 flex items-center gap-3">
                    <UserAvatar :name="a.customer.name" class="size-9 ring-0" />
                    <div class="min-w-0">
                        <RouterLink v-if="customerLink" :to="customerLink" class="block truncate text-sm font-semibold hover:underline">{{ a.customer.name }}</RouterLink>
                        <p v-else class="truncate text-sm font-semibold">{{ a.customer.name }}</p>
                        <a v-if="a.customer.email" :href="`mailto:${a.customer.email}`" class="block truncate text-xs text-muted-foreground hover:text-foreground">{{ a.customer.email }}</a>
                    </div>
                </div>
                <a v-if="a.customer.phone" :href="`tel:${a.customer.phone}`" class="mt-2 inline-flex items-center gap-1.5 text-xs text-muted-foreground hover:text-foreground">
                    <Phone class="size-3" /> {{ fmtPhone(a.customer.phone) }}
                </a>
            </div>
            <div class="rounded-xl border p-3.5">
                <p class="text-xs font-medium text-muted-foreground">Consent & medical form</p>
                <div class="mt-2">
                    <ConsentBadge :state="a.consent.state ?? (a.consent.submitted ? 'submitted' : 'not_sent')" />
                </div>
                <div class="mt-2.5 flex flex-wrap gap-2">
                    <Button v-if="c.viewConsent && a.consent.formId" size="xs" variant="outline" :to="`${p.base}/medical-forms/${a.consent.formId}`"><FileText /> View consent form</Button>
                    <Button v-if="c.sendConsent" size="xs" variant="soft" :loading="busy === 'consent'" loading-text="Sending" @click="sendConsent"><Mail /> {{ a.consent.state === 'sent' ? 'Resend (same form)' : 'Send consent form' }}</Button>
                </div>
            </div>
        </div>

        <!-- Money -->
        <div class="rounded-xl border">
            <div class="grid grid-cols-3 divide-x text-center">
                <div v-for="[k, v] in [['Quoted', money(a.totalQuote)], ['Deposit', a.depositRequired ? money(a.depositAmount) : 'None'], ['Remaining', money(remaining)]]" :key="k" class="p-3">
                    <p class="text-xs text-muted-foreground">{{ k }}</p>
                    <p class="tabular mt-0.5 text-[15px] font-semibold">{{ v }}</p>
                </div>
            </div>
            <dl class="divide-y border-t px-4 text-sm">
                <div v-for="row in [
                    ['Payment method', a.paymentMethod],
                    ['Deposit transaction', a.transactionId],
                    ['Refund transaction', a.refundedTransactionId],
                    p.multiArtist ? ['Artist', a.artist?.name] : null,
                    ['Booked on', a.createdAt ? fmtDateTime(a.createdAt) : null],
                ].filter((r) => r && r[1])" :key="row[0]" class="flex items-start justify-between gap-4 py-2">
                    <dt class="shrink-0 text-muted-foreground">{{ row[0] }}</dt>
                    <dd class="min-w-0 break-words text-right font-medium">{{ row[1] }}</dd>
                </div>
            </dl>
        </div>

        <!-- Design -->
        <div v-if="q" class="rounded-xl border px-4">
            <dl class="divide-y text-sm">
                <div v-for="row in [['Size', q.size], ['Color', q.color], ['Placement', q.placementLabel], ['Time frame', q.whenGetTattooed], ['Budget', q.budget], ['Age group', q.ageGroup], ['Quote created', q.createdAt ? fmtDate(q.createdAt) : null]].filter((r) => r[1])" :key="row[0]" class="flex items-start justify-between gap-4 py-2">
                    <dt class="shrink-0 text-muted-foreground">{{ row[0] }}</dt>
                    <dd class="min-w-0 break-words text-right font-medium">{{ row[1] }}</dd>
                </div>
            </dl>
            <p v-if="q.description" class="whitespace-pre-line border-t py-3 text-sm leading-relaxed text-muted-foreground">{{ q.description }}</p>
        </div>
        <Alert v-else-if="a.quoteDeleted" tone="info">The quote for this appointment was deleted.</Alert>
        <Alert v-if="a.message" tone="info" title="Customer message"><span class="whitespace-pre-line">{{ a.message }}</span></Alert>

        <RescheduleModal v-model:open="modalReschedule" :appt="a" />
        <ReasonModal
            :open="modal === 'cancel'"
            title="Cancel appointment?"
            description="The slot opens up again and the customer and artist are emailed. A deposit refund is recorded separately."
            label="Reason for cancellation"
            confirm="Cancel appointment"
            :on-submit="(reason) => run('cancel', () => post('/cancel', { reason: reason || null }), true)"
            @update:open="(v) => !v && (modal = null)"
        />
        <ReasonModal
            :open="modal === 'reject'"
            title="Reject deposit"
            description="The customer is emailed the reason and can resubmit, reschedule or cancel."
            label="Reason for deposit rejection"
            confirm="Reject deposit"
            required
            :on-submit="(reason) => run('reject', () => post('/deposit', { decision: 'reject', reason }), true)"
            @update:open="(v) => !v && (modal = null)"
        />
        <ReasonModal
            :open="modal === 'refund'"
            title="Record deposit refund"
            :description="`Refunding the ${money(a.depositAmount)} deposit. The customer is emailed that the refund was initiated.`"
            label="Refund transaction ID"
            field="refundedTransactionId"
            confirm="Save refund"
            tone="primary"
            required
            single
            :on-submit="(id) => run('refund', () => post('/refund', { refundedTransactionId: id }), true)"
            @update:open="(v) => !v && (modal = null)"
        />
    </div>
</template>
