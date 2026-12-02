<script setup>
import { ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { Trash2, Undo2 } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { toast } from '@/lib/toast';
import { useForm } from '@/composables/useForm';
import { useRequest } from '@/composables/useRequest';
import PageHeader from '@/components/data/PageHeader.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardFooter from '@/components/ui/CardFooter.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import DateInput from '@/components/ui/DateInput.vue';
import Field from '@/components/ui/Field.vue';
import FileDrop from '@/components/ui/FileDrop.vue';
import Input from '@/components/ui/Input.vue';
import LoadError from '@/components/ui/LoadError.vue';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import Textarea from '@/components/ui/Textarea.vue';

const props = defineProps({ id: { type: String, required: true } });
const router = useRouter();
const { data: c, loading, error, reload } = useRequest(() => api.get(`/content/conventions/${props.id}`), { deps: () => props.id });

const FIELDS = {
    vContactPerson: 'contactPerson',
    vContactEmail: 'contactEmail',
    vPhoneNumber: 'phoneNumber',
    vEventName: 'eventName',
    vEventId: 'eventId',
    vEventLocationName: 'eventLocationName',
    vStreetAddress: 'streetAddress',
    vCity: 'city',
    vState: 'state',
    vZip: 'zip',
    dEventStartDate: 'startDate',
    dEventEndDate: 'endDate',
    tEventDescription: 'description',
    vFacebook: 'facebook',
    vInstagram: 'instagram',
    vWebsite: 'website',
    vTickets: 'tickets',
    vEmail: 'email',
    tBoothInformation: 'boothInformation',
    iNumberOfTattooArtists: 'numberOfArtists',
    iNumberOfVendors: 'numberOfVendors',
    eStatus: 'status',
    vRejectReason: 'rejectReason',
};
const form = useForm(Object.fromEntries(Object.keys(FIELDS).map((k) => [k, ''])));
const banner = ref(null);
const removeBanner = ref(false);

watch(c, (v) => {
    if (!v) return;
    form.reset(Object.fromEntries(Object.entries(FIELDS).map(([k, src]) => [k, v[src] === null || v[src] === undefined ? '' : String(v[src])])));
    banner.value = null;
    removeBanner.value = false;
}, { immediate: true });

const back = () => ({ to: `/admin/conventions/${props.id}`, label: c.value?.eventName ?? 'Convention' });
const STATUS = [
    { value: 'Pending', label: 'Pending' },
    { value: 'Approved', label: 'Approved' },
    { value: 'Rejected', label: 'Rejected' },
];

const save = form.submit(async (v) => {
    const body = { ...v };
    if (v.eStatus !== 'Rejected') body.vRejectReason = '';
    if (banner.value) body.vEventBanner = banner.value;
    else if (removeBanner.value) body.remove_banner = true;
    const res = await api.upload(`/content/conventions/${props.id}`, body);
    toast.success(res.message);
    router.push(`/admin/conventions/${props.id}`);
});
</script>

<template>
    <template v-if="loading && !c">
        <PageHeader title="Edit convention" :back="{ to: '/admin/conventions', label: 'Conventions' }" />
        <div class="card space-y-4 p-6"><Skeleton v-for="i in 6" :key="i" class="h-9 w-full" /></div>
    </template>
    <template v-else-if="error">
        <PageHeader title="Edit convention" :back="{ to: '/admin/conventions', label: 'Conventions' }" />
        <div class="card"><LoadError :error="error" @retry="reload" /></div>
    </template>
    <form v-else-if="c" class="mx-auto max-w-4xl" novalidate @submit.prevent="save">
        <PageHeader title="Edit convention" :back="back()" :description="c.eventName">
            <template #actions>
                <Button variant="outline" :to="`/admin/conventions/${id}`" :disabled="form.busy">Cancel</Button>
                <Button type="submit" :loading="form.busy" loading-text="Saving">Save changes</Button>
            </template>
        </PageHeader>

        <div class="space-y-5">
            <Card>
                <CardHeader title="Review status" />
                <CardBody class="grid gap-4 sm:grid-cols-2">
                    <Field v-slot="p" label="Status" required :error="form.errors.eStatus">
                        <NativeSelect :id="p.id" v-model="form.values.eStatus" :invalid="p.invalid" :options="STATUS" />
                    </Field>
                    <Alert v-if="form.values.eStatus !== c.status" tone="info" class="self-end">Changing the status here doesn't email the submitter.</Alert>
                    <Field v-if="form.values.eStatus === 'Rejected'" v-slot="p" class="sm:col-span-2" label="Rejection reason" required :error="form.errors.vRejectReason">
                        <Textarea :id="p.id" v-model="form.values.vRejectReason" :invalid="p.invalid" :maxlength="500" rows="3" />
                    </Field>
                </CardBody>
            </Card>

            <Card>
                <CardHeader title="Contact person" />
                <CardBody class="grid gap-4 sm:grid-cols-3">
                    <Field v-slot="p" label="Contact person" required :error="form.errors.vContactPerson">
                        <Input :id="p.id" v-model="form.values.vContactPerson" :invalid="p.invalid" maxlength="100" />
                    </Field>
                    <Field v-slot="p" label="Contact email" required :error="form.errors.vContactEmail">
                        <Input :id="p.id" v-model="form.values.vContactEmail" :invalid="p.invalid" type="email" maxlength="100" />
                    </Field>
                    <Field v-slot="p" label="Phone number" :error="form.errors.vPhoneNumber">
                        <Input :id="p.id" v-model="form.values.vPhoneNumber" :invalid="p.invalid" type="tel" inputmode="tel" maxlength="20" class="tabular" />
                    </Field>
                </CardBody>
            </Card>

            <Card>
                <CardHeader title="Event" />
                <CardBody class="grid gap-4 sm:grid-cols-2">
                    <Field v-slot="p" label="Event name" required :error="form.errors.vEventName">
                        <Input :id="p.id" v-model="form.values.vEventName" :invalid="p.invalid" maxlength="200" />
                    </Field>
                    <Field v-slot="p" label="Event ID" :error="form.errors.vEventId">
                        <Input :id="p.id" v-model="form.values.vEventId" :invalid="p.invalid" maxlength="50" />
                    </Field>
                    <Field v-slot="p" label="Start date" required :error="form.errors.dEventStartDate">
                        <DateInput :id="p.id" v-model="form.values.dEventStartDate" :invalid="p.invalid" />
                    </Field>
                    <Field v-slot="p" label="End date" required :error="form.errors.dEventEndDate">
                        <DateInput :id="p.id" v-model="form.values.dEventEndDate" :invalid="p.invalid" :min="form.values.dEventStartDate || undefined" />
                    </Field>
                    <Field v-slot="p" class="sm:col-span-2" label="Description" required :error="form.errors.tEventDescription">
                        <Textarea :id="p.id" v-model="form.values.tEventDescription" :invalid="p.invalid" :maxlength="2000" rows="5" />
                    </Field>
                    <Field v-slot="p" label="Number of tattoo artists" :error="form.errors.iNumberOfTattooArtists">
                        <Input :id="p.id" v-model="form.values.iNumberOfTattooArtists" :invalid="p.invalid" type="number" min="0" inputmode="numeric" class="tabular" />
                    </Field>
                    <Field v-slot="p" label="Number of vendors" :error="form.errors.iNumberOfVendors">
                        <Input :id="p.id" v-model="form.values.iNumberOfVendors" :invalid="p.invalid" type="number" min="0" inputmode="numeric" class="tabular" />
                    </Field>
                    <Field v-slot="p" class="sm:col-span-2" label="Booth information" :error="form.errors.tBoothInformation">
                        <Textarea :id="p.id" v-model="form.values.tBoothInformation" :invalid="p.invalid" rows="3" />
                    </Field>
                </CardBody>
            </Card>

            <Card>
                <CardHeader title="Venue location" />
                <CardBody class="grid gap-4 sm:grid-cols-2">
                    <Field v-slot="p" label="Venue / location name" :error="form.errors.vEventLocationName">
                        <Input :id="p.id" v-model="form.values.vEventLocationName" :invalid="p.invalid" maxlength="200" />
                    </Field>
                    <Field v-slot="p" label="Street address" required :error="form.errors.vStreetAddress">
                        <Input :id="p.id" v-model="form.values.vStreetAddress" :invalid="p.invalid" maxlength="255" autocomplete="street-address" />
                    </Field>
                    <Field v-slot="p" label="City" required :error="form.errors.vCity">
                        <Input :id="p.id" v-model="form.values.vCity" :invalid="p.invalid" maxlength="100" />
                    </Field>
                    <div class="grid grid-cols-2 gap-4">
                        <Field v-slot="p" label="State" required :error="form.errors.vState">
                            <Input :id="p.id" v-model="form.values.vState" :invalid="p.invalid" maxlength="100" />
                        </Field>
                        <Field v-slot="p" label="Zip code" required :error="form.errors.vZip">
                            <Input :id="p.id" v-model="form.values.vZip" :invalid="p.invalid" maxlength="20" class="tabular" />
                        </Field>
                    </div>
                </CardBody>
            </Card>

            <Card>
                <CardHeader title="Event banner" description="JPEG or PNG, up to 2 MB." />
                <CardBody class="space-y-3">
                    <FileDrop
                        v-model="banner"
                        accept="image/jpeg,image/png"
                        :max-mb="2"
                        :current="!removeBanner ? c.bannerUrl : null"
                        :invalid="Boolean(form.errors.vEventBanner)"
                        label="Drop a new banner here or click to browse"
                        @error="(m) => (form.errors.vEventBanner = m)"
                    />
                    <p v-if="form.errors.vEventBanner" role="alert" class="text-[13px] font-medium text-danger">{{ form.errors.vEventBanner }}</p>
                    <template v-if="c.bannerUrl && !banner">
                        <Button v-if="!removeBanner" variant="ghost" size="sm" class="text-danger" @click="removeBanner = true"><Trash2 /> Remove current banner</Button>
                        <div v-else class="flex flex-wrap items-center gap-2 text-[13px] text-muted-foreground">
                            The current banner will be removed when you save.
                            <Button variant="ghost" size="sm" @click="removeBanner = false"><Undo2 /> Keep it</Button>
                        </div>
                    </template>
                </CardBody>
            </Card>

            <Card>
                <CardHeader title="Links & public email" />
                <CardBody class="grid gap-4 sm:grid-cols-2">
                    <Field v-slot="p" label="Website" :error="form.errors.vWebsite">
                        <Input :id="p.id" v-model="form.values.vWebsite" :invalid="p.invalid" maxlength="255" inputmode="url" placeholder="www.example.com" />
                    </Field>
                    <Field v-slot="p" label="Tickets" :error="form.errors.vTickets">
                        <Input :id="p.id" v-model="form.values.vTickets" :invalid="p.invalid" maxlength="255" inputmode="url" />
                    </Field>
                    <Field v-slot="p" label="Facebook" :error="form.errors.vFacebook">
                        <Input :id="p.id" v-model="form.values.vFacebook" :invalid="p.invalid" maxlength="255" placeholder="Page name or link" />
                    </Field>
                    <Field v-slot="p" label="Instagram" :error="form.errors.vInstagram">
                        <Input :id="p.id" v-model="form.values.vInstagram" :invalid="p.invalid" maxlength="255" placeholder="Handle or link" />
                    </Field>
                    <Field v-slot="p" label="Event email" :error="form.errors.vEmail">
                        <Input :id="p.id" v-model="form.values.vEmail" :invalid="p.invalid" type="email" maxlength="100" />
                    </Field>
                </CardBody>
                <CardFooter class="justify-end gap-2">
                    <Button variant="outline" :to="`/admin/conventions/${id}`" :disabled="form.busy">Cancel</Button>
                    <Button type="submit" :loading="form.busy" loading-text="Saving">Save changes</Button>
                </CardFooter>
            </Card>
        </div>
    </form>
</template>
