<script setup>
import { computed, ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { FileText, ImageOff, Stethoscope } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { fmtDate } from '@/lib/format';
import { toast } from '@/lib/toast';
import { money } from '@/lib/utils';
import { useRequest } from '@/composables/useRequest';
import DataTable from '@/components/data/DataTable.vue';
import PageHeader from '@/components/data/PageHeader.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import DescriptionList from '@/components/ui/DescriptionList.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Lightbox from '@/components/ui/Lightbox.vue';
import LoadError from '@/components/ui/LoadError.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import Textarea from '@/components/ui/Textarea.vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';

/** Client profile for the artist (Blade artists.view-user-details): info, note, payments, medical forms, artworks. */
const props = defineProps({ id: { type: String, required: true } });
const r = useRequest(() => api.get(`/clients/${props.id}`).then((x) => x.data), { deps: () => props.id });
const d = computed(() => r.data.value);

const note = ref('');
const savingNote = ref(false);
watch(d, (v) => (note.value = v?.note ?? ''), { immediate: true });
async function saveNote() {
    savingNote.value = true;
    try {
        const res = await api.put(`/clients/${props.id}/note`, { note: note.value });
        toast.success(res.message);
        r.data.value.note = res.note;
    } catch (e) {
        toast.error(e.message);
    } finally {
        savingNote.value = false;
    }
}

// Artworks gallery, "load more" like the Blade page.
const art = ref([]);
const artPage = ref(0);
const artMore = ref(false);
const artBusy = ref(false);
async function loadArt(reset = false) {
    artBusy.value = true;
    try {
        const page = reset ? 1 : artPage.value + 1;
        const res = await api.get(`/clients/${props.id}/artworks`, { page, pageSize: 8 });
        art.value = reset ? res.data : [...art.value, ...res.data];
        artPage.value = page;
        artMore.value = res.meta.page < res.meta.lastPage;
    } catch {
        /* gallery stays as it is */
    } finally {
        artBusy.value = false;
    }
}
watch(() => props.id, () => loadArt(true), { immediate: true });
const images = computed(() => art.value.filter((a) => a.imageUrl).map((a) => a.imageUrl));
const shown = ref(null);

const payCols = [
    { key: 'date', label: 'Date', primary: true },
    { key: 'appointment', label: 'Appointment / walk-in' },
    { key: 'design', label: 'Design' },
    { key: 'price', label: 'Price', align: 'right' },
    { key: 'paid', label: 'Paid', align: 'right' },
    { key: 'totalDue', label: 'Total due', align: 'right' },
    { key: 'tips', label: 'Tips', align: 'right', hideOnMobile: true },
    { key: 'fees', label: 'CC fees', align: 'right', hideOnMobile: true },
    { key: 'paymentMethod', label: 'Method', hideOnMobile: true },
    { key: 'shopPercentage', label: 'Shop', align: 'right', hideOnMobile: true },
    { key: 'artistPercentage', label: 'Artist', align: 'right', hideOnMobile: true },
];
const moneySlots = ['price', 'paid', 'totalDue', 'tips', 'fees', 'shopPercentage', 'artistPercentage'].map((key) => ({ key, slot: `cell-${key}` }));
</script>

<template>
    <div v-if="r.loading.value && !d" class="space-y-4" aria-busy="true">
        <Skeleton class="h-16 w-80" />
        <Skeleton class="h-72 rounded-xl" />
    </div>
    <template v-else-if="r.error.value">
        <PageHeader :back="{ to: '/studio/walk-ins', label: 'Walk-ins' }" title="Client" />
        <div class="card"><LoadError :error="r.error.value" @retry="r.reload()" /></div>
    </template>

    <template v-else-if="d">
        <div class="mb-6 flex animate-page items-center gap-4">
            <UserAvatar :name="d.name" :src="d.avatarUrl" class="size-16 ring-0" />
            <div class="min-w-0">
                <h1 class="truncate text-2xl font-semibold tracking-tight">{{ d.name }}</h1>
                <p class="text-sm text-muted-foreground">{{ d.convertedAt ? `Converted as customer ${fmtDate(d.convertedAt)}` : d.email }}</p>
            </div>
        </div>

        <div class="grid items-start gap-4 lg:grid-cols-[1fr_22rem]">
            <div class="min-w-0 space-y-4">
                <Card class="animate-page">
                    <CardHeader title="Client information" />
                    <CardBody>
                        <DescriptionList
                            :items="[
                                { label: 'Name', value: d.name },
                                { label: 'Email', value: d.email },
                                { label: 'Phone', value: d.phone },
                                { label: 'Date of birth', value: d.dob ? fmtDate(d.dob) : null },
                                { label: 'Sex', value: d.sex },
                                { label: 'Country', value: d.country },
                                { label: 'State / province', value: d.state },
                                { label: 'City', value: d.city },
                                { label: 'Address 1', value: d.address },
                                { label: 'Address 2', value: d.address2 },
                                { label: 'Zip / postal code', value: d.zipcode },
                            ]"
                        />
                    </CardBody>
                </Card>

                <div class="animate-page">
                    <h2 class="mb-2 text-[15px] font-semibold">Payments</h2>
                    <DataTable :rows="d.payments" :columns="payCols" empty-title="No payments yet" :row-to="(p) => `/studio/payments/${p.id}`">
                        <template #cell-date="{ row }"><span class="tabular">{{ fmtDate(row.date) }}</span></template>
                        <template #cell-appointment="{ row }">
                            <RouterLink v-if="row.appointmentId" :to="`/studio/appointments/${row.appointmentId}`" class="tabular text-primary hover:underline">#{{ row.appointmentIdentifier }}</RouterLink>
                            <span v-else class="font-medium">Walk-in</span>
                        </template>
                        <template v-for="m in moneySlots" :key="m.key" #[m.slot]="{ row }">{{ money(row[m.key]) }}</template>
                    </DataTable>
                    <div v-if="d.payments.length" class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                        <div v-for="[k, label] in [['price', 'Total price'], ['paid', 'Paid'], ['totalDue', 'Due'], ['tips', 'Tips']]" :key="k" class="rounded-lg bg-muted/40 p-3">
                            <p class="text-xs text-muted-foreground">{{ label }}</p>
                            <p class="tabular text-[15px] font-semibold">{{ money(d.totals[k]) }}</p>
                        </div>
                    </div>
                </div>

                <Card class="animate-page">
                    <CardHeader title="Artwork gallery" />
                    <CardBody>
                        <EmptyState v-if="!artBusy && !art.length" :icon="ImageOff" title="No artworks yet" body="Artworks you tag with this client show up here." />
                        <ul v-else class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <li v-for="(a, i) in art" :key="a.id" class="stagger" :style="{ '--i': i }">
                                <button type="button" class="block w-full overflow-hidden rounded-lg border bg-muted" :disabled="!a.imageUrl" @click="shown = images.indexOf(a.imageUrl)">
                                    <img v-if="a.imageUrl" :src="a.imageUrl" :alt="a.title || 'Artwork'" class="aspect-square w-full object-cover transition-transform hover:scale-[1.03]" />
                                    <span v-else class="grid aspect-square place-items-center text-muted-foreground"><ImageOff class="size-5" /></span>
                                </button>
                            </li>
                        </ul>
                        <div v-if="artMore" class="mt-4 text-center"><Button variant="outline" size="sm" :loading="artBusy" @click="loadArt()">Load more</Button></div>
                    </CardBody>
                </Card>
            </div>

            <div class="space-y-4 lg:sticky lg:top-20">
                <Card class="animate-page">
                    <CardHeader title="Note" description="Only you see this." />
                    <CardBody class="space-y-3">
                        <Textarea v-model="note" :maxlength="5000" rows="7" placeholder="Enter any note here…" aria-label="Note" />
                        <Button size="sm" :loading="savingNote" :disabled="note === (d.note ?? '')" @click="saveNote">Update note</Button>
                    </CardBody>
                </Card>
                <Card class="animate-page">
                    <CardHeader title="Medical history" />
                    <ul v-if="d.medicalForms.length" class="divide-y">
                        <li v-for="m in d.medicalForms" :key="m.id" class="flex items-center gap-3 px-5 py-3">
                            <Stethoscope class="size-4 shrink-0 text-muted-foreground" />
                            <div class="min-w-0 flex-1">
                                <p class="tabular text-sm font-medium">{{ fmtDate(m.date) }}</p>
                                <p class="text-xs text-muted-foreground">{{ m.appointmentIdentifier ? `#${m.appointmentIdentifier}` : 'Walk-in' }}</p>
                            </div>
                            <Button size="xs" variant="outline" :to="`/studio/medical-forms/${m.id}`">View</Button>
                            <Button v-if="m.pdfUrl" size="icon-xs" variant="ghost" :href="m.pdfUrl" target="_blank" rel="noopener" aria-label="PDF"><FileText /></Button>
                        </li>
                    </ul>
                    <CardBody v-else><p class="text-sm text-muted-foreground">No medical forms yet.</p></CardBody>
                </Card>
            </div>
        </div>
        <Lightbox v-model:index="shown" :images="images" alt="Artwork" />
    </template>
</template>
