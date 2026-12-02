<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Mail, MapPin, Phone, User } from 'lucide-vue-next';
import { api } from '@/lib/api';
import { confirmAction } from '@/lib/confirm';
import { useForm } from '@/composables/useForm';
import LegacyDarkPage from '@/components/public/LegacyDarkPage.vue';
import FieldHtml from '@/components/public/FieldHtml.vue';
import Honeypot from '@/components/public/Honeypot.vue';
import MathCaptcha from '@/components/auth/MathCaptcha.vue';
import CollectionNotice from '@/components/auth/CollectionNotice.vue';
import PhoneInput from '@/components/auth/PhoneInput.vue';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import Textarea from '@/components/ui/Textarea.vue';

/**
 * /contact-us (tattoome-next app/(site)/contact-us + components/site/forms/contact-form.tsx), in the old
 * artists.tattoome.net design. `?usertype=artist` preselects Artist. Math CAPTCHA + honeypot; then /thankyou.
 */
const route = useRoute();
const router = useRouter();
const banner = ref(null);
const captchaKey = ref(0);
const form = useForm({
    userType: route.query.usertype === 'artist' ? 'artist' : 'customer',
    fullName: '',
    email: '',
    phone: '',
    message: '',
    website: '',
    captchaId: '',
    captchaAnswer: '',
});

function check(v) {
    const e = {};
    if (!v.fullName.trim()) e.fullName = 'The full name field is required.';
    if (!v.email.trim()) e.email = 'The email field is required.';
    else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.email.trim())) e.email = 'Please enter a valid email address.';
    if (!v.phone.replace(/\D/g, '')) e.phone = 'The phone number field is required.';
    if (!v.message.trim()) e.message = 'The message field is required.';
    if (!v.captchaId) e.captchaAnswer = 'Please wait for the security question to load';
    else if (!/^\d{1,2}$/.test(v.captchaAnswer)) e.captchaAnswer = 'Please answer the security question';
    Object.assign(form.errors, e);
    return !Object.keys(e).length;
}

const send = form.submit(async (v) => {
    banner.value = null;
    if (!check(v)) return;
    try {
        await api.post('/public/captcha/check', { captchaId: v.captchaId, captchaAnswer: v.captchaAnswer });
    } catch (e) {
        captchaKey.value++;
        throw e;
    }
    if (!(await confirmAction({ title: 'Send your message?', description: `We'll reply to ${v.email}.`, confirmLabel: 'Send message' }))) return;
    try {
        await api.post('/public/contact', v);
        router.push('/thankyou');
    } catch (e) {
        captchaKey.value++;
        if (!e?.fields || !Object.keys(e.fields).length) banner.value = e?.message ?? 'Something went wrong. Please try again.';
        throw e;
    }
});

const SOCIAL = [
    { label: 'Facebook', key: 'facebook', path: 'M14 8h3V4h-3a4 4 0 0 0-4 4v2H8v4h2v6h4v-6h3l1-4h-4V8z' },
    { label: 'Instagram', key: 'instagram', path: 'M7 3h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4zm5 5a4 4 0 1 0 0 8 4 4 0 0 0 0-8zm5.5-1.5h.01' },
    { label: 'YouTube', key: 'youtube', path: 'M22 8.5a3 3 0 0 0-2.1-2.1C18 6 12 6 12 6s-6 0-7.9.4A3 3 0 0 0 2 8.5 31 31 0 0 0 2 12a31 31 0 0 0 .1 3.5 3 3 0 0 0 2 2.1C6 18 12 18 12 18s6 0 7.9-.4a3 3 0 0 0 2-2.1A31 31 0 0 0 22 12a31 31 0 0 0 0-3.5zM10 15V9l5 3-5 3z' },
    { label: 'TikTok', key: 'tiktok', path: 'M16 3c.3 2.4 1.7 3.9 4 4v3c-1.5.1-2.8-.4-4-1.2V15a6 6 0 1 1-6-6v3a3 3 0 1 0 3 3V3h3z' },
];
const contacts = (f) => [
    { key: 'address', icon: MapPin, value: f.address, href: `https://www.google.com/maps?q=${encodeURIComponent(f.address)}`, external: true },
    { key: 'email', icon: Mail, value: f.email, href: `mailto:${f.email}` },
    { key: 'phone', icon: Phone, value: f.phone, href: `tel:${String(f.phone).replace(/[^\d+]/g, '')}` },
];
const description = 'Have questions or want to book an appointment? Reach out to TattooMe: 623 W PCH, Long Beach, CA 90806 · info@tattoome.net · 951-415-5054.';
const mapSrc = (a) => `https://www.google.com/maps?q=${encodeURIComponent(a)}&z=15&output=embed`;
</script>

