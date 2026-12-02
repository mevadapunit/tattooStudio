<script setup>
import { computed, ref } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { ArrowLeft, ArrowRight, CheckCircle2, MessageSquareQuote, Search, Send } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { cn } from '@/lib/utils';
import { toast } from '@/lib/toast';
import { useForm } from '@/composables/useForm';
import { useRequest } from '@/composables/useRequest';
import { useLookups, useQuoteOptions } from '@/lib/customer/options';
import { artistHref, zoneName } from '@/lib/customer/constants';
import PageHeader from '@/components/data/PageHeader.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardFooter from '@/components/ui/CardFooter.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Field from '@/components/ui/Field.vue';
import FileDrop from '@/components/ui/FileDrop.vue';
import Input from '@/components/ui/Input.vue';
import Select from '@/components/ui/Select.vue';
import Skeleton from '@/components/ui/Skeleton.vue';
import Textarea from '@/components/ui/Textarea.vue';
import ArtistCard from '@/components/customer/ArtistCard.vue';
import BodyMap from '@/components/customer/BodyMap.vue';
import BookingJourney from '@/components/customer/BookingJourney.vue';
import ChoiceChips from '@/components/customer/ChoiceChips.vue';

/** Request a quote: details tab + body map tab, optional reference image. `?artist=<id>` picks the artist. */
const route = useRoute();
const artistId = computed(() => (/^\d{1,9}$/.test(String(route.query.artist ?? '')) ? Number(route.query.artist) : null));
const artist = useRequest(() => (artistId.value ? api.get(`/customer/artists/${artistId.value}`) : Promise.resolve(null)), { deps: artistId });
const options = useQuoteOptions();
const lookups = useLookups();

const blank = { designName: '', size: '', color: '', ageGroup: '', budget: '', whenGetTattooed: '', description: '', frontBackView: '', referenceImage: null };
const form = useForm(blank);
const tab = ref('details');
const progress = ref(null);
const done = ref(null);

