<script setup>
import { computed, ref } from 'vue';
import { CalendarDays, Check, ExternalLink, MapPin, Pencil, X } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { fmtAgo, fmtDateTime } from '@/lib/format';
import { useRequest } from '@/composables/useRequest';
import { CONVENTION_TONE, dateRange, fmtPhone, place } from '@/lib/content/conventions';
import { approveConvention } from '@/lib/content/conventionActions';
import PageHeader from '@/components/data/PageHeader.vue';
import Alert from '@/components/ui/Alert.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import DescriptionList from '@/components/ui/DescriptionList.vue';
import Lightbox from '@/components/ui/Lightbox.vue';
import LoadError from '@/components/ui/LoadError.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import ConventionRejectModal from '@/components/content/ConventionRejectModal.vue';

const props = defineProps({ id: { type: String, required: true } });
const { data: c, loading, error, reload } = useRequest(() => api.get(`/content/conventions/${props.id}`), { deps: () => props.id });
const back = { to: '/admin/conventions', label: 'Conventions' };
const rejectOpen = ref(false);
const lightbox = ref(null);
const gallery = computed(() => (c.value ? [c.value.bannerUrl, ...c.value.images.map((i) => i.url)].filter(Boolean) : []));

const links = computed(() =>
    c.value
        ? [
              { label: 'Website', href: c.value.website },
              { label: 'Tickets', href: c.value.tickets },
              { label: 'Facebook', href: c.value.facebook },
              { label: 'Instagram', href: c.value.instagram },
          ].filter((l) => l.href)
        : [],
);
const contact = computed(() => [
    { label: 'Contact name', value: c.value.contactPerson },
    { label: 'Email address', value: c.value.contactEmail },
    { label: 'Phone number', value: fmtPhone(c.value.phoneNumber) },
    { label: 'Event email address', value: c.value.email },
]);
const stats = computed(() => [
    { label: 'Event ID', value: c.value.eventId },
    { label: 'Tattoo artists', value: c.value.numberOfArtists },
    { label: 'Vendors', value: c.value.numberOfVendors },
    { label: 'Submitted', value: fmtDateTime(c.value.createdAt) },
]);

const emailSlot = 'value-Email address';
const setConvention = (u) => u && (c.value = u);

async function approve() {
    const updated = await approveConvention(c.value);
    if (updated) c.value = updated;
}
</script>

