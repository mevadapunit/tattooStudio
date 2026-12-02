<script setup>
import { Clock, FileText } from 'lucide-vue-next';
import { fmtDate } from '@/lib/format';
import { money } from '@/lib/utils';
import { quoteChip } from '@/lib/customer/constants';
import { useLookups } from '@/lib/customer/options';
import Button from '@/components/ui/Button.vue';
import DescriptionList from '@/components/ui/DescriptionList.vue';
import ArtistCard from './ArtistCard.vue';
import BodyMap from './BodyMap.vue';
import CustomerStatus from './CustomerStatus.vue';
import PriceTag from './PriceTag.vue';
import SummaryRow from './SummaryRow.vue';

/** Shared by the details sheet and /account/quotes/:id. */
defineProps({ q: { type: Object, required: true }, wide: Boolean });
const lookups = useLookups();
</script>

<template>
    <div :class="wide ? 'grid gap-6 lg:grid-cols-[1fr_320px]' : 'space-y-5'">
        <div class="min-w-0 space-y-5">
            <div class="flex flex-wrap items-center gap-2">
                <CustomerStatus :status="quoteChip(q)" short />
                <span v-if="q.discounted" class="rounded-md bg-accent-soft px-1.5 py-0.5 text-xs font-medium text-accent">Discount{{ q.discountedUntil ? ` until ${fmtDate(q.discountedUntil)}` : '' }}</span>
            </div>
            <div v-if="q.price != null" class="rounded-xl border bg-muted/30 px-4 py-2">
                <SummaryRow label="Quoted price"><PriceTag :price="q.price" :original="q.originalPrice" :discounted="q.discounted" /></SummaryRow>
                <SummaryRow v-if="q.deposit > 0" label="Deposit to book" :value="money(q.deposit)" />
                <SummaryRow v-if="q.estimateHours != null" label="Estimated session" :value="`${q.estimateHours} h`" />
            </div>
            <div v-else class="flex items-center gap-2 rounded-xl border border-dashed px-4 py-3 text-sm text-muted-foreground">
                <Clock class="size-4 shrink-0" /> The artist hasn't sent a price yet. We'll let you know.
            </div>
            <DescriptionList
                :items="[
                    { label: 'Size', value: q.size },
                    { label: 'Color', value: q.color },
                    { label: 'Budget', value: q.budget },
                    { label: 'Timeframe', value: q.whenGetTattooed },
                    { label: 'Age group', value: q.ageGroup },
                    { label: 'Placement', value: q.placement },
                    { label: 'Description', value: q.description, full: true },
                ]"
            >
                <template #value-Description="{ item }"><span class="whitespace-pre-line">{{ item.value || '—' }}</span></template>
            </DescriptionList>
            <div v-if="q.consentForm" class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-success/30 bg-success-soft/40 px-4 py-3 text-sm">
                <span class="flex items-center gap-2"><FileText class="size-4 text-success" /> Consent &amp; medical form submitted {{ fmtDate(q.consentForm.submittedAt) }}</span>
                <Button size="xs" variant="outline" :href="q.consentForm.pdfUrl" target="_blank" rel="noopener">View form</Button>
            </div>
            <div v-if="q.referenceImageUrl">
                <p class="mb-1.5 text-xs font-medium text-muted-foreground">Reference image</p>
                <a :href="q.referenceImageUrl" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl border bg-muted">
                    <img :src="q.referenceImageUrl" alt="Reference" class="max-h-72 w-full object-contain" />
                </a>
            </div>
        </div>
        <div class="space-y-5">
            <div v-if="q.frontBackView" class="rounded-xl border p-4">
                <p class="mb-2 text-xs font-medium text-muted-foreground">Body placement</p>
                <BodyMap :model-value="q.frontBackView" read-only :mappings="lookups?.bodyPlacements ?? []" class="[&_svg]:max-h-64" />
            </div>
            <ArtistCard :artist="q.artist" />
        </div>
    </div>
</template>
