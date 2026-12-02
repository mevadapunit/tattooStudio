<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Ban, CheckCircle2 } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { toast } from '@/lib/toast';
import { money } from '@/lib/utils';
import { mdy, methodLabel, payMethodLabel, usePanelBase } from '@/lib/money';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import DateRangePicker from '@/components/ui/DateRangePicker.vue';
import DocHeader from '@/components/money/DocHeader.vue';
import MoneyGate from '@/components/money/MoneyGate.vue';
import PrintShell from '@/components/money/PrintShell.vue';

/** Payment report (print-deposit-pdf) and CC due report (print-cc-pdf); same filters as the ledger. */
const props = defineProps({ kind: { type: String, required: true } });
const route = useRoute();
const router = useRouter();
const base = usePanelBase();
const d = ref(null);
const query = computed(() => ({ ...route.query }));
async function load() {
    d.value = null;
    d.value = await api.get(props.kind === 'report' ? '/money/reports/payments' : '/money/reports/cc-due', query.value).catch((e) => (toast.error(e.message), null));
}
watch(query, load, { immediate: true });
const setRange = (r) => router.replace({ query: Object.fromEntries(Object.entries({ ...route.query, from: r?.from ?? '', to: r?.to ?? '' }).filter(([, v]) => v)) });
const title = computed(() => (props.kind === 'report' ? 'Payment report' : 'CC payments report'));
const rangeText = computed(() => (d.value?.range.from || d.value?.range.to ? `${mdy(d.value.range.from)} – ${mdy(d.value.range.to)}` : 'All dates'));
const multiArtist = computed(() => !d.value?.artist);
async function clearAll() {
    const n = d.value.pendingIds.length;
    if (!(await confirmAction({ title: 'Clear all CC reimbursements?', description: `Marks every pending card payment in this report (${n} payment${n === 1 ? '' : 's'}) as reimbursed to the artist.`, confirmLabel: 'Clear all', tone: 'primary' }))) return;
    try {
        toast.success((await api.post('/money/payments/clear-cc', { ids: d.value.pendingIds })).message);
        load();
    } catch (e) {
        toast.error(e.message);
    }
}
const th = 'whitespace-nowrap border-b px-2 py-2 text-left text-[11px] font-semibold uppercase tracking-wide text-muted-foreground print-muted';
const td = 'border-b px-2 py-1.5 align-top';
const R = 'tabular whitespace-nowrap text-right';
const HEAD = ['#', 'Artist', 'Design', 'Customer', 'Price', 'Total paid', 'Tips', 'Tip method', 'Tip CC fees', 'CC fees', 'Method', 'Amount', 'Reimbursed', 'Date', 'Shop', 'Artist', 'Due artist'];
const RIGHT = new Set(['Price', 'Total paid', 'Tips', 'Tip CC fees', 'CC fees', 'Amount', 'Shop', 'Due artist']);
const heads = computed(() => HEAD.filter((h, i) => i !== 1 || multiArtist.value).map((h, i, all) => ({ h, right: RIGHT.has(h) || (h === 'Artist' && i === all.length - 2) })));
</script>

