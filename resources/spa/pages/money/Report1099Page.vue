<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Ban, CheckCircle2, CreditCard, FileDown, HandCoins, Mail, ScrollText, Wallet } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { toast } from '@/lib/toast';
import { money } from '@/lib/utils';
import { moneyRole } from '@/lib/money';
import { useForm } from '@/composables/useForm';
import PageHeader from '@/components/data/PageHeader.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import Modal from '@/components/ui/Modal.vue';
import Select from '@/components/ui/Select.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import StatCard from '@/components/ui/StatCard.vue';
import Tooltip from '@/components/ui/Tooltip.vue';
import ArtistPicker from '@/components/money/ArtistPicker.vue';
import MoneyGate from '@/components/money/MoneyGate.vue';

/** 1099 report: artist earnings per tax year, with card fees and reimbursements. */
const route = useRoute();
const router = useRouter();
const { multi, isArtist } = moneyRole();
const year = ref(route.query.year ? Number(route.query.year) : null);
const artistId = ref(route.query.artistId ? Number(route.query.artistId) : null);
const d = ref(null);
const fetching = ref(false);
const emailOpen = ref(false);
async function load() {
    fetching.value = true;
    try {
        d.value = await api.get('/money/reports/1099', { year: year.value ?? undefined, artistId: artistId.value ?? undefined });
    } catch (e) {
        toast.error(e.message);
    } finally {
        fetching.value = false;
    }
}
watch([year, artistId], () => {
    router.replace({ query: Object.fromEntries(Object.entries({ year: year.value, artistId: artistId.value }).filter(([, v]) => v)) });
    load();
}, { immediate: true });
const y = computed(() => d.value?.year ?? year.value ?? new Date().getFullYear());
const t = computed(() => d.value?.totals);
const mine = computed(() => (isArtist ? d.value?.rows[0] : null));
const pdf = (artist) => api.url(artist ? `/money/reports/1099/artists/${artist}/pdf` : '/money/reports/1099/summary.pdf', { year: y.value, artistId: artist ? undefined : (artistId.value ?? undefined) });

async function clear(target) {
    if (!(await confirmAction({ title: 'Clear CC reimbursements?', description: `Marks every pending card payment in ${y.value} for ${target.label} as reimbursed.`, confirmLabel: 'Clear reimbursements', tone: 'primary' }))) return;
    try {
        toast.success((await api.post('/money/reports/1099/clear-cc', { year: y.value, artistId: target.artistId })).message);
        load();
    } catch (e) {
        toast.error(e.message);
    }
}
const email = useForm({ email: '' });
const sendEmail = email.submit(async (v) => {
    const r = await api.post('/money/reports/1099/email', { email: v.email, year: y.value, artistId: artistId.value ?? undefined });
    toast.success(r.message);
    emailOpen.value = false;
});
const HEAD = computed(() => (multi ? ['Artist'] : []).concat(['Jobs', 'Client payments', 'Artist share', 'Card gross', 'Non-card', 'Tips', 'Tip card fees', 'Card fees', 'Net']));
</script>

