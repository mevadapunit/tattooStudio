<script setup>
import { computed, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { Archive, CalendarDays, FileText, Lock, Stethoscope, Tag, Trash2 } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { fmtDate, fmtDateTime, fmtSmart } from '@/lib/format';
import { toast } from '@/lib/toast';
import { money } from '@/lib/utils';
import { placementLabel, usePanel } from '@/lib/quotes';
import { useRequest } from '@/composables/useRequest';
import PageHeader from '@/components/data/PageHeader.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import DescriptionList from '@/components/ui/DescriptionList.vue';
import LoadError from '@/components/ui/LoadError.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import ConsentBadge from '@/components/quotes/ConsentBadge.vue';
import PriceForm from '@/components/quotes/PriceForm.vue';
import QuoteStatusBadge from '@/components/quotes/QuoteStatusBadge.vue';

/** One quote request: details, provide price / discount, consent form, archive, delete. */
const props = defineProps({ id: { type: String, required: true } });
const router = useRouter();
const { base, multiArtist } = usePanel();

const r = useRequest(() => api.get(`/quotes/${props.id}`).then((x) => x.data), { deps: () => props.id });
const d = computed(() => r.data.value);
const requote = ref(false);
const busy = ref(null);
const listPath = computed(() => `${base.value}/quotes${d.value?.isArchived ? '/archive' : ''}`);

function saved() {
    requote.value = false;
    r.reload();
}
async function archive() {
    const name = d.value.designName ? `“${d.value.designName}”` : 'this quote';
    if (!(await confirmAction({ title: `Move ${name} to the archive?`, description: 'The quote moves to the quote archive.', confirmLabel: 'Move to archive', tone: 'primary' }))) return;
    busy.value = 'archive';
    try {
        toast.success((await api.post('/quotes/archive', { ids: [d.value.id] })).message);
        r.reload();
    } catch (e) {
        toast.error(e.message);
    } finally {
        busy.value = null;
    }
}
async function remove() {
    if (!(await confirmAction({ title: 'Delete this quote?', description: "The request is removed permanently. You won't be able to revert this.", confirmLabel: 'Delete quote', tone: 'danger' }))) return;
    busy.value = 'delete';
    try {
        toast.success((await api.delete(`/quotes/${d.value.id}`)).message);
        router.push(listPath.value);
    } catch (e) {
        toast.error(e.message);
        busy.value = null;
    }
}
const facts = computed(() => [
    ['Price', d.value.price],
    ['Discounted', d.value.discountedPrice],
    ['Deposit', d.value.depositRequired ? d.value.depositAmount : null],
    ['Session', d.value.estimateTime ? `${d.value.estimateTime} hrs` : null],
]);
</script>

<template>
    <div v-if="r.loading.value && !d" class="space-y-4" aria-busy="true">
        <Skeleton class="h-10 w-64" />
        <div class="grid gap-4 lg:grid-cols-[1fr_22rem]">
            <Skeleton class="h-96 rounded-xl" />
            <Skeleton class="h-64 rounded-xl" />
        </div>
    </div>

    <template v-else-if="r.error.value">
        <PageHeader :back="{ to: `${base}/quotes`, label: 'Quotes' }" title="Quote" />
        <div class="card"><LoadError :error="r.error.value" @retry="r.reload()" /></div>
    </template>

    <template v-else-if="d">
        <PageHeader :back="{ to: listPath, label: d.isArchived ? 'Quote archive' : 'Quotes' }" :title="d.designName || 'Quote request'" :description="`Requested ${fmtDateTime(d.createdAt)}${multiArtist && d.artist ? ` · ${d.artist.name}` : ''}`">
            <template #meta>
                <QuoteStatusBadge :status="d.status" />
                <Badge v-if="d.isArchived">Archived</Badge>
            </template>
            <template #actions>
                <Button v-if="!d.isArchived" size="sm" variant="outline" :loading="busy === 'archive'" @click="archive"><Archive /> Archive</Button>
                <Button size="sm" variant="ghost" :loading="busy === 'delete'" aria-label="Delete quote" @click="remove"><Trash2 class="text-danger" /></Button>
            </template>
        </PageHeader>

        <div class="grid items-start gap-4 lg:grid-cols-[1fr_22rem]">
            <div class="min-w-0 space-y-4">
                <Card class="animate-page">
                    <CardHeader
                        :title="d.can.price ? 'Provide a price' : d.can.discount ? 'Price sent' : 'Price'"
                        :description="d.can.price ? 'Estimate the session and email the customer a price with a booking link.' : d.can.discount ? `Emailed to ${d.customer?.name ?? 'the customer'}. Waiting for them to book.` : null"
                    >
                        <template v-if="d.can.locked" #actions><Badge><Lock class="size-3" /> Locked</Badge></template>
                    </CardHeader>
                    <CardBody>
                        <PriceForm v-if="d.can.price" :key="d.updatedAt" :quote="d" @saved="saved" />
                        <template v-else>
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                <div v-for="[k, val] in facts" :key="k" class="rounded-lg bg-muted/40 p-3">
                                    <p class="text-xs text-muted-foreground">{{ k }}</p>
                                    <p class="tabular mt-0.5 text-[15px] font-semibold">
                                        <s v-if="k === 'Price' && d.discountedPrice" class="text-muted-foreground">{{ money(val) }}</s>
                                        <template v-else-if="k === 'Session'">{{ val ?? '—' }}</template>
                                        <template v-else-if="k === 'Deposit' && val == null">None</template>
                                        <template v-else>{{ money(val) }}</template>
                                    </p>
                                </div>
                            </div>
                            <template v-if="d.can.discount">
                                <div v-if="requote" class="mt-4 border-t pt-4"><PriceForm :key="d.updatedAt" :quote="d" @saved="saved" @cancel="requote = false" /></div>
                                <div v-else class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-dashed p-3">
                                    <p class="text-[13px] text-muted-foreground">Customer asked for a better price? You can send a discounted price once.</p>
                                    <Button size="sm" variant="outline" @click="requote = true"><Tag /> Offer a discount</Button>
                                </div>
                            </template>
                            <div class="mt-4 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
                                <span v-if="d.discountedDate" class="inline-flex items-center gap-1"><Tag class="size-3" /> Discount sent {{ fmtDate(d.discountedDate) }}</span>
                                <span v-if="d.difficultyLevel">Difficulty {{ d.difficultyLevel === 'Med' ? 'Medium' : d.difficultyLevel }}</span>
                                <span v-if="d.reminderCount > 0">{{ d.reminderCount }} reminder{{ d.reminderCount === 1 ? '' : 's' }} sent</span>
                            </div>
                        </template>
                    </CardBody>
                </Card>

                <Card class="animate-page">
                    <CardHeader title="Request details" />
                    <CardBody class="space-y-5">
                        <DescriptionList
                            :items="[
                                { label: 'Design', value: d.designName },
                                { label: 'Color', value: d.color },
                                { label: 'Size', value: d.size },
                                { label: 'Budget', value: d.budget },
                                { label: 'Time frame', value: d.whenGetTattooed },
                                { label: 'Age group', value: d.ageGroup },
                                { label: 'Placement', value: placementLabel(d.placement) },
                                { label: 'Preferred date', value: d.availability ? fmtDate(d.availability) : null },
                                { label: 'Description', value: d.description, full: true },
                            ]"
                        >
                            <template #value-Description="{ item }"><span class="whitespace-pre-line">{{ item.value || '—' }}</span></template>
                        </DescriptionList>
                        <a v-if="d.referenceImageUrl" :href="d.referenceImageUrl" target="_blank" rel="noopener" class="group block overflow-hidden rounded-xl border">
                            <img :src="d.referenceImageUrl" alt="Reference image" class="max-h-80 w-full object-contain transition-transform duration-300 group-hover:scale-[1.02]" />
                        </a>
                    </CardBody>
                </Card>

                <Card v-if="d.appointments.length" class="animate-page">
                    <CardHeader title="Appointments" />
                    <ul class="divide-y">
                        <li v-for="a in d.appointments" :key="a.id">
                            <RouterLink :to="`${base}/appointments/${a.id}`" class="flex items-center gap-3 px-5 py-3 hover:bg-muted/40">
                                <CalendarDays class="size-4 shrink-0 text-muted-foreground" />
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium">{{ a.startAt ? fmtSmart(a.startAt) : 'Not scheduled' }}</p>
                                    <p class="tabular text-xs text-muted-foreground">#{{ a.identifier }}</p>
                                </div>
                                <StatusBadge v-if="a.status" :status="a.status" />
                            </RouterLink>
                        </li>
                    </ul>
                </Card>
            </div>

            <div class="space-y-4 lg:sticky lg:top-20">
                <Card class="animate-page">
                    <CardHeader title="Customer" />
                    <CardBody>
                        <div v-if="d.customer" class="flex items-center gap-3">
                            <UserAvatar :name="d.customer.name" :src="d.customer.avatarUrl" class="size-11 ring-0" />
                            <div class="min-w-0">
                                <p class="truncate font-semibold">{{ d.customer.name }}</p>
                                <p class="truncate text-[13px] text-muted-foreground">{{ d.customer.email }}</p>
                                <p v-if="d.customer.phone" class="text-[13px] text-muted-foreground">{{ d.customer.phone }}</p>
                            </div>
                        </div>
                        <p v-else class="text-sm text-muted-foreground">No customer linked.</p>
                    </CardBody>
                </Card>
                <Card class="animate-page">
                    <CardHeader title="Consent & medical form" />
                    <CardBody class="space-y-3">
                        <ConsentBadge :state="d.consent.state" />
                        <div class="flex flex-wrap gap-2">
                            <Button v-if="d.consent.pdfUrl" size="sm" variant="outline" :href="d.consent.pdfUrl" target="_blank" rel="noopener"><FileText /> View PDF</Button>
                            <Button v-if="d.medicalFormId" size="sm" variant="outline" :to="`${base}/medical-forms/${d.medicalFormId}`"><Stethoscope /> View form</Button>
                        </div>
                        <p v-if="d.consent.state !== 'submitted'" class="text-[13px] text-muted-foreground">The customer fills in the form from the consent email when their appointment is booked.</p>
                    </CardBody>
                </Card>
                <Card v-if="d.bookingIdentifier" class="animate-page">
                    <CardBody class="text-[13px] text-muted-foreground">
                        Booking reference <span class="tabular font-medium text-foreground">{{ d.bookingIdentifier }}</span>
                    </CardBody>
                </Card>
            </div>
        </div>
    </template>
</template>
