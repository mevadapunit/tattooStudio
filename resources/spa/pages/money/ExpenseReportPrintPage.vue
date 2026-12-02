<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { api } from '@/lib/api';
import { toast } from '@/lib/toast';
import { money } from '@/lib/utils';
import { mdy, usePanelBase } from '@/lib/money';
import DocHeader from '@/components/money/DocHeader.vue';
import MoneyGate from '@/components/money/MoneyGate.vue';
import PrintShell from '@/components/money/PrintShell.vue';

/** Expense report print: grouped by category with subtotals and a grand total. */
const route = useRoute();
const base = usePanelBase();
const d = ref(null);
watch(() => route.query, async (q) => (d.value = await api.get('/money/expenses/report', q).catch((e) => (toast.error(e.message), null))), { immediate: true });
const rangeText = computed(() => (d.value?.range.from || d.value?.range.to ? `${mdy(d.value.range.from)} – ${mdy(d.value.range.to)}` : 'All dates'));
const th = 'whitespace-nowrap border-b px-2 py-2 text-left text-[11px] font-semibold uppercase tracking-wide text-muted-foreground print-muted';
const td = 'border-b px-2 py-1.5 align-top';
</script>

<template>
    <MoneyGate>
        <PrintShell title="Expense report" :back-to="`${base}/expenses`" back-label="Expenses" :loading="!d">
            <template v-if="d">
                <DocHeader title="Expense report" :subtitle="d.artist ? `Artist: ${d.artist.name}` : 'All artists'">
                    <template #right><p>{{ rangeText }}</p><p>{{ d.count }} expense{{ d.count === 1 ? '' : 's' }}</p></template>
                </DocHeader>
                <p v-if="!d.groups.length" class="py-10 text-center text-sm text-muted-foreground">No expenses in this range.</p>
                <section v-for="g in d.groups" :key="g.label" class="mb-6">
                    <h2 class="mb-2 text-sm font-semibold">{{ g.label }}</h2>
                    <table class="w-full text-[13px]">
                        <thead><tr><th :class="th">Date</th><th :class="th">Item</th><th :class="th">Method</th><th :class="th">Note</th><th :class="[th, 'text-right']">Amount</th></tr></thead>
                        <tbody>
                            <tr v-for="r in g.items" :key="r.id"><td :class="[td, 'whitespace-nowrap']">{{ mdy(r.date) }}</td><td :class="td">{{ r.item }}</td><td :class="td">{{ r.paymentMethod ?? '—' }}</td><td :class="td">{{ r.note || '' }}</td><td :class="[td, 'tabular text-right']">{{ money(r.amount) }}</td></tr>
                        </tbody>
                        <tfoot><tr class="font-semibold"><td :class="td" colspan="4">Subtotal</td><td :class="[td, 'tabular text-right']">{{ money(g.subtotal) }}</td></tr></tfoot>
                    </table>
                </section>
                <div class="ml-auto flex w-full max-w-64 justify-between border-t pt-2 text-sm font-semibold"><span>Total</span><span class="tabular">{{ money(d.total) }}</span></div>
            </template>
        </PrintShell>
    </MoneyGate>
</template>