<template>
    <MoneyGate>
        <PageHeader title="1099 report" :description="isArtist ? 'Your earnings for the tax year — download or email the 1099 summary.' : 'Artist earnings per tax year, with card fees and reimbursements.'">
            <template #actions>
                <Button variant="outline" size="sm" :href="pdf(null)"><FileDown /> Grouped PDF</Button>
                <Button v-if="isArtist && d?.artist" variant="outline" size="sm" :href="pdf(d.artist.id)"><FileDown /> My earnings PDF</Button>
                <Button size="sm" :disabled="!d?.rows.length" @click="(email.reset(), (emailOpen = true))"><Mail /> Email report</Button>
            </template>
        </PageHeader>
        <div class="mb-4 flex flex-wrap items-center gap-2">
            <div class="w-32"><Select size="sm" aria-label="Year" :model-value="String(y)" :options="(d?.years ?? [y]).map((v) => ({ value: String(v), label: String(v) }))" @update:model-value="(v) => (year = Number(v))" /></div>
            <div v-if="multi" class="w-full sm:w-64"><ArtistPicker size="sm" :model-value="artistId" clearable all-label="All artists" @select="(a) => (artistId = a?.id ?? null)" /></div>
            <p v-if="d?.artist && isArtist" class="text-[13px] text-muted-foreground">{{ d.artist.name }} · {{ d.artist.email }}</p>
        </div>
        <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <StatCard :style="{ '--i': 0 }" label="Client payments" :icon="Wallet" :loading="!t" :value="t && money(t.totalPaid)" :hint="t ? `${t.totalJobs} job${t.totalJobs === 1 ? '' : 's'} in ${y}` : null" />
            <StatCard :style="{ '--i': 1 }" label="Artist share (gross)" :icon="HandCoins" :loading="!t" :value="t && money(t.grossArtist)" hint="1099 reporting amount, incl. tips" />
            <StatCard :style="{ '--i': 2 }" label="Card fees" :icon="CreditCard" :loading="!t" :value="t && money(t.totalFees)" :hint="t ? `${money(t.ccFees)} card · ${money(t.tipCcFees)} tips` : null" />
            <StatCard :style="{ '--i': 3 }" label="Net earnings" :icon="ScrollText" :loading="!t" :value="t && money(t.net)" hint="After card fees" />
        </div>
        <Alert v-if="d?.pending" tone="warning" class="mb-4" title="Card reimbursements pending">
            Some card payments in {{ y }} haven't been reimbursed to the artist yet.
            <div class="mt-2"><Button size="sm" variant="outline" @click="clear({ artistId: artistId ?? undefined, label: artistId ? 'this artist' : 'everyone in this report' })"><Ban /> Clear all</Button></div>
        </Alert>
        <Card :class="['overflow-hidden transition-opacity', fetching && d && 'opacity-60']">
            <CardHeader :title="`Earnings ${y}`" description="Archived payments are included — archiving doesn't change earnings." />
            <div v-if="!d" class="space-y-3 p-5"><Skeleton v-for="i in 4" :key="i" class="h-8" /></div>
            <EmptyState v-else-if="!d.rows.length" :icon="ScrollText" :title="`No payment data for ${y}`" body="Payments recorded this year will appear here." />
            <template v-else>
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-[13px]">
                        <thead class="border-b bg-muted/40 text-left text-xs text-muted-foreground">
                            <tr><th v-for="(h, i) in HEAD" :key="h" :class="['h-10 whitespace-nowrap px-4 font-medium', (i > 0 || !multi) && 'text-right']">{{ h }}</th><th class="w-24 px-4" aria-label="Actions" /></tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="r in d.rows" :key="r.artistId" class="hover:bg-row-hover">
                                <td v-if="multi" class="px-4 py-3"><p class="font-medium">{{ r.artistName }}</p><p class="text-xs text-muted-foreground">{{ r.shopName ?? r.artistEmail }}</p></td>
                                <td class="tabular px-4 py-3 text-right">{{ r.totalJobs }}</td>
                                <td class="tabular px-4 py-3 text-right">{{ money(r.totalPaid) }}</td>
                                <td class="tabular px-4 py-3 text-right font-semibold">{{ money(r.grossArtist) }}</td>
                                <td class="tabular px-4 py-3 text-right">{{ money(r.cardGross) }}</td>
                                <td class="tabular px-4 py-3 text-right">{{ money(r.nonCardGross) }}</td>
                                <td class="tabular px-4 py-3 text-right">{{ money(r.tips) }}</td>
                                <td class="tabular px-4 py-3 text-right">{{ money(r.tipCcFees) }}</td>
                                <td class="tabular px-4 py-3 text-right">
                                    <Tooltip v-if="r.pending" content="Card reimbursement pending — click to clear">
                                        <button type="button" class="rounded-md bg-warning-soft px-1.5 py-0.5 text-xs font-semibold text-[oklch(0.5_0.12_75)] ring-1 ring-inset ring-warning/25 hover:brightness-95 dark:text-warning" @click="clear({ artistId: r.artistId, label: r.artistName })">{{ money(r.ccFees) }}</button>
                                    </Tooltip>
                                    <span v-else class="inline-flex items-center gap-1 text-success">{{ money(r.ccFees) }}<CheckCircle2 v-if="r.cardGross > 0" class="size-3.5" /></span>
                                </td>
                                <td class="tabular px-4 py-3 text-right font-semibold">{{ money(r.net) }}</td>
                                <td class="px-4 py-3 text-right"><Button size="xs" variant="ghost" :href="pdf(r.artistId)" :aria-label="`Download ${r.artistName} earnings PDF`"><FileDown /> PDF</Button></td>
                            </tr>
                        </tbody>
                        <tfoot v-if="d.rows.length > 1" class="border-t bg-primary-soft/40 font-semibold">
                            <tr>
                                <td v-if="multi" class="px-4 py-3">Grand total</td>
                                <td class="tabular px-4 py-3 text-right">{{ t.totalJobs }}</td>
                                <td v-for="k in ['totalPaid', 'grossArtist', 'cardGross', 'nonCardGross', 'tips', 'tipCcFees', 'ccFees', 'net']" :key="k" class="tabular px-4 py-3 text-right">{{ money(t[k]) }}</td>
                                <td />
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <ul class="divide-y md:hidden">
                    <li v-for="r in d.rows" :key="r.artistId" class="space-y-1.5 p-4 text-[13px]">
                        <div class="flex items-start justify-between gap-2"><p class="font-medium">{{ r.artistName }}</p><a :href="pdf(r.artistId)" class="text-xs font-medium text-primary">PDF</a></div>
                        <div v-for="[k, v] in [['Jobs', String(r.totalJobs)], ['Client payments', money(r.totalPaid)], ['Artist share', money(r.grossArtist)], ['Tips', money(r.tips)], ['Card fees', money(r.totalFees)], ['Net', money(r.net)]]" :key="k" class="flex justify-between"><span class="text-muted-foreground">{{ k }}</span><span class="tabular">{{ v }}</span></div>
                    </li>
                </ul>
            </template>
        </Card>
        <p v-if="mine" class="mt-3 text-xs text-muted-foreground">Shop {{ mine.shopPercentage }}% · artist {{ 100 - mine.shopPercentage }}%. Tips go 100% to the artist. Card fees use your card-fee setting.</p>

        <Modal v-model:open="emailOpen" title="Email 1099 report" :description="`The ${y} summary PDF (and the detailed earnings PDF) are attached.`">
            <form class="pb-2" novalidate @submit.prevent="sendEmail">
                <Field v-slot="{ id, invalid }" label="Email address" required :error="email.errors.email"><Input :id="id" v-model="email.values.email" type="email" autocomplete="email" :invalid="invalid" /></Field>
            </form>
            <template #footer>
                <Button variant="outline" :disabled="email.busy" @click="emailOpen = false">Cancel</Button>
                <Button :loading="email.busy" loading-text="Sending" @click="sendEmail"><Mail /> Send report</Button>
            </template>
        </Modal>
    </MoneyGate>
</template>
