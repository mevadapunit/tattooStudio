<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { FileDown } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { money } from '@/lib/utils';
import { mdy, payMethodLabel, usePanelBase } from '@/lib/money';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import DocHeader from '@/components/money/DocHeader.vue';
import MoneyGate from '@/components/money/MoneyGate.vue';
import PrintShell from '@/components/money/PrintShell.vue';

/** Invoice print view (legacy print-payment-slip); `?print=1` opens the print dialog. */
const props = defineProps({ id: { type: [String, Number], required: true } });
const route = useRoute();
const base = usePanelBase();
const p = ref(null);
const error = ref(false);
onMounted(async () => {
    p.value = await api.get(`/money/payments/${props.id}`).catch(() => ((error.value = true), null));
});
const t = computed(() => p.value?.totals);
const th = 'whitespace-nowrap border-b px-2 py-2 text-left text-[11px] font-semibold uppercase tracking-wide text-muted-foreground print-muted';
const td = 'border-b px-2 py-1.5 align-top';
const mdy2 = (d) => (d ? mdy(d.slice(0, 10)).replace(/\//g, '-') : '—');
</script>

<template>
    <MoneyGate>
        <EmptyState v-if="error" title="Invoice not found" body="It may have been deleted or belongs to another artist." />
        <PrintShell v-else :title="p ? `Invoice ${p.invoiceNumber}` : 'Invoice'" :back-to="`${base}/payments/${id}`" back-label="Back to payment" :loading="!p" :auto-print="route.query.print === '1'">
            <template #actions><Button size="sm" variant="outline" :href="api.url(`/money/payments/${id}/invoice.pdf`)"><FileDown /> PDF</Button></template>
            <template v-if="p">
                <DocHeader :title="`Invoice ${p.invoiceNumber}`" :subtitle="p.artist?.shopName">
                    <template #right>
                        <p>Date {{ mdy2(p.date) }}</p>
                        <p :class="['mt-1 font-semibold', t.due > 0 ? 'text-danger' : 'text-success']">{{ t.due > 0 ? `Balance due ${money(t.due)}` : 'Paid in full' }}</p>
                    </template>
                </DocHeader>
                <section class="mb-6 grid gap-6 sm:grid-cols-2">
                    <div>
                        <p class="print-muted text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">Billed to</p>
                        <p class="mt-1 font-semibold">{{ p.customer.name }}</p>
                        <p class="print-muted text-[13px] text-muted-foreground">Invoice ID {{ p.id }}</p>
                        <p class="print-muted text-[13px] text-muted-foreground">{{ p.appointment ? `Appointment #${p.appointment.identifier}` : 'Walk-in' }}</p>
                    </div>
                    <div v-if="p.artist" class="flex gap-3 sm:justify-end sm:text-right">
                        <div>
                            <p class="print-muted text-[11px] font-semibold uppercase tracking-wide text-muted-foreground">Artist</p>
                            <p class="mt-1 font-semibold">{{ p.artist.name }}</p>
                            <p v-if="p.artist.address" class="print-muted max-w-64 text-[13px] text-muted-foreground">{{ p.artist.address }}</p>
                        </div>
                        <UserAvatar :name="p.artist.name" :src="p.artist.avatarUrl" class="size-12 sm:order-last" />
                    </div>
                </section>
                <table class="mb-6 w-full text-[13px]">
                    <thead><tr><th :class="th">Design</th><th :class="th">Placement</th><th :class="[th, 'text-right']">Price</th><th :class="[th, 'text-right']">Card fees</th><th :class="[th, 'text-right']">Tips</th><th :class="th">Tip method</th><th :class="[th, 'text-right']">Tip card fees</th></tr></thead>
                    <tbody>
                        <tr>
                            <td :class="td">{{ p.design ?? '—' }}</td><td :class="td">{{ p.placement ?? '—' }}</td>
                            <td :class="[td, 'tabular text-right']">{{ money(t.price) }}</td><td :class="[td, 'tabular text-right']">{{ money(t.ccFeesTotal) }}</td>
                            <td :class="[td, 'tabular text-right']">{{ money(t.tips) }}</td><td :class="td">{{ p.tipMethod ? payMethodLabel(p.tipMethod) : '—' }}</td>
                            <td :class="[td, 'tabular text-right']">{{ money(t.tipCcFees) }}</td>
                        </tr>
                    </tbody>
                </table>
                <h2 class="mb-2 text-sm font-semibold">Payment history</h2>
                <table v-if="p.log.length" class="mb-6 w-full text-[13px]">
                    <thead><tr><th :class="th">#</th><th :class="th">Date</th><th :class="th">Method</th><th :class="[th, 'text-right']">Amount</th></tr></thead>
                    <tbody>
                        <tr v-for="(e, i) in p.log" :key="i"><td :class="td">{{ i + 1 }}</td><td :class="td">{{ mdy2(e.date) }}</td><td :class="td">{{ payMethodLabel(e.method) }}{{ e.label ? ` (${e.label})` : '' }}</td><td :class="[td, 'tabular text-right']">{{ money(e.amount) }}</td></tr>
                    </tbody>
                </table>
                <p v-else class="print-muted mb-6 text-[13px] text-muted-foreground">No installments yet.</p>
                <div class="ml-auto w-full max-w-64 space-y-1 text-[13px]">
                    <div class="flex justify-between"><span class="print-muted text-muted-foreground">Paid</span><span class="tabular">{{ money(t.paid) }}</span></div>
                    <div class="flex justify-between"><span class="print-muted text-muted-foreground">Due</span><span class="tabular">{{ money(t.due) }}</span></div>
                    <div class="flex justify-between border-t pt-1.5 text-sm font-semibold"><span>Total</span><span class="tabular">{{ money(t.total) }}</span></div>
                </div>
                <footer class="mt-12 flex flex-wrap items-end justify-between gap-6">
                    <div class="flex flex-wrap items-end gap-10">
                        <div><p class="tabular text-sm font-medium">{{ mdy2(p.date) }}</p><p class="print-muted mt-1 text-xs text-muted-foreground">Invoice date</p></div>
                        <div><div class="h-px w-56 bg-border" /><p class="print-muted mt-1 text-xs text-muted-foreground">Signature</p></div>
                    </div>
                    <p class="text-sm font-medium">Thank you for choosing TattooMe.</p>
                </footer>
            </template>
        </PrintShell>
    </MoneyGate>
</template>