<template>
    <LegacyDarkPage path="contact-us" title="Contact Us" :description="description" body-class="md:py-[80px]">
        <template #intro><p>Have questions or want to book an appointment? Reach out to us!</p></template>
        <template #default="{ fields: f }">
        <div
            class="cf-keep-case mx-auto max-w-[1116px] rounded-[20px] bg-black bg-cover bg-center p-6 md:p-[30px]"
            data-tm-field-bg="cardImage"
            :style="{ backgroundImage: `url(&quot;${f.cardImage}&quot;)` }"
        >
            <div class="grid gap-10 md:grid-cols-2 md:gap-12">
                <div class="min-w-0">
                    <FieldHtml k="heading" as="h2" :html="f.heading" class="mb-5 text-[clamp(28px,2.93vw,40px)] leading-[1.2] font-normal" />
                    <FieldHtml k="intro" :html="f.intro" class="wp-hero-intro mb-8 leading-6 text-[#888]" />

                    <form method="post" novalidate class="space-y-5" @submit.prevent="send">
                        <Alert v-if="banner" tone="danger">{{ banner }}</Alert>
                        <Honeypot v-model="form.values.website" />

                        <fieldset>
                            <legend class="sr-only">I am a</legend>
                            <div class="flex gap-4 pb-2">
                                <label v-for="v in ['customer', 'artist']" :key="v" class="flex cursor-pointer items-center gap-2 text-[16px] capitalize">
                                    <input v-model="form.values.userType" type="radio" name="userType" :value="v" class="size-4 accent-[#0d6efd]" />
                                    {{ v }}
                                </label>
                            </div>
                            <p v-if="form.errors.userType" class="mt-1.5 text-[13px] font-medium text-danger">{{ form.errors.userType }}</p>
                        </fieldset>

                        <Field v-slot="{ id, invalid, describedby }" label="Name" required :error="form.errors.fullName">
                            <Input :id="id" v-model="form.values.fullName" :invalid="invalid" :aria-describedby="describedby" autocomplete="name" maxlength="30" placeholder="Enter Name">
                                <template #leading><User /></template>
                            </Input>
                        </Field>
                        <div class="grid gap-5">
                            <Field v-slot="{ id, invalid, describedby }" label="Email Address" required :error="form.errors.email">
                                <Input :id="id" v-model="form.values.email" :invalid="invalid" :aria-describedby="describedby" type="email" autocomplete="email" maxlength="50" placeholder="Enter Email Address">
                                    <template #leading><Mail /></template>
                                </Input>
                            </Field>
                            <Field v-slot="{ id, invalid, describedby }" label="Phone Number" required :error="form.errors.phone">
                                <PhoneInput :id="id" v-model="form.values.phone" :invalid="invalid" :aria-describedby="describedby" placeholder="Enter Phone Number" />
                            </Field>
                        </div>
                        <Field v-slot="{ id, invalid, describedby }" label="Message" required :error="form.errors.message">
                            <Textarea :id="id" v-model="form.values.message" :invalid="invalid" :aria-describedby="describedby" rows="5" maxlength="2000" placeholder="Enter Your Message" />
                        </Field>

                        <MathCaptcha v-model:id="form.values.captchaId" v-model:answer="form.values.captchaAnswer" :refresh-key="captchaKey" :error="form.errors.captchaAnswer || form.errors.captchaId" />

                        <CollectionNotice>We use your name, email and phone only to answer your message.</CollectionNotice>

                        <Button type="submit" size="lg" class="w-full sm:w-auto" :loading="form.busy" loading-text="Sending...">Send Message</Button>
                    </form>
                </div>
                <!-- Right side: the photo is part of the card background; contact details sit at the bottom. -->
                <div class="flex min-w-0 flex-col justify-end pt-[min(60vw,520px)] md:pt-0">
                    <ul>
                        <li v-for="c in contacts(f)" :key="c.key" class="border-b border-[#333] py-5 first:pt-0">
                            <a :href="c.href" v-bind="c.external ? { target: '_blank', rel: 'noopener noreferrer' } : {}" class="flex items-center gap-4 text-white/50 transition-colors hover:text-white">
                                <component :is="c.icon" class="size-8 shrink-0 stroke-[1.25] text-white" aria-hidden="true" />
                                <span :data-tm-field="c.key" class="break-words">{{ c.value }}</span>
                            </a>
                        </li>
                    </ul>
                    <ul class="mt-5 flex gap-4">
                        <li v-for="s in SOCIAL" :key="s.label">
                            <a :href="f[s.key]" target="_blank" rel="noopener noreferrer" :aria-label="s.label" class="block text-white transition-opacity hover:opacity-70">
                                <svg viewBox="0 0 24 24" class="size-6 fill-none stroke-current stroke-[1.5]" aria-hidden="true">
                                    <path :d="s.path" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <section aria-label="Map" class="-mx-4 mt-[30px] -mb-[50px] rounded-[8px] bg-[#191919] p-5 md:-mb-[80px]">
            <FieldHtml k="mapTitle" as="h3" :html="f.mapTitle" class="mb-6 text-center text-[28px] font-medium" />
            <iframe
                :title="`Map of ${f.address}`"
                :src="mapSrc(f.address)"
                class="block h-[360px] w-full border-0 [filter:invert(90%)_hue-rotate(180deg)_brightness(0.95)] sm:h-[500px]"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                allowfullscreen
            />
        </section>
        </template>
    </LegacyDarkPage>
</template>
