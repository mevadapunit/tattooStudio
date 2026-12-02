<script setup>
import { onMounted, reactive, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { RefreshCw } from 'lucide-vue-next';
import { api, isApiError } from '@/lib/api';
import { cn } from '@/lib/utils';

// tattoome.net/jokes "Funny Submittal" form, in the look of the original WPForms form (components/wp/wp-joke-form.tsx).
const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const MAX = { name: 30, email: 50, message: 5000 };
const input = 'h-[38px] w-full rounded-[2px] border border-[#ccc] bg-white px-2.5 text-[15px] text-[#333] outline-none focus:border-[#999]';
const label = 'mb-1.5 block text-center text-[14px] font-bold text-[#333] font-[family-name:var(--wp-josefin)]';

const v = reactive({ firstName: '', lastName: '', email: '', message: '', website: '', captchaId: '', captchaAnswer: '' });
const errors = ref({});
const state = ref('idle');
const fail = ref('');
const question = ref(null);
const loadError = ref('');

async function newQuestion() {
    v.captchaId = '';
    v.captchaAnswer = '';
    question.value = null;
    loadError.value = '';
    try {
        const r = await api.get('/site/joke/captcha');
        question.value = r.question;
        v.captchaId = r.id;
    } catch (e) {
        loadError.value = isApiError(e) && e.code === 'RATE_LIMITED' ? 'Too many new questions. Please wait a minute and try again.' : "Couldn't load the security question. Try a new one.";
    }
}
onMounted(newQuestion);

async function submit() {
    const err = {};
    const tooLong = (n) => `Please enter no more than ${n} characters.`;
    if (!v.firstName.trim()) err.firstName = 'This field is required.';
    else if (v.firstName.length > MAX.name) err.firstName = tooLong(MAX.name);
    if (!v.lastName.trim()) err.lastName = 'This field is required.';
    else if (v.lastName.length > MAX.name) err.lastName = tooLong(MAX.name);
    if (!v.email.trim()) err.email = 'This field is required.';
    else if (v.email.trim().length > MAX.email) err.email = tooLong(MAX.email);
    else if (!EMAIL.test(v.email.trim())) err.email = 'Please enter a valid email address.';
    if (v.message.length > MAX.message) err.message = tooLong(MAX.message);
    if (!v.captchaId) err.captchaAnswer = 'Please wait for the security question to load.';
    else if (!/^\d{1,2}$/.test(v.captchaAnswer)) err.captchaAnswer = 'This field is required.';
    errors.value = err;
    fail.value = '';
    if (Object.keys(err).length) return;
    state.value = 'sending';
    try {
        await api.post('/site/joke', { ...v, email: v.email.trim() });
        state.value = 'sent';
    } catch (x) {
        state.value = 'idle';
        const known = ['firstName', 'lastName', 'email', 'message', 'captchaAnswer'];
        const fe = isApiError(x) && x.fields ? Object.fromEntries(Object.entries(x.fields).filter(([k]) => known.includes(k))) : {};
        errors.value = fe;
        if (!Object.keys(fe).length) fail.value = x?.message || 'Something went wrong. Please try again.';
        newQuestion(); // the old question is used up
    }
}
const onDigits = (e) => (v.captchaAnswer = e.target.value.replace(/\D/g, '').slice(0, 2));
</script>

<template>
    <div v-if="state === 'sent'" role="status" class="mx-auto max-w-[520px] rounded-[2px] border border-[#b4d39b] bg-[#e0ffc7] p-4 text-left text-[15px] text-[#2f4b17]">
        Thanks for contacting us! We will be in touch with you shortly.
    </div>
    <form v-else method="post" novalidate class="mx-auto w-full max-w-[520px] space-y-5 text-left" @submit.prevent="submit">
        <input v-model="v.website" type="text" name="tm_hp_extra" data-1p-ignore data-lpignore="true" maxlength="200" tabindex="-1" autocomplete="off" aria-hidden="true" class="hidden" />
        <fieldset>
            <legend :class="cn(label, 'w-full')">Name <span class="text-[#d63637]">*</span></legend>
            <div class="mx-auto flex max-w-[312px] gap-3">
                <label class="flex-1">
                    <input v-model="v.firstName" :class="input" :maxlength="MAX.name" required autocomplete="given-name" :aria-invalid="!!errors.firstName" />
                    <span class="mt-1 block text-center text-[12px] text-[#777]">First</span>
                    <span v-if="errors.firstName" class="mt-1 block text-[13px] text-[#d63637]">{{ errors.firstName }}</span>
                </label>
                <label class="flex-1">
                    <input v-model="v.lastName" :class="input" :maxlength="MAX.name" required autocomplete="family-name" :aria-invalid="!!errors.lastName" />
                    <span class="mt-1 block text-center text-[12px] text-[#777]">Last</span>
                    <span v-if="errors.lastName" class="mt-1 block text-[13px] text-[#d63637]">{{ errors.lastName }}</span>
                </label>
            </div>
        </fieldset>
        <div class="mx-auto max-w-[312px]">
            <label for="joke-email" :class="label">Email <span class="text-[#d63637]">*</span></label>
            <input id="joke-email" v-model="v.email" type="email" :class="input" :maxlength="MAX.email" required inputmode="email" autocomplete="email" :aria-invalid="!!errors.email" />
            <span v-if="errors.email" class="mt-1 block text-[13px] text-[#d63637]">{{ errors.email }}</span>
        </div>
        <div>
            <label for="joke-message" :class="label">Comment or Message</label>
            <textarea id="joke-message" v-model="v.message" rows="5" :class="cn(input, 'h-auto py-2')" :maxlength="MAX.message" :aria-invalid="!!errors.message" />
            <span v-if="errors.message" class="mt-1 block text-[13px] text-[#d63637]">{{ errors.message }}</span>
        </div>
        <div class="mx-auto max-w-[312px]">
            <label for="joke-captcha" class="mb-1.5 block text-center font-[family-name:var(--wp-josefin)] text-[14px] font-bold text-[#333]">
                Security check:
                <span aria-live="polite" class="tabular-nums">
                    <template v-if="question">{{ question }} = ?</template><span v-else class="font-normal text-[#666]">loading…</span>
                </span>
                <span class="text-[#d63637]"> *</span>
            </label>
            <div class="flex items-center justify-center gap-2">
                <input
                    id="joke-captcha"
                    :value="v.captchaAnswer"
                    type="text"
                    inputmode="numeric"
                    pattern="[0-9]*"
                    maxlength="2"
                    autocomplete="off"
                    spellcheck="false"
                    required
                    placeholder="?"
                    :aria-invalid="!!errors.captchaAnswer"
                    class="h-[38px] w-[70px] rounded-[2px] border border-[#ccc] bg-white px-2.5 text-center text-[15px] text-[#333] outline-none focus:border-[#999] aria-[invalid=true]:border-[#d63637]"
                    @input="onDigits"
                />
                <button
                    type="button"
                    :disabled="!question && !loadError"
                    aria-label="New question"
                    title="New question"
                    class="grid size-[38px] place-items-center rounded-[2px] border border-[#ccc] bg-white text-[#555] transition-colors hover:border-[#999] hover:text-[#333] disabled:opacity-60 [&_svg]:size-4"
                    @click="newQuestion"
                >
                    <RefreshCw aria-hidden="true" />
                </button>
            </div>
            <p v-if="errors.captchaAnswer || loadError" role="alert" class="mt-1 block text-center text-[13px] text-[#d63637]">{{ errors.captchaAnswer || loadError }}</p>
        </div>
        <p v-if="fail" role="alert" class="text-center text-[14px] text-[#d63637]">{{ fail }}</p>
        <p class="text-center text-[13px] leading-relaxed text-[#666666]">
            We use your name and email only to review your submission and reply to you.
            <RouterLink to="/privacy-policy-3" target="_blank" rel="noopener" class="font-medium text-[#066aab] underline underline-offset-2 hover:text-[#055a91]">Privacy Policy</RouterLink>
        </p>
        <div class="text-center">
            <button type="submit" :disabled="state === 'sending'" class="rounded-[2px] bg-[#066aab] px-[15px] py-[6px] text-[14px] font-medium text-white transition-colors hover:bg-[#055a91] disabled:opacity-70">
                {{ state === 'sending' ? 'Sending...' : 'Submit' }}
            </button>
        </div>
    </form>
</template>