<template>
    <MoneyGate>
        <PrintShell :title="title" :back-to="`${base}/payments`" back-label="Payments" landscape :loading="!d">
            <template #actions>
                <DateRangePicker :model-value="{ from: route.query.from, to: route.query.to }" @update:model-value="setRange" />
                <template v-if="d">
                    <Button v-if="d.pendingIds.length" size="sm" variant="outline" @click="clearAll"><Ban /> Clear all CC reimbursements</Button>
                    <Badge v-else tone="success"><CheckCircle2 class="size-3.5" /> All CC reimbursements cleared</Badge>
                </template>
            </template>
            <template v-if="d">
                <DocHeader :title="title">
                    <template #subtitle>
                        <template v-if="d.artist">Artist: <span class="font-medium text-foreground">{{ d.artist.name }}</span>{{ d.artist.shopName ? ` · ${d.artist.shopName}` : '' }} · shop {{ d.artist.shopPercentage }}% · card {{ d.artist.ccFeesPercentage }}%</template>
                        <template v-else>All artists</template>
                    </template>
                    <template #right><p>{{ rangeText }}</p><p>{{ d.rows.length }} payment{{ d.rows.length === 1 ? '' : 's' }}</p></template>
                </DocHeader>
                <p v-if="!d.rows.length" class="py-10 text-center text-sm text-muted-foreground">{{ kind === 'report' ? 'No payments in this range.' : 'No card payments awaiting reimbursement.' }}</p>
                <table v-else class="w-full text-[12px]">
                    <thead><tr><th v-for="(c, i) in heads" :key="i" :class="[th, c.right && 'text-right']">{{ c.h }}</th></tr></thead>
                    <tbody v-if="kind === 'report'">
                        <tr v-for="(r, i) in d.rows" :key="r.id">
                            <td :class="td">{{ i + 1 }}</td>
                            <td v-if="multiArtist" :class="td">{{ r.artist }}</td>
                            <td :class="td">{{ r.design ?? '—' }}<span v-if="r.isArchived" class="print-muted ml-1 text-[10px] text-muted-foreground">(archived)</span></td>
                            <td :class="td">{{ r.customer }}</td>
                            <td :class="[td, R]">{{ money(r.price) }}</td><td :class="[td, R]">{{ money(r.paid) }}</td><td :class="[td, R]">{{ money(r.tips) }}</td>
                            <td :class="td">{{ r.tipMethod ? payMethodLabel(r.tipMethod) : '—' }}</td>
                            <td :class="[td, R]">{{ money(r.tipCcFees) }}</td><td :class="[td, R]">{{ money(r.ccFees) }}</td>
                            <td :class="td">{{ methodLabel(r.methods) }}</td>
                            <td :class="[td, R]">{{ money(r.amount) }}</td>
                            <td :class="td"><template v-if="r.reimbursed === null">—</template><template v-else-if="r.reimbursed">Yes</template><span v-else class="font-semibold text-danger">No</span></td>
                            <td :class="[td, 'whitespace-nowrap']">{{ mdy(r.date) }}</td>
                            <td :class="[td, R]">{{ money(r.shop) }}</td><td :class="[td, R]">{{ money(r.artistShare) }}</td><td :class="[td, R, 'font-semibold']">{{ money(r.dueArtist) }}</td>
                        </tr>
                    </tbody>
                    <tbody v-else>
                        <template v-for="(r, i) in d.rows" :key="r.id">
                            <tr v-for="(e, j) in r.entries.length ? r.entries : [null]" :key="`${r.id}-${j}`">
                                <template v-if="j === 0">
                                    <td :class="td" :rowspan="Math.max(r.entries.length, 1)">{{ i + 1 }}</td>
                                    <td v-if="multiArtist" :class="td" :rowspan="Math.max(r.entries.length, 1)">{{ r.artist }}</td>
                                    <td :class="td" :rowspan="Math.max(r.entries.length, 1)">{{ r.design ?? '—' }}</td>
                                    <td :class="td" :rowspan="Math.max(r.entries.length, 1)">{{ r.customer }}</td>
                                    <td :class="[td, R]" :rowspan="Math.max(r.entries.length, 1)">{{ money(r.price) }}</td>
                                    <td :class="[td, R]" :rowspan="Math.max(r.entries.length, 1)">{{ money(r.paid) }}</td>
                                    <td :class="[td, R]" :rowspan="Math.max(r.entries.length, 1)">{{ money(r.tips) }}</td>
                                    <td :class="td" :rowspan="Math.max(r.entries.length, 1)">{{ r.tipMethod ? payMethodLabel(r.tipMethod) : '—' }}</td>
                                    <td :class="[td, R]" :rowspan="Math.max(r.entries.length, 1)">{{ money(r.tipCcFees) }}</td>
                                    <td :class="[td, R]" :rowspan="Math.max(r.entries.length, 1)">{{ money(r.ccFees) }}</td>
                                </template>
                                <td :class="td">{{ e ? payMethodLabel(e.method) : 'Card tip' }}</td>
                                <td :class="[td, R]">{{ e ? money(e.amount) : money(r.tips) }}</td>
                                <td :class="td"><span class="font-semibold text-danger">No</span></td>
                                <td :class="[td, 'whitespace-nowrap']">{{ e ? mdy(e.date.slice(0, 10)) : '—' }}</td>
                                <td :class="[td, R]">{{ e ? money(e.shop) : '—' }}</td>
                                <td :class="[td, R]">{{ e ? money(e.artist) : '—' }}</td>
                                <td v-if="j === 0" :class="[td, R, 'font-semibold']" :rowspan="Math.max(r.entries.length, 1)">{{ money(r.dueArtist) }}</td>
                            </tr>
                        </template>
                    </tbody>
                    <tfoot>
                        <tr class="bg-primary-soft/50 font-semibold">
                            <td :class="td" :colspan="multiArtist ? 4 : 3">Totals</td>
                            <td :class="[td, R]">{{ money(d.totals.price) }}</td><td :class="[td, R]">{{ money(d.totals.paid) }}</td><td :class="[td, R]">{{ money(d.totals.tips) }}</td>
                            <td :class="td" /><td :class="[td, R]">{{ money(d.totals.tipCcFees) }}</td><td :class="[td, R]">{{ money(d.totals.ccFees) }}</td>
                            <td :class="td" /><td :class="[td, R]">{{ money(d.totals.amount) }}</td><td :class="td" colspan="2" />
                            <td :class="[td, R]">{{ money(d.totals.shop) }}</td><td :class="[td, R]">{{ money(d.totals.artistShare) }}</td><td :class="[td, R]">{{ money(d.totals.dueArtist) }}</td>
                        </tr>
                    </tfoot>
                </table>
                <p class="print-muted mt-6 text-xs text-muted-foreground">Due artist = artist share + tips − card fees still awaiting reimbursement.</p>
            </template>
        </PrintShell>
    </MoneyGate>
</template>
