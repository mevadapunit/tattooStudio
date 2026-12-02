<script setup>
import { ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { ArrowRight, CheckCircle2, Download, FileSignature, ShieldCheck } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { auth } from '@/lib/auth';
import { fmtDateTime } from '@/lib/format';
import { toast } from '@/lib/toast';
import { useForm } from '@/composables/useForm';
import { useRequest } from '@/composables/useRequest';
import StandaloneShell from '@/components/artistaccount/StandaloneShell.vue';
import SignaturePad from '@/components/artistaccount/SignaturePad.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import CardBody from '@/components/ui/CardBody.vue';
import CardHeader from '@/components/ui/CardHeader.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import LoadError from '@/components/ui/LoadError.vue';
import Skeleton from '@/components/ui/Skeleton.vue';

/**
 * Artist › License agreement (Blade artists/agreement/sign). An unverified artist must sign before
 * using the panel; signing saves the signature and a PDF, verifies the account and emails the artist,
 * their sales person and the admin. Once signed it shows the signed copy.
 */
const router = useRouter();
const req = useRequest(() => api.get('/artist-account/agreement'));
const form = useForm({ artistName: '', artistEmail: '', agree: false });
const pad = ref(null);
const strokes = ref(0);
const prefilled = ref(false);

// Name and email start from the account, like the Blade form (both can be edited).
watch(req.data, (d) => {
    if (!d || prefilled.value) return;
    form.values.artistName = d.artist.name ?? '';
    form.values.artistEmail = d.artist.email ?? '';
    prefilled.value = true;
});

function onStrokes(n) {
    strokes.value = n;
    if (n) delete form.errors.signature;
}
function onAgree() {
    if (form.values.agree) delete form.errors.agree;
}

const SECTIONS = [
    {
        title: '1. Grant of License',
        body: 'The Artist gives permission for TattooMe to upload images from Instagram or other social media platforms in order to showcase your work on our website and mobile application. By uploading or submitting photographs or still images of tattoos through TattooMe, you grant TattooMe a perpetual, worldwide, non-exclusive, royalty-free license to use, display, store, reproduce, adapt, publish, and distribute such images (“Images”).',
    },
    {
        title: '2. Scope of Use',
        body: 'TattooMe may use the Images for the following purposes:',
        bullets: [
            'Displaying tattoo artwork within the TattooMe platform',
            'Maintaining an internal image database of tattoo work',
            'Marketing and promotional materials related to TattooMe',
            'Advertising, social media, emails, and similar promotional channels',
            'Internal business, training, and platform improvement purposes',
        ],
    },
    { title: '3. Ownership', body: 'You retain full ownership of your Images. This Agreement does not transfer ownership of your work to TattooMe.' },
    {
        title: '4. Client Likeness and Consent',
        body: 'You represent that you have obtained permission from any identifiable individual appearing in the Images, including clients whose tattoos or body parts are shown, to allow TattooMe to use the Images as described in this Agreement.',
    },
    {
        title: '5. Representations and Warranties',
        body: 'You represent and warrant that:',
        bullets: [
            'You own the Images or have the legal right to license them',
            'The Images do not infringe intellectual property, privacy, or publicity rights',
            'The Images comply with applicable laws and regulations',
            'The Images are not defamatory, obscene, or unlawful',
        ],
    },
    {
        title: '6. Indemnification',
        body: 'You agree to indemnify and hold harmless TattooMe from claims, damages, or liabilities arising from a breach of this Agreement or the rights you grant under it.',
    },
    { title: '7. Electronic Agreement', body: 'This Agreement is entered into electronically. Your electronic signature indicates your intent to be bound by its terms.' },
    { title: '8. Acceptance', body: 'By signing below, you acknowledge that you have read, understand, and agree to this Image License Agreement.' },
];

const sign = form.submit(async (v) => {
    const signature = pad.value?.toDataURL() ?? null;
    if (!signature) form.errors.signature = 'Please provide your signature before submitting.';
    if (!v.agree) form.errors.agree = 'You must agree to the terms by checking the box.';
    if (!v.artistName.trim()) form.errors.artistName = 'Please enter your name.';
    if (!v.artistEmail.trim()) form.errors.artistEmail = 'Please enter your email address.';
    if (Object.keys(form.errors).length) return;

    const res = await api.post('/artist-account/agreement', {
        artist_name: v.artistName,
        artist_email: v.artistEmail,
        signature,
        agree: true,
    });
    toast.success(res.message);
    // Blade sends the artist to the dashboard once signed.
    await auth.load(true);
    router.replace('/studio');
});
</script>

<template>
    <StandaloneShell>
        <div class="mb-6 animate-page space-y-1">
            <p class="text-xs font-semibold uppercase tracking-wide text-primary">TattooMe · Artist Content License</p>
            <h1 class="text-2xl font-semibold tracking-tight">Content License Agreement</h1>
            <p class="text-sm text-muted-foreground">
                {{ req.data.value?.signed ? 'Your signed TattooMe Image License Agreement.' : "Review and sign TattooMe's Image License Agreement to showcase your work on our platform." }}
            </p>
        </div>

        <LoadError v-if="req.error.value" :error="req.error.value" title="Couldn't load the agreement" @retry="req.reload()" />

        <Card v-else-if="req.loading.value && !req.data.value">
            <CardBody class="space-y-3">
                <Skeleton class="h-6 w-2/3" />
                <Skeleton v-for="i in 8" :key="i" class="h-3.5" :style="{ width: `${70 + ((i * 13) % 30)}%` }" />
            </CardBody>
        </Card>

        <div v-else-if="req.data.value" class="space-y-5">
            <!-- Signed -->
            <Card v-if="req.data.value.signed" class="overflow-hidden animate-rise">
                <div class="flex flex-col gap-4 bg-success-soft/60 p-5 sm:flex-row sm:items-center">
                    <span class="grid size-12 shrink-0 place-items-center rounded-full bg-success-soft text-success animate-pop">
                        <CheckCircle2 class="size-6" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold">Agreement signed</p>
                        <p v-if="req.data.value.agreement" class="text-sm text-muted-foreground">
                            Signed by {{ req.data.value.agreement.artistName }} ({{ req.data.value.agreement.artistEmail }}) on
                            <span class="tabular">{{ fmtDateTime(req.data.value.agreement.signedAt) }}</span>.
                        </p>
                        <p v-else class="text-sm text-muted-foreground">Your account is verified. A signed copy isn't available for this agreement.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <Button v-if="req.data.value.agreement?.pdfUrl" variant="outline" :href="req.data.value.agreement.pdfUrl" target="_blank" rel="noopener">
                            <Download /> Download PDF
                        </Button>
                        <Button to="/studio">Go to dashboard <ArrowRight /></Button>
                    </div>
                </div>
                <div v-if="req.data.value.agreement?.signatureUrl" class="border-t p-5">
                    <p class="mb-2 text-xs font-medium text-muted-foreground">Signature</p>
                    <img
                        :src="req.data.value.agreement.signatureUrl"
                        :alt="`Signature of ${req.data.value.agreement.artistName}`"
                        class="max-h-28 w-auto rounded-lg border bg-white p-3"
                    />
                </div>
            </Card>

            <!-- Agreement text -->
            <Card class="animate-rise">
                <CardBody class="space-y-5 sm:p-7">
                    <div class="space-y-2 border-b pb-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-primary">Image License Agreement</p>
                        <h2 class="text-xl font-semibold tracking-tight sm:text-2xl">TattooMe Image License Agreement</h2>
                        <p class="text-[15px] leading-relaxed text-foreground/80">This Image License Agreement (“Agreement”) is between you (“Artist”) and TattooMe.</p>
                    </div>
                    <section v-for="(s, i) in SECTIONS" :key="s.title" class="stagger space-y-2" :style="{ '--i': i }">
                        <h3 class="text-[15px] font-semibold">{{ s.title }}</h3>
                        <p v-if="s.body" class="text-sm leading-relaxed text-foreground/80">{{ s.body }}</p>
                        <ul v-if="s.bullets" class="space-y-1.5 pl-1">
                            <li v-for="b in s.bullets" :key="b" class="flex gap-2.5 text-sm leading-relaxed text-foreground/80">
                                <span class="mt-2 size-1.5 shrink-0 rounded-full bg-primary/60" aria-hidden="true" />
                                {{ b }}
                            </li>
                        </ul>
                    </section>
                </CardBody>
            </Card>

            <!-- Sign -->
            <Card v-if="!req.data.value.signed" class="animate-rise">
                <CardHeader title="Sign the agreement" description="By signing below, you confirm that you are the Artist or authorized representative and agree to the Image License Agreement above." />
                <form novalidate @submit.prevent="sign">
                    <CardBody class="space-y-5">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <Field v-slot="p" label="Artist name" required :error="form.errors.artistName">
                                <Input :id="p.id" v-model="form.values.artistName" :invalid="p.invalid" :aria-describedby="p.describedby" placeholder="Enter your full name" autocomplete="name" />
                            </Field>
                            <Field v-slot="p" label="Email address" required :error="form.errors.artistEmail">
                                <Input :id="p.id" v-model="form.values.artistEmail" type="email" :invalid="p.invalid" :aria-describedby="p.describedby" placeholder="Enter your email address" autocomplete="email" />
                            </Field>
                        </div>

                        <div class="space-y-1.5">
                            <p class="text-[13px] font-medium">Signature<span class="ml-0.5 text-danger">*</span></p>
                            <SignaturePad
                                ref="pad"
                                :invalid="Boolean(form.errors.signature)"
                                @change="onStrokes"
                            />
                            <p v-if="form.errors.signature" role="alert" class="animate-fade-in text-[13px] font-medium text-danger">{{ form.errors.signature }}</p>
                        </div>

                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border bg-muted/30 p-3.5">
                            <input
                                v-model="form.values.agree"
                                type="checkbox"
                                class="mt-0.5 size-4 shrink-0 rounded border-input accent-[var(--primary)]"
                                :aria-invalid="Boolean(form.errors.agree)"
                                @change="onAgree"
                            />
                            <span class="text-sm leading-relaxed">
                                I confirm that I am the Artist or authorized representative and <strong>agree</strong> to the Image License Agreement above.
                            </span>
                        </label>
                        <p v-if="form.errors.agree" role="alert" class="-mt-3 animate-fade-in text-[13px] font-medium text-danger">{{ form.errors.agree }}</p>

                        <Alert tone="info">
                            <span class="inline-flex items-start gap-1.5">
                                <ShieldCheck class="mt-0.5 size-4 shrink-0 text-primary" />
                                A PDF copy is emailed to you once you sign. Electronic signature is legally binding.
                            </span>
                        </Alert>
                    </CardBody>
                    <div class="flex flex-col-reverse gap-2 border-t bg-muted/30 px-5 py-4 sm:flex-row sm:items-center sm:justify-end">
                        <Button type="submit" size="lg" :loading="form.busy" loading-text="Signing"><FileSignature /> Submit Image License Agreement</Button>
                    </div>
                </form>
            </Card>
        </div>
    </StandaloneShell>
</template>