<template>
    <template v-if="loading && !c">
        <PageHeader title="Convention" :back="back" />
        <div class="grid gap-5 lg:grid-cols-3">
            <div class="space-y-4 lg:col-span-2"><Skeleton class="aspect-[2/1] w-full rounded-xl" /><Skeleton class="h-24 w-full" /></div>
            <Skeleton class="h-64 w-full rounded-xl" />
        </div>
    </template>
    <template v-else-if="error">
        <PageHeader title="Convention" :back="back" />
        <div class="card"><LoadError :error="error" :title="error.status === 404 ? 'Convention not found' : undefined" @retry="reload" /></div>
    </template>
    <template v-else-if="c">
        <PageHeader :title="c.eventName" :back="back" :description="`Submitted ${fmtAgo(c.createdAt)} by ${c.contactPerson}`">
            <template #meta><Badge :tone="CONVENTION_TONE[c.status] ?? 'neutral'" dot>{{ c.status }}</Badge></template>
            <template #actions>
                <Button variant="outline" size="sm" :to="`/admin/conventions/${c.id}/edit`"><Pencil /> Edit</Button>
                <template v-if="c.status === 'Pending'">
                    <Button variant="outline" size="sm" class="text-danger" @click="rejectOpen = true"><X /> Reject</Button>
                    <Button size="sm" @click="approve"><Check /> Approve</Button>
                </template>
            </template>
        </PageHeader>

        <Alert v-if="c.rejectReason" tone="danger" title="Rejection reason" class="mb-5">{{ c.rejectReason }}</Alert>

        <div class="grid gap-5 lg:grid-cols-3">
            <div class="min-w-0 space-y-5 lg:col-span-2">
                <Card>
                    <CardHeader title="Overview" />
                    <CardBody class="space-y-5">
                        <button v-if="c.bannerUrl" type="button" class="block w-full overflow-hidden rounded-xl border" @click="lightbox = 0">
                            <img :src="c.bannerUrl" :alt="`${c.eventName} banner`" class="max-h-80 w-full object-cover transition-transform duration-300 hover:scale-[1.02]" />
                        </button>
                        <div class="grid gap-3 text-sm sm:grid-cols-2">
                            <p class="flex items-center gap-2"><CalendarDays class="size-4 shrink-0 text-muted-foreground" /><span class="tabular">{{ dateRange(c.startDate, c.endDate) }}</span></p>
                            <p class="flex items-start gap-2">
                                <MapPin class="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                                <span>
                                    <span class="block font-medium">{{ c.eventLocationName || 'Location not specified' }}</span>
                                    <span class="text-muted-foreground">{{ [c.streetAddress, place(c), c.zip].filter(Boolean).join(', ') }}</span>
                                </span>
                            </p>
                        </div>
                        <div>
                            <h3 class="mb-1.5 text-xs font-medium text-muted-foreground">Description</h3>
                            <p class="whitespace-pre-line text-sm leading-relaxed">{{ c.description || 'No description has been provided for this convention.' }}</p>
                        </div>
                    </CardBody>
                </Card>

                <Card v-if="c.boothInformation">
                    <CardHeader title="Booth information" />
                    <CardBody><p class="whitespace-pre-line text-sm leading-relaxed">{{ c.boothInformation }}</p></CardBody>
                </Card>

                <Card v-if="c.images.length">
                    <CardHeader title="Event images" :description="`${c.images.length} uploaded with the submission`" />
                    <CardBody>
                        <div class="grid grid-cols-3 gap-2 sm:grid-cols-4">
                            <button
                                v-for="(img, i) in c.images"
                                :key="img.id"
                                type="button"
                                class="stagger overflow-hidden rounded-lg border"
                                :style="{ '--i': i }"
                                @click="lightbox = gallery.indexOf(img.url)"
                            >
                                <img :src="img.url" :alt="img.name" loading="lazy" class="aspect-square w-full object-cover transition-transform duration-300 hover:scale-105" />
                            </button>
                        </div>
                    </CardBody>
                </Card>
            </div>

            <div class="min-w-0 space-y-5">
                <Card>
                    <CardHeader title="Contact person" />
                    <CardBody>
                        <DescriptionList :items="contact" :columns="1">
                            <template #[emailSlot]="{ item }">
                                <a v-if="item.value" :href="`mailto:${item.value}`" class="text-primary hover:underline">{{ item.value }}</a>
                                <span v-else class="text-muted-foreground">N/A</span>
                            </template>
                        </DescriptionList>
                    </CardBody>
                </Card>
                <Card>
                    <CardHeader title="Event details" />
                    <CardBody><DescriptionList :items="stats" :columns="1" /></CardBody>
                </Card>
                <Card v-if="links.length">
                    <CardHeader title="Associated links" />
                    <CardBody class="space-y-3">
                        <div v-for="l in links" :key="l.label" class="min-w-0">
                            <p class="text-xs font-medium text-muted-foreground">{{ l.label }}</p>
                            <a :href="l.href" target="_blank" rel="noopener noreferrer" class="inline-flex max-w-full items-center gap-1 break-all text-sm text-primary hover:underline">
                                {{ l.href.replace(/^https?:\/\/(www\.)?/, '') }} <ExternalLink class="size-3 shrink-0" />
                            </a>
                        </div>
                    </CardBody>
                </Card>
            </div>
        </div>

        <Lightbox v-model:index="lightbox" :images="gallery" :alt="c.eventName" />
        <ConventionRejectModal v-model:open="rejectOpen" :convention="c" @done="setConvention" />
    </template>
</template>
