<script setup>
import { onMounted, ref, useId, watch } from 'vue';
import { CheckCircle2, RefreshCw } from 'lucide-vue-next';
import { api, isApiError } from '@/lib/api';

/**
 * Math CAPTCHA ("Security check: 23 + 41 = ?"), tattoome-next components/ui/math-captcha.
 * v-model:id and v-model:answer. Bump `refreshKey` after a failed submit (each question works once).
 * A wrong answer is reported when leaving the box and a new question loads.
 */
const id = defineModel('id', { type: String, default: '' });
const answer = defineModel('answer', { type: String, default: '' });
const props = defineProps({ error: { type: String, default: null }, refreshKey: { type: Number, default: 0 } });
const inputId = useId();
const question = ref(null);
const loadError = ref(null);
const ok = ref(false);
const wrong = ref(null);
let seq = 0;

async function load() {
    const mine = ++seq;
    id.value = '';
    answer.value = '';
    question.value = null;
    loadError.value = null;
    ok.value = false;
    try {
        const r = await api.get('/auth/captcha');
        if (mine !== seq) return;
        question.value = r.question;
        id.value = r.id;
    } catch (e) {
        if (mine !== seq) return;
        loadError.value = isApiError(e) && e.code === 'RATE_LIMITED' ? 'Too many new questions. Please wait a minute and try again.' : "Couldn't load the security question. Try a new one.";
    }
}
async function check() {
    if (!id.value || !/^\d{1,2}$/.test(answer.value) || ok.value) return;
    try {
        await api.post('/auth/captcha/check', { captchaId: id.value, captchaAnswer: answer.value });
        ok.value = true;
        wrong.value = null;
    } catch (e) {
        if (isApiError(e) && e.status === 422) {
            const msg = e.fields.captchaAnswer ?? e.fields.captchaId ?? e.message;
            await load();
            wrong.value = msg;
        }
    }
}
function onInput(e) {
    answer.value = e.target.value.replace(/\D/g, '').slice(0, 2);
    e.target.value = answer.value;
    ok.value = false;
    wrong.value = null;
}
onMounted(load);
watch(() => props.refreshKey, () => {
    wrong.value = null;
    load();
});
</script>

<template>
    <div class="space-y-1.5">
        <label :for="inputId" class="block text-[13px] font-medium text-foreground/90">
            Security check:
            <span aria-live="polite" class="tabular-nums">
                <template v-if="question">{{ question }} = ?</template>
                <span v-else class="text-muted-foreground">loading…</span>
            </span>
            <span class="ml-0.5 text-danger">*</span>
        </label>
        <div class="flex items-center gap-2">
            <input
                :id="inputId"
                :value="answer"
                type="text"
                inputmode="numeric"
                pattern="[0-9]*"
                maxlength="2"
                autocomplete="off"
                autocorrect="off"
                spellcheck="false"
                placeholder="?"
                :aria-invalid="Boolean(wrong || error) || undefined"
                class="h-10 w-20 rounded-lg border border-input bg-card px-3 text-center text-base tabular-nums shadow-xs outline-none transition-[border-color,box-shadow] placeholder:text-muted-foreground/70 hover:border-foreground/25 focus:border-primary focus:ring-[3px] focus:ring-primary/15 aria-[invalid=true]:border-danger aria-[invalid=true]:focus:ring-danger/15 sm:h-9 sm:text-sm"
                @input="onInput"
                @blur="check"
            />
            <button
                type="button"
                :disabled="!question && !loadError"
                aria-label="New question"
                title="New question"
                class="grid size-10 place-items-center rounded-lg border bg-card text-muted-foreground shadow-xs transition-colors hover:bg-muted/70 hover:text-foreground focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-primary/30 disabled:opacity-50 sm:size-9 [&_svg]:size-4"
                @click="load"
            >
                <RefreshCw aria-hidden="true" />
            </button>
        </div>
        <p v-if="wrong || error || loadError" role="alert" class="text-[13px] font-medium text-danger">{{ wrong || error || loadError }}</p>
        <p v-else-if="ok" role="status" class="inline-flex items-center gap-1 text-[13px] font-medium text-emerald-500"><CheckCircle2 class="size-3.5" aria-hidden="true" /> Correct</p>
    </div>
</template>
