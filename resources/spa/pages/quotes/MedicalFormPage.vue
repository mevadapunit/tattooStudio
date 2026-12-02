<script setup>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import { CheckCircle2, ChevronDown, Circle, FileText, Printer } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { fmtDate } from '@/lib/format';
import { useRequest } from '@/composables/useRequest';
import PageHeader from '@/components/data/PageHeader.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import DescriptionList from '@/components/ui/DescriptionList.vue';
import Lightbox from '@/components/ui/Lightbox.vue';
import LoadError from '@/components/ui/LoadError.vue';
import Skeleton from '@/components/ui/Skeleton.vue';

/** Submitted Tattoo Informed Consent & Medical History (Blade admin.medical-form), printable. */
const props = defineProps({ id: { type: String, required: true } });
const router = useRouter();
const r = useRequest(() => api.get(`/medical-forms/${props.id}`).then((x) => x.data), { deps: () => props.id });
const d = computed(() => r.data.value);
const legalOpen = ref(false);
const images = computed(() => (d.value ? [d.value.signatureUrl, d.value.licenceFrontUrl, d.value.licenceBackUrl].filter(Boolean) : []));
const shown = ref(null);
const show = (url) => (shown.value = images.value.indexOf(url));
const flagged = computed(() => d.value?.conditions.filter((c) => c.value) ?? []);
const address = computed(() => {
    if (!d.value) return null;
    const line = [d.value.address, d.value.address2].filter(Boolean).join(', ');
    const rest = [d.value.city, d.value.state, d.value.zipcode].filter(Boolean).join(', ');
    return [line, rest].filter(Boolean).join(', ') || null;
});
const printPage = () => window.print();
function back() {
    if (window.history.length > 1) router.back();
    else router.push('/');
}
</script>

<template>
    <div v-if="r.loading.value && !d" class="space-y-4" aria-busy="true">
        <Skeleton class="h-10 w-72" />
        <Skeleton class="h-80 rounded-xl" />
    </div>
    <div v-else-if="r.error.value" class="card"><LoadError :error="r.error.value" @retry="r.reload()" /></div>

    <div v-else-if="d" class="mx-auto max-w-4xl">
        <div class="print:hidden">
            <button type="button" class="mb-2 inline-flex items-center gap-1 text-[13px] font-medium text-muted-foreground hover:text-foreground" @click="back">← Back</button>
        </div>
        <PageHeader title="Tattoo informed consent & medical history" :description="`${d.artist.name ?? ''}${d.artist.address ? ` · ${d.artist.address}` : ''}`">
            <template #actions>
                <div class="flex gap-2 print:hidden">
                    <Button v-if="d.pdfUrl" variant="outline" size="sm" :href="d.pdfUrl" target="_blank" rel="noopener"><FileText /> PDF</Button>
                    <Button size="sm" @click="printPage"><Printer /> Print</Button>
                </div>
            </template>
        </PageHeader>

        <div class="space-y-4">
            <Card class="animate-page">
                <CardHeader title="Client information" :description="`Signed ${fmtDate(d.todaysDate)}`" />
                <CardBody>
                    <DescriptionList
                        :items="[
                            { label: 'Name', value: d.name },
                            { label: 'Birth date', value: d.birthdate ? fmtDate(d.birthdate) : null },
                            { label: 'Phone', value: d.phone },
                            { label: 'Email', value: d.customer?.email },
                            { label: 'Address', value: address, full: true },
                            { label: 'Country', value: d.country },
                        ]"
                    />
                </CardBody>
            </Card>

            <Card class="animate-page">
                <CardHeader title="Medical history" />
                <ul class="divide-y">
                    <li v-for="a in d.answers" :key="a.key" class="flex items-center justify-between gap-4 px-5 py-2.5 text-sm">
                        <span>{{ a.label }}</span>
                        <Badge :tone="(a.key === 'general_good_health' ? !a.value : a.value) ? 'warning' : 'neutral'">{{ a.value ? 'Yes' : 'No' }}</Badge>
                    </li>
                </ul>
                <CardBody class="space-y-4 border-t">
                    <div>
                        <p class="mb-2 text-sm font-medium">Any history of or current conditions of</p>
                        <div class="grid gap-1.5 sm:grid-cols-2 lg:grid-cols-3">
                            <p v-for="c in d.conditions" :key="c.key" :class="['flex items-center gap-2 text-[13px]', c.value ? 'font-medium text-foreground' : 'text-muted-foreground']">
                                <CheckCircle2 v-if="c.value" class="size-4 text-warning" />
                                <Circle v-else class="size-4 opacity-40" />
                                {{ c.label }}
                            </p>
                        </div>
                        <p v-if="!flagged.length" class="mt-2 text-[13px] text-muted-foreground">No conditions checked.</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-muted-foreground">Explanation</p>
                        <p class="mt-0.5 whitespace-pre-line text-sm">{{ d.note || '—' }}</p>
                    </div>
                </CardBody>
            </Card>

            <Card class="animate-page">
                <CardHeader title="Signature & ID" />
                <CardBody class="grid gap-4 sm:grid-cols-3">
                    <figure v-for="[label, url] in [['Signature', d.signatureUrl], ['Driver licence front', d.licenceFrontUrl], ['Driver licence back', d.licenceBackUrl]]" :key="label" class="space-y-1.5">
                        <figcaption class="text-xs font-medium text-muted-foreground">{{ label }}</figcaption>
                        <button v-if="url" type="button" class="block w-full overflow-hidden rounded-lg border bg-white" @click="show(url)">
                            <img :src="url" :alt="label" class="h-36 w-full object-contain" />
                        </button>
                        <p v-else class="grid h-36 place-items-center rounded-lg border border-dashed text-[13px] text-muted-foreground">Not provided</p>
                    </figure>
                </CardBody>
            </Card>

            <Card class="animate-page">
                <CardHeader title="Release" />
                <CardBody>
                    <div :class="['relative space-y-3 overflow-hidden text-[13px] leading-relaxed text-muted-foreground', legalOpen ? '' : 'max-h-32 print:max-h-none']">
                        <p v-for="(p, i) in d.legal" :key="i">{{ p }}</p>
                        <div v-if="!legalOpen" class="absolute inset-x-0 bottom-0 h-12 bg-gradient-to-t from-card to-transparent print:hidden" />
                    </div>
                    <Button variant="ghost" size="sm" class="mt-2 print:hidden" @click="legalOpen = !legalOpen">
                        <ChevronDown :class="['transition-transform', legalOpen && 'rotate-180']" /> {{ legalOpen ? 'Show less' : 'Show the full release' }}
                    </Button>
                </CardBody>
            </Card>
        </div>
        <Lightbox v-model:index="shown" :images="images" alt="Medical form image" />
    </div>
</template>