const RULES = {
    designName: (v) => (!v.trim() ? 'Give your design a name' : v.trim().length > 120 ? 'Keep the design name under 120 characters' : null),
    size: (v) => (!v ? 'Select a size' : null),
    color: (v) => (!v ? 'Select a color style' : null),
    ageGroup: (v) => (!v ? 'Select your age group' : null),
    budget: (v) => (!v ? 'Select a budget' : null),
    whenGetTattooed: (v) => (!v ? "Tell us when you'd like it done" : null),
    description: (v) => (v.length > 2000 ? 'Keep the description under 2000 characters' : null),
};
function checkDetails() {
    form.clearErrors();
    for (const [k, rule] of Object.entries(RULES)) {
        const m = rule(String(form.values[k] ?? ''));
        if (m) form.errors[k] = m;
    }
    return !Object.keys(form.errors).length;
}
function toPlacement() {
    if (!checkDetails()) return;
    tab.value = 'placement';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

const submit = form.submit(async (v) => {
    if (!checkDetails()) return (tab.value = 'details');
    const payload = { ...v, artistId: artistId.value };
    if (!payload.referenceImage) delete payload.referenceImage;
    progress.value = v.referenceImage ? 0 : null;
    try {
        done.value = await api.upload('/customer/quotes', payload, (p) => v.referenceImage && (progress.value = p));
        toast.success('Quote request sent');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (e) {
        form.applyError(e);
        // Jump back to the tab holding the first error.
        if (Object.keys(e.fields ?? {}).some((k) => k !== 'frontBackView')) tab.value = 'details';
    } finally {
        progress.value = null;
    }
});

function again() {
    done.value = null;
    form.reset(blank);
    tab.value = 'details';
}
const names = computed(() => new Map((lookups.value?.bodyPlacements ?? []).map((b) => [b.value ?? '', b.name ?? ''])));
const zone = computed(() => (form.values.frontBackView ? form.values.frontBackView.split(',').map((k) => names.value.get(k) || zoneName(k)).join(' + ') : null));
const summary = computed(() => [
    ['Design', form.values.designName],
    ['Size', form.values.size],
    ['Color', form.values.color],
    ['Budget', form.values.budget],
    ['Placement', zone.value],
]);
const opts = (list) => (list ?? []).map((s) => ({ value: s, label: s }));
</script>

<template>
    <div v-if="!artistId" class="mx-auto max-w-3xl">
        <PageHeader title="Request a quote" :back="{ to: '/account/quotes', label: 'My quotes' }" />
        <div class="card">
            <EmptyState :icon="MessageSquareQuote" title="Choose an artist first" body="Quotes go straight to one artist. Find someone whose work you love, then tap “Get a quote”.">
                <template #action><Button to="/account/artists"><Search /> Browse artists</Button></template>
            </EmptyState>
        </div>
    </div>

    <div v-else-if="done" class="mx-auto max-w-2xl py-6">
        <BookingJourney :journey="{ step: 'price', hint: `${artist.data.value?.name ?? 'The artist'} will look at your idea and send you a price. We'll email you.` }" />
        <div class="card animate-rise p-8 text-center">
            <div class="mx-auto mb-4 grid size-14 animate-pop place-items-center rounded-full bg-success-soft text-success"><CheckCircle2 class="size-7" /></div>
            <h1 class="text-2xl font-semibold tracking-tight">Request sent!</h1>
            <p class="mt-2 text-sm text-muted-foreground">{{ done.message }} We'll email you and notify you here as soon as {{ artist.data.value?.name ?? 'the artist' }} replies.</p>
            <div class="mt-6 flex flex-col justify-center gap-2 sm:flex-row">
                <Button to="/account/quotes">View my quotes</Button>
                <Button variant="outline" @click="again">Request another</Button>
            </div>
        </div>
    </div>

    <div v-else class="mx-auto max-w-5xl">
        <PageHeader title="Request a quote" description="Tell the artist about your idea. You'll get a price you can book in one tap." :back="{ to: artistHref(artistId), label: 'Artist profile' }" />
        <BookingJourney :journey="{ step: 'describe', hint: 'Tell the artist about your tattoo. It\'s free: you don\'t pay anything until you book a time.' }" />

        <Alert v-if="artist.error.value" tone="danger" title="This artist isn't available" class="mb-4">
            They may no longer be taking bookings. <RouterLink to="/account/artists" class="font-medium underline">Find another artist</RouterLink>.
        </Alert>

        <form method="post" novalidate class="grid gap-6 lg:grid-cols-[1fr_300px]" @submit.prevent="submit">
            <Card class="order-2 min-w-0 lg:order-1">
                <div class="px-5 pt-2">
                    <div class="flex gap-1 border-b" role="tablist">
                        <button
                            v-for="(t, i) in [{ value: 'details', label: 'Tattoo details' }, { value: 'placement', label: 'Body placement' }]"
                            :key="t.value"
                            type="button"
                            role="tab"
                            :aria-selected="tab === t.value"
                            :class="['relative inline-flex h-10 items-center gap-1.5 px-3 text-[13px] font-medium transition-colors', tab === t.value ? 'text-foreground' : 'text-muted-foreground hover:text-foreground']"
                            @click="tab = t.value"
                        >
                            <span class="inline-flex items-center gap-1.5">
                                <span :class="cn('tabular grid size-5 place-items-center rounded-full text-[11px] font-bold', tab === t.value ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground')">{{ i + 1 }}</span>
                                {{ t.label }}
                            </span>
                            <span v-if="tab === t.value" class="absolute inset-x-0 bottom-0 h-0.5 rounded-full bg-primary" />
                        </button>
                    </div>
                </div>

                <template v-if="tab === 'details'">
                    <CardBody class="animate-fade-in space-y-5">
                        <Field label="Design name" required :error="form.errors.designName">
                            <template #default="{ id, invalid }"><Input :id="id" v-model="form.values.designName" :invalid="invalid" placeholder="e.g. Lion's Pride" maxlength="120" /></template>
                        </Field>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <Field label="Size" required :error="form.errors.size">
                                <template #default="{ id, invalid }"><Select :id="id" v-model="form.values.size" :invalid="invalid" placeholder="Select size" :options="opts(options?.sizes)" /></template>
                            </Field>
                            <Field label="When do you want it?" required :error="form.errors.whenGetTattooed">
                                <template #default="{ id, invalid }"><Select :id="id" v-model="form.values.whenGetTattooed" :invalid="invalid" placeholder="Select timeframe" :options="opts(options?.timeframes)" /></template>
                            </Field>
                        </div>
                        <Field label="Color" required :error="form.errors.color">
                            <ChoiceChips v-model="form.values.color" :options="options?.colors ?? []" :invalid="Boolean(form.errors.color)" />
                        </Field>
                        <Field label="Budget" required :error="form.errors.budget">
                            <ChoiceChips v-model="form.values.budget" :options="options?.budgets ?? []" :invalid="Boolean(form.errors.budget)" />
                        </Field>
                        <Field label="Your age group" required :error="form.errors.ageGroup">
                            <ChoiceChips v-model="form.values.ageGroup" :options="options?.ageGroups ?? []" :invalid="Boolean(form.errors.ageGroup)" />
                        </Field>
                        <Field label="Describe your idea" hint="Style, meaning, details you'd love to see, anything the artist should know." :error="form.errors.description">
                            <template #default="{ id, invalid }">
                                <Textarea :id="id" v-model="form.values.description" :invalid="invalid" :maxlength="2000" placeholder="Describe your tattoo idea and where you'd like it" />
                            </template>
                        </Field>
                        <Field label="Reference image" hint="Optional · JPG, PNG, WebP or HEIC up to 10 MB" :error="form.errors.referenceImage">
                            <FileDrop v-model="form.values.referenceImage" accept="image/jpeg,image/png,image/webp,image/heic,image/heif" :max-mb="10" :progress="progress" label="Drop an inspiration photo or tap to browse" @error="(m) => (form.errors.referenceImage = m)" />
                        </Field>
                    </CardBody>
                    <CardFooter>
                        <Button @click="toPlacement">Continue <ArrowRight /></Button>
                    </CardFooter>
                </template>

                <template v-else>
                    <CardBody class="animate-fade-in">
                        <p class="mb-4 text-sm text-muted-foreground">Where on your body? Pick one area (optional, but it helps the artist price your piece).</p>
                        <BodyMap v-model="form.values.frontBackView" :mappings="lookups?.bodyPlacements ?? []" />
                        <p v-if="form.errors.frontBackView" class="mt-2 text-center text-[13px] font-medium text-danger">{{ form.errors.frontBackView }}</p>
                        <p class="mt-4 text-xs text-muted-foreground">Your request, photos and contact details are shared only with this artist to price and book your tattoo.</p>
                    </CardBody>
                    <CardFooter class="justify-between">
                        <Button variant="ghost" @click="tab = 'details'"><ArrowLeft /> Back</Button>
                        <Button type="submit" :loading="form.busy" :loading-text="progress != null ? `Uploading ${progress}%` : 'Sending'" :disabled="Boolean(artist.error.value)"><Send /> Send quote request</Button>
                    </CardFooter>
                </template>
            </Card>

            <aside class="order-1 space-y-4 lg:order-2">
                <Skeleton v-if="artist.loading.value" class="h-44 rounded-xl" />
                <ArtistCard v-else-if="artist.data.value" :artist="artist.data.value" />
                <Card class="hidden lg:block">
                    <CardHeader title="Your request" />
                    <CardBody class="space-y-2 text-[13px]">
                        <div v-for="[label, value] in summary" :key="label" class="flex justify-between gap-3">
                            <span class="text-muted-foreground">{{ label }}</span>
                            <span :class="['truncate text-right', !value && 'text-muted-foreground/60']">{{ value || '—' }}</span>
                        </div>
                        <p v-if="artist.data.value?.depositAmount > 0" class="pt-2 text-xs text-muted-foreground">This artist usually asks for a deposit of ${{ artist.data.value.depositAmount.toFixed(2) }} when you book.</p>
                    </CardBody>
                </Card>
            </aside>
        </form>
    </div>
</template>
